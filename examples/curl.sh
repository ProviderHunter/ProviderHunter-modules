#!/usr/bin/env bash
#
# Plain curl examples — no PHP needed.
#
#   export PROVIDERHUNTER_KEY=phk_your_key
#   ./curl.sh
#
set -euo pipefail

KEY="${PROVIDERHUNTER_KEY:?Set PROVIDERHUNTER_KEY first (export PROVIDERHUNTER_KEY=phk_xxx)}"
BASE="${PROVIDERHUNTER_BASE:-https://providerhunter.com}"

echo "== 1) Test the key =="
curl -sS "$BASE/api/v1/ping" -H "Authorization: Bearer $KEY"; echo

echo "== 2) Push full catalog =="
curl -sS -X POST "$BASE/api/v1/catalog" \
  -H "Authorization: Bearer $KEY" \
  -H "Content-Type: application/json" \
  -d '{"plans":[
    {"id":"vps-1","name":"VPS Starter","type":"vps","price":4.99,"currency":"USD","period":"monthly","cpu":1,"ram_mb":2048,"disk_gb":40,"url":"https://your-host.com/vps-starter","stock":"in"},
    {"id":"vps-2","name":"VPS Pro","price":8.99,"stock":"out"}
  ]}'; echo

echo "== 3) Update only stock =="
curl -sS -X POST "$BASE/api/v1/stock" \
  -H "Authorization: Bearer $KEY" \
  -H "Content-Type: application/json" \
  -d '{"stock":[{"id":"vps-1","status":"in"},{"id":"vps-2","status":"out"}]}'; echo
