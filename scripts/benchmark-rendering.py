#!/usr/bin/env python3
"""Measure Server-Timing app duration separately from curl TTFB; reject non-200 samples."""
import argparse, concurrent.futures, json, math, re, subprocess, tempfile
p = argparse.ArgumentParser()
p.add_argument('urls', nargs='+')
p.add_argument('--samples', type=int, default=30)
p.add_argument('--concurrency', type=int, default=1)
p.add_argument('--cookie', default='')
p.add_argument('--locale', default='en')
a = p.parse_args()
def sample(url):
    with tempfile.NamedTemporaryFile() as headers:
        cmd = ['curl', '-sS', '-o', '/dev/null', '-D', headers.name, '-w', '%{http_code} %{time_starttransfer}', '-H', 'Accept-Language: '+a.locale]
        if a.cookie: cmd += ['-b', a.cookie]
        result = subprocess.run(cmd+[url], capture_output=True, text=True, check=True)
        status, ttfb = result.stdout.split()
        raw = open(headers.name).read()
        app = re.search(r'(?:^Server-Timing:|,)\s*app;dur=([0-9.]+)', raw, re.I|re.M)
        return {'status':int(status), 'server_ms':float(app[1]) if app else None, 'ttfb_ms':float(ttfb)*1000}
def stats(values):
    values = sorted(values)
    return {'count':len(values), 'median_ms':(values[(len(values)-1)//2]+values[len(values)//2])/2, 'p95_ms':values[math.ceil(len(values)*.95)-1], 'max_ms':max(values), 'above_29_ms':sum(x>29 for x in values)} if values else None
for url in a.urls:
    with concurrent.futures.ThreadPoolExecutor(max_workers=a.concurrency) as pool:
        results=list(pool.map(sample,[url]*a.samples))
    valid=[r for r in results if r['status']==200]
    print(json.dumps({'url':url,'locale':a.locale,'concurrency':a.concurrency,'samples':results,'server':stats([r['server_ms'] for r in valid if r['server_ms'] is not None]),'ttfb':stats([r['ttfb_ms'] for r in valid]),'excluded':len(results)-len(valid)}))
