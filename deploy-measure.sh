#!/usr/bin/env bash
set -Eeuo pipefail

usage() {
    cat <<'EOF'
Usage: ./deploy-measure.sh [--export] <sitemap.xml URL>

Measures each page URL from a sitemap with curl and a Firefox-style Mozilla
User-Agent. For every URL it records a first request on a new connection and
a repeat request on the same curl connection. It negotiates supported HTTP
compression and reports the actual response encoding and transferred bytes.

Optional environment variables:
  CURL_USER_AGENT  Override the User-Agent string.
  CURL_MAX_TIME    Per-request timeout in seconds (default: 30).

Options:
  --export         Write a plain-text report beside this script as
                   deploy-measure-EXPORT.txt.
EOF
}

EXPORT_REPORT=false
SITEMAP_URL=''
while (($#)); do
    case "$1" in
        --help|-h)
            usage
            exit 0
            ;;
        --export)
            EXPORT_REPORT=true
            ;;
        --*)
            printf 'Unknown option: %s\n' "$1" >&2
            usage >&2
            exit 2
            ;;
        *)
            if [[ -n "$SITEMAP_URL" ]]; then
                printf 'Only one sitemap URL may be supplied.\n' >&2
                usage >&2
                exit 2
            fi
            SITEMAP_URL=$1
            ;;
    esac
    shift
done
if [[ -z "$SITEMAP_URL" ]]; then
    usage >&2
    exit 2
fi

CURL_USER_AGENT="${CURL_USER_AGENT:-Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0}"
CURL_MAX_TIME="${CURL_MAX_TIME:-30}"
SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
SCRIPT_NAME="$(basename -- "${BASH_SOURCE[0]}")"
SCRIPT_STEM="${SCRIPT_NAME%.*}"
EXPORT_PATH=''
if [[ "$EXPORT_REPORT" == true ]]; then
    EXPORT_PATH="$SCRIPT_DIR/${SCRIPT_STEM}-EXPORT.txt"
fi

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
features="$(curl --version | sed -n 's/^Features: //p')"
compression="gzip, deflate"
[[ " $features " == *' brotli '* ]] && compression+=", br"
[[ " $features " == *' zstd '* ]] && compression+=", zstd"
printf 'Compression negotiation: ON (--compressed)\n'
printf 'Encodings this curl can accept: %s\n' "$compression"
printf 'The server selects an encoding from that list; ENC shows its response choice. WIRE is the compressed bytes actually transferred. curl decompresses bodies locally after receipt.\n\n'
printf 'Sitemap transport baseline (same host, not a rendered page):\n'
SITEMAP_BASELINE="$(curl --silent --show-error --location --compressed --max-time "$CURL_MAX_TIME" \
    --user-agent "$CURL_USER_AGENT" \
    --output /dev/null \
    --write-out $'  HTTP %{http_code}, %{time_total}s total, %{time_starttransfer}s TTFB, %{size_download} wire bytes, enc=%header{content-encoding}\n' "$SITEMAP_URL" \
    --output /dev/null "$SITEMAP_URL")"
printf '%s\n' "$SITEMAP_BASELINE"
printf '\n'
printf 'Measuring %s page URLs (first request and same-connection repeat)...\n\n' "$(wc -l <"$WORK_DIR/urls.txt" | tr -d ' ')"
printf '%-30s | %-7s | %-13s | %11s | %11s | %8s\n' 'PATH (live)' 'HTTP' 'ENC' 'TTFB ms 1/2' 'TOTAL ms 1/2' 'WIRE'
printf '%-30s-+-%-7s-+-%-13s-+-%11s-+-%11s-+-%8s\n' '------------------------------' '-------' '-------------' '-----------' '-----------' '--------'

format_ms() { awk -v seconds="$1" 'BEGIN { if (seconds == "") printf "—"; else printf "%.1f", seconds * 1000 }'; }
format_wire() { awk -v bytes="$1" 'BEGIN { if (bytes == "") printf "—"; else if (bytes >= 1048576) printf "%.1f MiB", bytes / 1048576; else if (bytes >= 1024) printf "%.0f KiB", bytes / 1024; else printf "%.0f B", bytes }'; }

