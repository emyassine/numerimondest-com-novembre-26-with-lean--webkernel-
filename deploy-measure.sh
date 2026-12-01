#!/usr/bin/env bash
set -Eeuo pipefail

usage() {
    cat <<'EOF'
Usage: ./deploy-measure.sh <sitemap.xml URL>

Measures each page URL from a sitemap with curl and a Firefox-style Mozilla
User-Agent. For every URL it records a first request on a new connection and
a repeat request on the same curl connection. Output includes HTTP status,
TTFB, total time, and response size for the HTML response.

Optional environment variables:
  CURL_USER_AGENT  Override the User-Agent string.
  CURL_MAX_TIME    Per-request timeout in seconds (default: 30).
EOF
}

if [[ "${1:-}" == '--help' || "${1:-}" == '-h' ]]; then
    usage
    exit 0
fi
if [[ $# -ne 1 ]]; then
    usage >&2
    exit 2
fi

SITEMAP_URL=$1
CURL_USER_AGENT="${CURL_USER_AGENT:-Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0}"
CURL_MAX_TIME="${CURL_MAX_TIME:-30}"

for dependency in curl python3; do
    command -v "$dependency" >/dev/null 2>&1 || {
        printf 'Missing required command: %s\n' "$dependency" >&2
        exit 1
    }
done
[[ "$CURL_MAX_TIME" =~ ^[1-9][0-9]*$ ]] || {
    printf 'CURL_MAX_TIME must be a positive integer.\n' >&2
    exit 2
}

WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/deploy-measure.XXXXXX")"
cleanup() {
    python3 -c 'import pathlib, shutil, sys; shutil.rmtree(pathlib.Path(sys.argv[1]), ignore_errors=True)' "$WORK_DIR"
}
trap cleanup EXIT

# Expand urlset files and sitemap indexes, preserving their order and avoiding
# cross-host fetches when a sitemap index points elsewhere.
if ! python3 - "$SITEMAP_URL" "$CURL_USER_AGENT" "$CURL_MAX_TIME" >"$WORK_DIR/urls.txt" <<'PY'
import gzip
import sys
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET

root_url, user_agent, timeout = sys.argv[1], sys.argv[2], int(sys.argv[3])
root_host = urllib.parse.urlsplit(root_url).netloc.lower()
if urllib.parse.urlsplit(root_url).scheme not in {"http", "https"} or not root_host:
    raise SystemExit("Sitemap URL must be an absolute HTTP or HTTPS URL.")

seen_sitemaps = set()
seen_pages = set()
pages = []

def fetch(url):
    parsed = urllib.parse.urlsplit(url)
    if parsed.scheme not in {"http", "https"} or parsed.netloc.lower() != root_host:
        raise ValueError(f"Sitemap references a different host: {url}")
    request = urllib.request.Request(url, headers={"User-Agent": user_agent})
    with urllib.request.urlopen(request, timeout=timeout) as response:
        body = response.read()
    if url.lower().endswith(".gz") or body.startswith(b"\x1f\x8b"):
        body = gzip.decompress(body)
    return ET.fromstring(body)

def local_name(tag):
    return tag.rsplit("}", 1)[-1]

def visit(url):
    if url in seen_sitemaps:
        return
    if len(seen_sitemaps) >= 1000:
        raise ValueError("Sitemap index exceeds the 1,000-file safety limit.")
    seen_sitemaps.add(url)
    root = fetch(url)
    root_kind = local_name(root.tag)
    if root_kind == "sitemapindex":
        for child in root:
            if local_name(child.tag) != "sitemap":
                continue
            loc = next((item.text.strip() for item in child if local_name(item.tag) == "loc" and item.text), None)
            if loc:
                visit(urllib.parse.urljoin(url, loc))
    elif root_kind == "urlset":
        for child in root:
            if local_name(child.tag) != "url":
                continue
            loc = next((item.text.strip() for item in child if local_name(item.tag) == "loc" and item.text), None)
            if not loc:
                continue
            parsed = urllib.parse.urlsplit(loc)
            if parsed.scheme not in {"http", "https"}:
                raise ValueError(f"Sitemap has a non-HTTP page URL: {loc}")
            if loc not in seen_pages:
                seen_pages.add(loc)
                pages.append(loc)
    else:
        raise ValueError(f"Expected a sitemap urlset or sitemapindex; found {root_kind!r}.")

try:
    visit(root_url)
except (OSError, urllib.error.URLError, ET.ParseError, ValueError) as error:
    raise SystemExit(f"Could not read sitemap: {error}")

if not pages:
    raise SystemExit("Sitemap contains no page URLs.")
for page in pages:
    print(page)
PY
then
    exit 1
fi

printf 'Sitemap: %s\nUser-Agent: %s\n\n' "$SITEMAP_URL" "$CURL_USER_AGENT"
printf 'Measuring %s page URLs (first request and same-connection repeat)...\n\n' "$(wc -l <"$WORK_DIR/urls.txt" | tr -d ' ')"

: >"$WORK_DIR/results.tsv"
while IFS= read -r url; do
    result_file="$WORK_DIR/curl-result"
    if ! curl --silent --show-error --location --max-time "$CURL_MAX_TIME" \
        --user-agent "$CURL_USER_AGENT" \
        --output /dev/null \
        --write-out $'%{http_code}\t%{time_starttransfer}\t%{time_total}\t%{size_download}\n' "$url" \
        --output /dev/null "$url" >"$result_file"; then
        printf '%s\tCURL_ERROR\t\t\tCURL_ERROR\t\t\t\n' "$url" >>"$WORK_DIR/results.tsv"
        continue
    fi
    mapfile -t measurements <"$result_file"
    if ((${#measurements[@]} < 2)); then
        printf '%s\tCURL_ERROR\t\t\tCURL_ERROR\t\t\t\n' "$url" >>"$WORK_DIR/results.tsv"
        continue
    fi
    printf '%s\t%s\t%s\n' "$url" "${measurements[0]}" "${measurements[1]}" >>"$WORK_DIR/results.tsv"
done <"$WORK_DIR/urls.txt"

python3 - "$WORK_DIR/results.tsv" <<'PY'
import statistics
import sys

def parse_row(row):
    fields = row.rstrip("\n").split("\t")
    if len(fields) != 9:
        return None
    url, first_status, first_ttfb, first_total, first_bytes, repeat_status, repeat_ttfb, repeat_total, repeat_bytes = fields
    return {
        "url": url,
        "first_status": first_status,
        "first_ttfb": float(first_ttfb) * 1000 if first_ttfb else None,
        "first_total": float(first_total) * 1000 if first_total else None,
        "first_bytes": first_bytes,
        "repeat_status": repeat_status,
        "repeat_ttfb": float(repeat_ttfb) * 1000 if repeat_ttfb else None,
        "repeat_total": float(repeat_total) * 1000 if repeat_total else None,
        "repeat_bytes": repeat_bytes,
    }

with open(sys.argv[1], encoding="utf-8") as source:
    rows = [parsed for line in source if (parsed := parse_row(line)) is not None]

def summary(label, key):
    values = [row[key] for row in rows if row[key] is not None]
    if not values:
        print(f"{label}: no successful measurements")
        return
    print(
        f"{label}: n={len(values)}, median={statistics.median(values):.1f} ms, "
        f"mean={statistics.fmean(values):.1f} ms, min={min(values):.1f} ms, max={max(values):.1f} ms"
    )

summary("First hit total", "first_total")
summary("Repeat hit total", "repeat_total")
summary("First hit TTFB", "first_ttfb")
summary("Repeat hit TTFB", "repeat_ttfb")
print("\n| URL | First status | First TTFB | First total | Repeat status | Repeat TTFB | Repeat total | HTML bytes |")
print("|---|---:|---:|---:|---:|---:|---:|---:|")
for row in rows:
    def fmt(value):
        return f"{value:.1f} ms" if value is not None else "—"
    size = row["repeat_bytes"] or row["first_bytes"] or "—"
    print(
        f"| `{row['url']}` | {row['first_status']} | {fmt(row['first_ttfb'])} | {fmt(row['first_total'])} "
        f"| {row['repeat_status']} | {fmt(row['repeat_ttfb'])} | {fmt(row['repeat_total'])} | {size} |"
    )
PY
