#!/usr/bin/env python3
"""Measure server duration separately from curl TTFB for simple-site HTML routes."""
import argparse
import concurrent.futures
import json
import math
import re
import subprocess
import threading
import tempfile
import os

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('urls', nargs='+')
parser.add_argument('--samples', type=int, default=30)
parser.add_argument('--concurrency', type=int, default=1)
parser.add_argument('--scenario', choices=['baseline', 'first-visit', 'first-miss', 'repeated-hit', 'concurrent-miss', 'cold-node'], default='repeated-hit')
parser.add_argument('--generation', default='unknown')
parser.add_argument('--cookie', default='')
parser.add_argument('--locale', default='en')
parser.add_argument('--currency', default='')
parser.add_argument('--profile', choices=['on', 'off'], default='off')
parser.add_argument('--user-agent', default='Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0')
parser.add_argument('--header', action='append', default=[], help='Additional request header; may be repeated')
args = parser.parse_args()
_session_jars = threading.local()
_session_jar_paths = []
_session_jar_lock = threading.Lock()
_temporary_jar_paths = []
if args.samples < 1 or args.concurrency < 1:
    parser.error('--samples and --concurrency must be positive')
if args.scenario == 'first-miss':
    args.samples = 1
if args.scenario == 'concurrent-miss':
    args.concurrency = max(args.concurrency, args.samples)


def sample(url, jar=None):
    jar = jar or getattr(_session_jars, 'path', None)
    if jar is None:
        jar_file = tempfile.NamedTemporaryFile(prefix='webkernel-benchmark-cookies-', delete=False)
        jar = jar_file.name
        jar_file.close()
        _session_jars.path = jar
        with _session_jar_lock:
            _session_jar_paths.append(jar)
    with tempfile.NamedTemporaryFile() as headers, tempfile.NamedTemporaryFile() as body:
        command = [
            'curl', '-sS', '-o', body.name, '-D', headers.name,
            '-w', '%{http_code} %{time_starttransfer} %{content_type}',
            '-A', args.user_agent,
            '-H', 'Accept-Language: ' + args.locale,
        ]
        cookie_parts = [args.cookie] if args.cookie else []
        if args.currency:
            cookie_parts.append('numerimondes_currency=' + args.currency)
        if cookie_parts:
            command += ['-b', '; '.join(cookie_parts)]
        command += ['-b', jar, '-c', jar]
        for header in args.header:
            command += ['-H', header]
        result = subprocess.run(command + [url], capture_output=True, text=True, check=True)
        status_text, ttfb_text, content_type = result.stdout.strip().split(' ', 2)
        raw_headers = open(headers.name, encoding='latin-1').read()
        body_text = open(body.name, encoding='utf-8', errors='replace').read(8192)
        timing_line = next((line for line in raw_headers.splitlines() if line.lower().startswith('server-timing:')), '')
        timings = {name: float(value) for name, value in re.findall(r'([a-z0-9_.-]+);dur=([0-9.]+)', timing_line, re.I)}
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
            'server_timing_ms': timings,
            'generation': generation_match.group(1) if generation_match else None,
            'profile_observed': profile_observed,
            'fragment_cache': fragments_match.group(1) if fragments_match else None,
            'document_cache': documents_match.group(1) if documents_match else None,
            'ttfb_ms': float(ttfb_text) * 1000,
            'valid_html_sample': valid,
        }


def fresh_sample(url):
    jar_file = tempfile.NamedTemporaryFile(prefix='webkernel-first-visit-', delete=False)
    jar = jar_file.name
    jar_file.close()
    with _session_jar_lock:
        _temporary_jar_paths.append(jar)
    return sample(url, jar)


def repeated_sample(url):
    # Establish an anonymous session and warm worker-local initialization
    # before collecting repeated-hit samples. Exclude the setup request.
    if not getattr(_session_jars, 'warmed', False):
        sample(url)
        _session_jars.warmed = True
    return sample(url)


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
        sampler = repeated_sample if args.scenario == 'repeated-hit' else fresh_sample if args.scenario == 'first-visit' else sample
        results = list(pool.map(sampler, [url] * args.samples))
    valid = [result for result in results if result['valid_html_sample']]
    print(json.dumps({
        'url': url,
        'scenario': args.scenario,
        'generation': args.generation if args.generation != 'unknown' else sorted({result['generation'] for result in results if result['generation']}) or 'unknown',
        'locale': args.locale,
        'currency': args.currency or None,
        'authenticated': bool(args.cookie),
        'session_reuse': args.scenario == 'repeated-hit',
        'fresh_anonymous_session_per_sample': args.scenario == 'first-visit',
        'concurrency': args.concurrency,
        'profile': args.profile,
        'profile_observed': any(result['profile_observed'] for result in results),
        'profile_matches_observation': all(result['profile_observed'] == (args.profile == 'on') for result in results),
        'observed_fragment_outcomes': sorted({result['fragment_cache'] for result in results if result['fragment_cache']}),
        'observed_document_outcomes': sorted({result['document_cache'] for result in results if result['document_cache']}),
        'sample_count': args.samples,
        'excluded_session_warmups': args.concurrency if args.scenario == 'repeated-hit' else 0,
        'valid_count': len(valid),
        'excluded_count': len(results) - len(valid),
        'server_duration': statistics([result['server_ms'] for result in valid if result['server_ms'] is not None]),
        'server_timing_distributions': {
            name: statistics([result['server_timing_ms'][name] for result in valid if name in result['server_timing_ms']])
            for name in sorted({name for result in valid for name in result['server_timing_ms']})
        } if args.profile == 'on' else {},
        'curl_ttfb': statistics([result['ttfb_ms'] for result in valid]),
        'responses': results,
    }, ensure_ascii=False))

for jar in [*_session_jar_paths, *_temporary_jar_paths]:
    try:
        os.unlink(jar)
    except OSError:
        pass