: >"$WORK_DIR/results.tsv"
while IFS= read -r url; do
    result_file="$WORK_DIR/curl-result"
    if ! curl --silent --show-error --location --compressed --max-time "$CURL_MAX_TIME" \
        --user-agent "$CURL_USER_AGENT" \
        --output /dev/null \
        --write-out $'%{http_code}\t%{time_starttransfer}\t%{time_total}\t%{size_download}\t%header{content-encoding}\n' "$url" \
        --output /dev/null "$url" >"$result_file"; then
        printf '%s\tCURL_ERROR\t\t\t\t\tCURL_ERROR\t\t\t\t\n' "$url" >>"$WORK_DIR/results.tsv"
        printf '%-30.30s | %-7s | %-13s | %11s | %11s | %8s\n' "${url#*://*/}" 'ERROR' '—' '—' '—' '—'
        continue
    fi
    mapfile -t measurements <"$result_file"
    if ((${#measurements[@]} < 2)); then
        printf '%s\tCURL_ERROR\t\t\t\t\tCURL_ERROR\t\t\t\t\n' "$url" >>"$WORK_DIR/results.tsv"
        printf '%-30.30s | %-7s | %-13s | %11s | %11s | %8s\n' "${url#*://*/}" 'ERROR' '—' '—' '—' '—'
        continue
    fi
    printf '%s\t%s\t%s\n' "$url" "${measurements[0]}" "${measurements[1]}" >>"$WORK_DIR/results.tsv"
    IFS=$'\t' read -r first_status first_ttfb first_total first_bytes first_encoding <<<"${measurements[0]}"
    IFS=$'\t' read -r repeat_status repeat_ttfb repeat_total repeat_bytes repeat_encoding <<<"${measurements[1]}"
    path="$(python3 -c 'import sys,urllib.parse; p=urllib.parse.urlsplit(sys.argv[1]); print((p.path or "/") + (("?" + p.query) if p.query else ""))' "$url")"
    printf '%-30.30s | %-7s | %-13.13s | %5s/%-5s | %5s/%-5s | %8s\n' \
        "$path" "$first_status/$repeat_status" "${first_encoding:-identity}/${repeat_encoding:-identity}" \
        "$(format_ms "$first_ttfb")" "$(format_ms "$repeat_ttfb")" \
        "$(format_ms "$first_total")" "$(format_ms "$repeat_total")" "$(format_wire "$repeat_bytes")"
done <"$WORK_DIR/urls.txt"

python3 - "$WORK_DIR/results.tsv" "$SITEMAP_URL" "$CURL_USER_AGENT" "$EXPORT_PATH" "$compression" "$SITEMAP_BASELINE" <<'PY'
from collections import Counter
from datetime import datetime
import os
import shutil
import statistics
import sys
from datetime import timezone
import urllib.parse

def parse_row(row):
    fields = row.rstrip("\n").split("\t")
    if len(fields) != 11:
        return None
    url, first_status, first_ttfb, first_total, first_bytes, first_encoding, repeat_status, repeat_ttfb, repeat_total, repeat_bytes, repeat_encoding = fields
    return {
        "url": url,
        "first_status": first_status,
        "first_ttfb": float(first_ttfb) * 1000 if first_ttfb else None,
        "first_total": float(first_total) * 1000 if first_total else None,
        "first_bytes": first_bytes,
        "first_encoding": first_encoding.strip() or "identity",
        "repeat_status": repeat_status,
        "repeat_ttfb": float(repeat_ttfb) * 1000 if repeat_ttfb else None,
        "repeat_total": float(repeat_total) * 1000 if repeat_total else None,
        "repeat_bytes": repeat_bytes,
        "repeat_encoding": repeat_encoding.strip() or "identity",
    }

with open(sys.argv[1], encoding="utf-8") as source:
    rows = [parsed for line in source if (parsed := parse_row(line)) is not None]

sitemap_host = urllib.parse.urlsplit(sys.argv[2]).netloc
user_agent = sys.argv[3]
export_path = sys.argv[4]
compression = sys.argv[5]
baseline = sys.argv[6]
for row in rows:
    parsed = urllib.parse.urlsplit(row["url"])
    row["label"] = (parsed.path or "/") + (f"?{parsed.query}" if parsed.query else "")
    if parsed.netloc and parsed.netloc != sitemap_host:
        row["label"] = parsed.netloc + row["label"]

tty = sys.stdout.isatty()
use_color = tty and "NO_COLOR" not in os.environ and os.environ.get("CLICOLOR", "1") != "0"
colors = {
    "reset": "\033[0m", "bold": "\033[1m", "dim": "\033[2m",
    "red": "\033[31m", "green": "\033[32m", "yellow": "\033[33m",
    "blue": "\033[34m", "cyan": "\033[36m", "magenta": "\033[35m",
}

def paint(value, style):
    if not use_color:
        return str(value)
    return f"{colors[style]}{value}{colors['reset']}"

def summary(label, key):
    status_key = "first_status" if key.startswith("first_") else "repeat_status"
    values = [
        row[key] for row in rows
        if row[key] is not None and row[status_key].isdigit() and 200 <= int(row[status_key]) < 300
    ]
    if not values:
        return f"{label}: no successful measurements"
    return (
        f"{label}: n={len(values)}  median={statistics.median(values):.1f} ms  "
        f"mean={statistics.fmean(values):.1f} ms  min={min(values):.1f} ms  max={max(values):.1f} ms"
    )

summaries = [
    summary("First hit total", "first_total"),
    summary("Repeat hit total", "repeat_total"),
    summary("First hit TTFB", "first_ttfb"),
    summary("Repeat hit TTFB", "repeat_ttfb"),
]
print(paint(f"Pages measured: {len(rows)}", "bold"))
first_encodings = Counter(row["first_encoding"] for row in rows)
repeat_encodings = Counter(row["repeat_encoding"] for row in rows)
first_codes = Counter(row["first_status"] for row in rows)
repeat_codes = Counter(row["repeat_status"] for row in rows)
unexpected = [row for row in rows if row["first_status"] != "200" or row["repeat_status"] != "200"]
print(f"Server Content-Encoding: first={dict(first_encodings)}; repeat={dict(repeat_encodings)}")
print(f"HTTP status counts: first={dict(first_codes)}; repeat={dict(repeat_codes)}")
if unexpected:
    print("Unexpected HTTP responses (excluded from successful timing summaries):")
    for row in unexpected:
        print(f"  {row['label']}: {row['first_status']}/{row['repeat_status']}")
for line in summaries:
    label, values = line.split(":", 1)
    print(f"{paint(label, 'cyan')}:{values}")

def status_color(status):
    try:
        code = int(status)
    except ValueError:
        return "red"
    return "green" if 200 <= code < 300 else "yellow" if 300 <= code < 400 else "red"

def time_color(value, repeat=False):
    if value is None:
        return "red"
    if value <= (200 if repeat else 300):
        return "green"
    if value <= (500 if repeat else 700):
        return "yellow"
    return "red"

def milliseconds(value):
    return "—" if value is None else f"{value:.1f}"

def cell(value, width, style=None, align="left"):
    text = str(value)
    if len(text) > width:
        text = text[:max(1, width - 1)] + "…"
    padding = " " * max(0, width - len(text))
    text = padding + text if align == "right" else text + padding
    return paint(text, style) if style else text

def compact_bytes(value):
    try:
        size = float(value)
    except (TypeError, ValueError):
        return "—"
    if size >= 1024 * 1024:
        return f"{size / (1024 * 1024):.1f} MiB"
    if size >= 1024:
        return f"{size / 1024:.0f} KiB"
    return f"{size:.0f} B"

def markdown_table():
    lines = [
        "| Path | HTTP first/repeat | ENC first/repeat | TTFB ms first/repeat | Total ms first/repeat | WIRE |",
        "|---|---:|---:|---:|---:|---:|",
    ]
    for row in rows:
        size = compact_bytes(row["repeat_bytes"] or row["first_bytes"])
        lines.append(
            f"| `{row['label']}` | {row['first_status']}/{row['repeat_status']} "
            f"| {row['first_encoding']}/{row['repeat_encoding']} "
            f"| {milliseconds(row['first_ttfb'])}/{milliseconds(row['repeat_ttfb'])} "
            f"| {milliseconds(row['first_total'])}/{milliseconds(row['repeat_total'])} | {size} |"
        )
    return lines

if tty:
    terminal_width = shutil.get_terminal_size((100, 24)).columns
    path_width = max(8, min(42, terminal_width - 68))
    headers = ["PATH", "HTTP 1/2", "ENC 1/2", "TTFB ms 1/2", "TOTAL ms 1/2", "WIRE"]
    widths = [path_width, 8, 10, 14, 14, 8]
    if terminal_width < 83:
        print()
        for row in rows:
            label = row["label"]
            if len(label) > terminal_width:
                label = label[:max(1, terminal_width - 1)] + "…"
            status = f"{row['first_status']}/{row['repeat_status']}"
            ttfb = f"{milliseconds(row['first_ttfb'])}/{milliseconds(row['repeat_ttfb'])}"
            total = f"{milliseconds(row['first_total'])}/{milliseconds(row['repeat_total'])}"
            status_text = paint(status, status_color(row["repeat_status"]))
            total_text = paint(total, time_color(row["repeat_total"], repeat=True))
            print(paint(label, "bold"))
            encodings = f"{row['first_encoding']}/{row['repeat_encoding']}"
            print(f"  HTTP {status_text}  ENC {encodings}  TTFB {ttfb} ms  Total {total_text} ms  Wire {compact_bytes(row['repeat_bytes'] or row['first_bytes'])}")
    else:
        rule = "+" + "+".join("-" * (width + 2) for width in widths) + "+"
        print()
        print(paint(rule, "dim"))
        print("| " + " | ".join(paint(header.ljust(width), "bold") for header, width in zip(headers, widths)) + " |")
        print(paint(rule, "dim"))
        for row in rows:
            statuses = f"{row['first_status']}/{row['repeat_status']}"
            encodings = f"{row['first_encoding']}/{row['repeat_encoding']}"
            ttfb = f"{milliseconds(row['first_ttfb'])}/{milliseconds(row['repeat_ttfb'])}"
            total = f"{milliseconds(row['first_total'])}/{milliseconds(row['repeat_total'])}"
            size = compact_bytes(row["repeat_bytes"] or row["first_bytes"])
            print(
                f"| {cell(row['label'], widths[0])} | "
                f"{cell(statuses, widths[1], status_color(row['repeat_status']), 'right')} | "
                f"{cell(encodings, widths[2], 'magenta', 'right')} | "
                f"{cell(ttfb, widths[3], 'blue', 'right')} | "
                f"{cell(total, widths[4], time_color(row['repeat_total'], repeat=True), 'right')} | "
                f"{cell(size, widths[5], None, 'right')} |"
            )
        print(paint(rule, "dim"))
else:
    print()
    print("\n".join(markdown_table()))

if export_path:
    generated = datetime.now(timezone.utc).astimezone().isoformat(timespec="seconds")
    first_codes = Counter(row["first_status"] for row in rows)
    repeat_codes = Counter(row["repeat_status"] for row in rows)
    report = [
        "Deploy measurement report",
        f"Generated: {generated}",
        f"Sitemap: {sys.argv[2]}",
        f"User-Agent: {user_agent}",
        f"Compression: curl --compressed; encodings accepted by this curl: {compression}; each row reports the server-selected Content-Encoding.",
        "Sitemap transport baseline, same host but not a rendered page:",
        *baseline.splitlines(),
        f"First hit Content-Encoding: {dict(first_encodings)}",
        f"Repeat hit Content-Encoding: {dict(repeat_encodings)}",
        "Method: each page was requested twice; the repeat reuses the same curl connection.",
        "Why: curl advertises its supported encodings in Accept-Encoding, then the server chooses one. WIRE counts compressed response bytes; curl decompresses locally. Brotli is used only when the server returns Content-Encoding: br.",
        "Scope: HTML response only; linked images, stylesheets and scripts are not requested.",
        f"Pages measured: {len(rows)}",
        f"First hit HTTP statuses: {dict(first_codes)}",
        f"Repeat hit HTTP statuses: {dict(repeat_codes)}",
        f"Unexpected HTTP responses: {len(unexpected)} (excluded from successful timing summaries)",
        "",
        *summaries,
        "",
        *markdown_table(),
        "",
    ]
    with open(export_path, "w", encoding="utf-8") as destination:
        destination.write("\n".join(report))
if unexpected:
    raise SystemExit(1)
PY
if [[ "$EXPORT_REPORT" == true ]]; then
    printf '\nExport written: %s\n' "$EXPORT_PATH"
fi
