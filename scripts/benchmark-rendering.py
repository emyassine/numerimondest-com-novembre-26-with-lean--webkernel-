#!/usr/bin/env python3
"""Measure server duration separately from curl TTFB for simple-site HTML routes."""
import argparse
import concurrent.futures
import json
import math
import re
import subprocess
import tempfile

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('urls', nargs='+')
parser.add_argument('--samples', type=int, default=30)
parser.add_argument('--concurrency', type=int, default=1)
parser.add_argument('--scenario', choices=['baseline', 'first-miss', 'repeated-hit', 'concurrent-miss', 'cold-node'], default='repeated-hit')
parser.add_argument('--generation', default='unknown')
parser.add_argument('--cookie', default='')
parser.add_argument('--locale', default='en')
parser.add_argument('--currency', default='')
parser.add_argument('--profile', choices=['on', 'off'], default='off')
parser.add_argument('--header', action='append', default=[], help='Additional request header; may be repeated')
args = parser.parse_args()
if args.samples < 1 or args.concurrency < 1:
    parser.error('--samples and --concurrency must be positive')
if args.scenario == 'first-miss':
    args.samples = 1
if args.scenario == 'concurrent-miss':
    args.concurrency = max(args.concurrency, args.samples)


def sample(url):
    with tempfile.NamedTemporaryFile() as headers, tempfile.NamedTemporaryFile() as body:
        command = [
            'curl', '-sS', '-o', body.name, '-D', headers.name,
            '-w', '%{http_code} %{time_starttransfer} %{content_type}',
            '-H', 'Accept-Language: ' + args.locale,
        ]
        cookie_parts = [args.cookie] if args.cookie else []
        if args.currency:
            cookie_parts.append('numerimondes_currency=' + args.currency)
        if cookie_parts:
            command += ['-b', '; '.join(cookie_parts)]
        for header in args.header:
            command += ['-H', header]
        result = subprocess.run(command + [url], capture_output=True, text=True, check=True)
        status_text, ttfb_text, content_type = result.stdout.strip().split(' ', 2)
        raw_headers = open(headers.name, encoding='latin-1').read()
        body_text = open(body.name, encoding='utf-8', errors='replace').read(8192)
        app_match = re.search(r'(?:^Server-Timing:|,)\s*app;dur=([0-9.]+)', raw_headers, re.I | re.M)
        server_ms = float(app_match.group(1)) if app_match else None
        generation_match = re.search(r'(?:^Server-Timing:|,)\s*generation;desc="?([a-f0-9]{32}|dynamic)"?', raw_headers, re.I | re.M)
        fragments_match = re.search(r'fragments;desc="([^"]+)"', raw_headers, re.I)
        documents_match = re.search(r'documents;desc="([^"]+)"', raw_headers, re.I)
        profile_observed = bool(re.search(r'phase_preflight;dur=', raw_headers, re.I))
        status = int(status_text)
        error_body = bool(re.search(r'<title>[^<]*(?:error|forbidden|not found)[^<]*</title>', body_text, re.I))
        valid = status < 400 and not error_body and content_type.lower().startswith('text/html')
        return {
            'status': status,
            'content_type': content_type,
            'server_ms': server_ms,
            'generation': generation_match.group(1) if generation_match else None,
            'profile_observed': profile_observed,
            'fragment_cache': fragments_match.group(1) if fragments_match else None,
            'document_cache': documents_match.group(1) if documents_match else None,
            'ttfb_ms': float(ttfb_text) * 1000,
            'valid_html_sample': valid,
        }


def statistics(values):
    values = sorted(values)
    if not values:
        return None
    return {
        'count': len(values),
        'median_ms': (values[(len(values) - 1) // 2] + values[len(values) // 2]) / 2,
        'p95_ms': values[math.ceil(len(values) * .95) - 1],
        'maximum_ms': max(values),
        'above_29_ms': sum(value > 29 for value in values),
    }


for url in args.urls:
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.concurrency) as pool:
        results = list(pool.map(sample, [url] * args.samples))
    valid = [result for result in results if result['valid_html_sample']]
    print(json.dumps({
        'url': url,
        'scenario': args.scenario,
        'generation': args.generation if args.generation != 'unknown' else sorted({result['generation'] for result in results if result['generation']}) or 'unknown',
        'locale': args.locale,
        'currency': args.currency or None,
        'authenticated': bool(args.cookie),
        'concurrency': args.concurrency,
        'profile': args.profile,
        'profile_observed': any(result['profile_observed'] for result in results),
        'profile_matches_observation': all(result['profile_observed'] == (args.profile == 'on') for result in results),
        'observed_fragment_outcomes': sorted({result['fragment_cache'] for result in results if result['fragment_cache']}),
        'observed_document_outcomes': sorted({result['document_cache'] for result in results if result['document_cache']}),
        'sample_count': args.samples,
        'valid_count': len(valid),
        'excluded_count': len(results) - len(valid),
        'server_duration': statistics([result['server_ms'] for result in valid if result['server_ms'] is not None]),
        'curl_ttfb': statistics([result['ttfb_ms'] for result in valid]),
        'responses': results,
    }, ensure_ascii=False))
