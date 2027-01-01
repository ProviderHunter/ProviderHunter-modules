#!/bin/sh
# ProviderHunter — server benchmark (PH-YABS)
# Run this on YOUR OWN VPS; it measures CPU/disk/network with yabs.sh and sends
# the result to your listing on providerhunter.com. One-shot: leaves nothing behind.
#
#   curl -fsSL https://providerhunter.com/bench/run.sh | sudo sh -s -- <TOKEN> [quick]
#
# <TOKEN> = your benchmark key from your provider panel (/account).
# [quick] = optional; skips Geekbench (faster, no upload to Primate Labs).
#
# Open source, no obfuscation — read it before you run it:
#   https://github.com/ProviderHunter/ProviderHunter-modules/blob/main/bench/run.sh
#
# What it does: downloads yabs.sh (pinned SHA-256), runs it, reads the resulting
# JSON and sends it once over HTTPS. No secrets are embedded; the token is an argument.
set -eu

SITE="${PH_SITE:-https://providerhunter.com}"
YABS_SHA="752809c85ce5870a081e86bb7e5220de68ea34c62238ea894cb1312e1c6e6a87"
UA="ph-bench/1.0 (+https://providerhunter.com)"

TOKEN="${1:-}"
MODE="${2:-full}"

say() { printf '%s\n' "$*" >&2; }

if [ -z "$TOKEN" ]; then
    say "ERROR: missing token."
    say "Usage: curl -fsSL $SITE/bench/run.sh | sudo sh -s -- <TOKEN> [quick]"
    exit 1
fi

# curl or wget
if command -v curl >/dev/null 2>&1; then
    DL="curl -fsSL"
    DLH="curl -fsSL -H"
elif command -v wget >/dev/null 2>&1; then
    DL="wget -qO-"
    DLH=""
else
    say "ERROR: you need curl or wget."
    exit 1
fi

# yabs.sh needs bash (it uses [[ ]], arrays) — it does NOT run on dash / POSIX sh.
if command -v bash >/dev/null 2>&1; then
    BASH_BIN="$(command -v bash)"
else
    say "ERROR: yabs.sh needs 'bash'. Install it and try again (e.g. apt-get install -y bash)."
    exit 1
fi

WORK="$(mktemp -d /tmp/ph-bench.XXXXXX)"
cleanup() { rm -rf "$WORK" 2>/dev/null || true; }
trap cleanup EXIT INT TERM

YABS_FLAGS=""
if [ "$MODE" = "quick" ]; then
    YABS_FLAGS="-g"   # skip Geekbench
    say ">> Quick mode: no Geekbench (disk + network only)."
else
    say ">> Full mode: CPU (Geekbench) + disk + network. May take a few minutes"
    say "   and downloads Geekbench (~100MB) from Primate Labs."
fi

# 1) Download yabs from our mirror and verify the checksum.
say ">> Downloading yabs.sh from $SITE ..."
$DL "$SITE/bench/yabs.sh" > "$WORK/yabs.sh" 2>/dev/null || {
    say "ERROR: could not download yabs.sh."
    exit 1
}
if command -v sha256sum >/dev/null 2>&1; then
    GOT="$(sha256sum "$WORK/yabs.sh" | awk '{print $1}')"
    if [ "$GOT" != "$YABS_SHA" ]; then
        say "ERROR: yabs.sh SHA-256 mismatch (expected $YABS_SHA, got $GOT). Aborting."
        exit 1
    fi
    say ">> SHA-256 OK."
fi

# 2) Run yabs, write JSON to disk.
JSON="$WORK/result.json"
say ">> Running the benchmark ..."
# shellcheck disable=SC2086
"$BASH_BIN" "$WORK/yabs.sh" $YABS_FLAGS -w "$JSON" || true

if [ ! -s "$JSON" ]; then
    say "ERROR: yabs produced no JSON result."
    exit 1
fi

# yabs writes JSON on a SINGLE line. Occasionally the network test (iperf) leaves a
# raw newline inside a string value -> invalid JSON (422 on submit).
# Strip control characters; harmless for valid JSON (it contains none).
CLEAN="$WORK/result.clean.json"
tr -d '\r\n\t' < "$JSON" > "$CLEAN" && mv "$CLEAN" "$JSON"

# Safety net: if a parser is available, never send invalid JSON.
if command -v python3 >/dev/null 2>&1; then
    python3 -c 'import json,sys; json.load(open(sys.argv[1]))' "$JSON" 2>/dev/null || {
        say "ERROR: yabs produced invalid JSON. Please retry (optionally with 'quick')."
        exit 1
    }
elif command -v jq >/dev/null 2>&1; then
    jq -e . "$JSON" >/dev/null 2>&1 || {
        say "ERROR: yabs produced invalid JSON. Please retry (optionally with 'quick')."
        exit 1
    }
fi

# 3) Public IP (IPv4), so the site can use it for the ASN check.
PUBIP=""
for u in "https://1.1.1.1/cdn-cgi/trace" "https://speed.cloudflare.com/cdn-cgi/trace"; do
    if command -v curl >/dev/null 2>&1; then
        LINE="$(curl -fsS -H "User-Agent: $UA" "$u" 2>/dev/null | grep '^ip=' || true)"
    else
        LINE="$(wget -qO- --header="User-Agent: $UA" "$u" 2>/dev/null | grep '^ip=' || true)"
    fi
    PUBIP="${LINE#ip=}"
    [ -n "$PUBIP" ] && break
done

# 4) Submit the result.
say ">> Sending the result to $SITE ..."
URL="$SITE/api/v1/bench/submit"
if command -v curl >/dev/null 2>&1; then
    RESP="$(curl -fsS -X POST "$URL" \
        -H "Authorization: Bearer $TOKEN" \
        -H "Content-Type: application/json" \
        -H "Accept: application/json" \
        -H "User-Agent: $UA" \
        -H "X-Public-Ip: $PUBIP" \
        --data-binary @"$JSON" 2>&1)" || {
        say "ERROR while sending: $RESP"
        exit 1
    }
else
    RESP="$(wget -qO- --header="Authorization: Bearer $TOKEN" \
        --header="Content-Type: application/json" \
        --header="User-Agent: $UA" \
        --header="X-Public-Ip: $PUBIP" \
        --post-file="$JSON" "$URL" 2>&1)" || {
        say "ERROR while sending."
        exit 1
    }
fi

say ""
say ">> Done! Response: $RESP"
say ">> The benchmark will appear on your listing at $SITE."
