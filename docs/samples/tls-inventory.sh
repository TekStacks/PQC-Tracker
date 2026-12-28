#!/usr/bin/env bash
# tls-inventory.sh
# Read-only TLS and certificate inventory for a list of hosts YOU supply.
#
# What it does, per target: opens a normal TLS handshake (the same thing a
# browser does), records the negotiated TLS version, cipher, key exchange
# group and the server certificate details, then disconnects. It sends no
# data, changes nothing, and does not scan ports or enumerate ciphers.
# It only connects to hosts listed in the targets file.
#
# Needs: bash, openssl, coreutils (timeout, date). All are in stock Ubuntu on WSL.
# OpenSSL 3.5 or newer is needed for the post-quantum (ML-KEM hybrid) test.
# Ubuntu 24.04 ships 3.0, so that column will say "Not tested" there.
#
# Usage:
#   ./tls-inventory.sh targets.csv [output.csv]
#   TIMEOUT=15 ./tls-inventory.sh targets.csv     # per-connection timeout, default 10s
#
# Optional upload to the findings tracker (off unless TRACKER_URL is set):
#   export TRACKER_URL="https://tracker.example.org/api/findings"   # full endpoint
#   read -rs TRACKER_TOKEN; export TRACKER_TOKEN                      # keeps it out of history
#   ./tls-inventory.sh targets.csv
# The CSV is always written first. Rows are then POSTed as one JSON array,
# each object keyed by the CSV column names, with "Authorization: Bearer <token>".
# Upload needs curl and python3 (both in stock Ubuntu). https only, except localhost.
#
# targets.csv, one target per line, only host is required:
#   host,port,system,owner,vendor,protects,vendor_run,starttls
#   www.example.org,443,Public website,Marketing,,Public site,N,
#   mail.example.org,587,Mail relay,IT,,Outbound mail,N,smtp
# - port defaults to 443
# - starttls is optional; if blank it is guessed from the port
#   (21 ftp, 25/587 smtp, 110 pop3, 143 imap, 389 ldap, 3306 mysql, 5432 postgres)
# - do not put commas inside fields; lines starting with # are skipped

set -u

TIMEOUT="${TIMEOUT:-10}"
PQ_GROUP="X25519MLKEM768"

usage() { sed -n '2,40p' "$0" | sed 's/^# \{0,1\}//'; exit 1; }

in="${1:-}"
out="${2:-tls-inventory-$(date +%Y%m%d-%H%M).csv}"
[ -n "$in" ] && [ -f "$in" ] || usage

for cmd in openssl timeout date awk sed grep; do
  command -v "$cmd" >/dev/null 2>&1 || { echo "Missing required command: $cmd" >&2; exit 1; }
done

ossl_ver="$(openssl version | awk '{print $2}')"
ossl_major="${ossl_ver%%.*}"
ossl_minor="$(echo "$ossl_ver" | cut -d. -f2)"
pq_capable=no
if [ "$ossl_major" -gt 3 ] 2>/dev/null || { [ "$ossl_major" -eq 3 ] && [ "$ossl_minor" -ge 5 ]; } 2>/dev/null; then
  pq_capable=yes
fi

csv() { local s="${1//\"/\"\"}"; printf '"%s"' "$s"; }
row() { local first=1 f; for f in "$@"; do [ $first -eq 1 ] && first=0 || printf ','; csv "$f"; done; printf '\r\n'; }

starttls_for_port() {
  case "$1" in
    21) echo ftp ;; 25|587) echo smtp ;; 110) echo pop3 ;; 143) echo imap ;;
    389) echo ldap ;; 3306) echo mysql ;; 5432) echo postgres ;; *) echo "" ;;
  esac
}

is_ip() { [[ "$1" =~ ^[0-9.]+$ || "$1" == *:* ]]; }

field() { grep -m1 -E "$1" <<<"$2" | sed -E "s/$1//; s/^[[:space:]]+//; s/[[:space:]]+$//"; }

# One handshake. Extra args are appended. Prints s_client output.
handshake() {
  local host="$1" port="$2" st="$3"; shift 3
  local target="$host:$port"
  [[ "$host" == *:* ]] && target="[$host]:$port"
  local args=(-connect "$target")
  is_ip "$host" || args+=(-servername "$host")
  [ -n "$st" ] && args+=(-starttls "$st")
  timeout "$TIMEOUT" openssl s_client "${args[@]}" "$@" </dev/null 2>&1
}

# s_client prints "New, TLSv1.3, Cipher is TLS_AES_256_GCM_SHA384" after a
# good handshake, and "New, (NONE), Cipher is (NONE)" after a failed one.
neg_proto()  { grep -m1 -E '^New, ' <<<"$1" | sed -E 's/^New, ([^,]+), Cipher is .*/\1/'; }
neg_cipher() { grep -m1 -E '^New, ' <<<"$1" | sed -E 's/^New, [^,]+, Cipher is (.*)$/\1/'; }
ok_handshake() {
  local p c
  p="$(neg_proto "$1")"; c="$(neg_cipher "$1")"
  [ -n "$p" ] && [ -n "$c" ] && [ "$p" != "(NONE)" ] && [ "$c" != "(NONE)" ] && [ "$c" != "0000" ]
}

header=(
  "System or endpoint" "Host" "Port" "Owner" "Vendor" "Vendor-run (Y/N)" "What it protects"
  "Protocol / TLS version" "Cipher suite" "Key exchange group" "PQ hybrid key exchange"
  "Cert key type" "Cert key size (bits)" "Cert signature algorithm" "Cert issuer" "Cert subject"
  "Cert SANs" "Cert expiry (UTC)" "Days to expiry" "Cert chain trusted"
  "Data secrecy lifetime (years)" "Who can change it" "Priority" "Notes"
  "Scan date" "Scan tool" "Scan error"
)

scan_date="$(date -u +%Y-%m-%d)"
tool="tls-inventory.sh / OpenSSL $ossl_ver"

row "${header[@]}" > "$out"
count=0

while IFS= read -r line || [ -n "$line" ]; do
  line="${line//$'\r'/}"
  [[ -z "${line// /}" || "$line" =~ ^[[:space:]]*# ]] && continue
  IFS=, read -r host port system owner vendor protects vendor_run st <<<"$line"
  host="$(echo "${host:-}" | xargs)"
  [ -z "$host" ] && continue
  [[ "${host,,}" == "host" ]] && continue   # header line
  port="$(echo "${port:-}" | xargs)"; port="${port:-443}"
  st="$(echo "${st:-}" | xargs)"; [ -z "$st" ] && st="$(starttls_for_port "$port")"

  count=$((count + 1))
  echo "[$count] $host:$port${st:+ (starttls $st)}" >&2

  proto="" cipher="" group="" pq="" keytype="" keybits="" sigalg="" issuer="" subject=""
  sans="" expiry="" days="" trusted="" notes="" err=""

  raw="$(handshake "$host" "$port" "$st")"
  if ! ok_handshake "$raw"; then
    # Retry once allowing old protocols and weak settings, so servers that only
    # speak TLS 1.0/1.1 still get recorded instead of showing as "failed".
    legacy="$(OPENSSL_CONF=/dev/null handshake "$host" "$port" "$st" -cipher 'ALL:@SECLEVEL=0' -legacy_server_connect)"
    if ok_handshake "$legacy"; then
      raw="$legacy"
      notes="Only connects with legacy/weak client settings. Server allows old TLS or weak crypto."
    else
      err="$(grep -m1 -iE 'errno|refused|timed out|unknown|no route|handshake failure|alert|error' <<<"$raw" | cut -c1-200)"
      [ -z "$err" ] && err="No TLS handshake (timeout after ${TIMEOUT}s, closed port, or not TLS)"
      row "${system:-}" "$host" "$port" "${owner:-}" "${vendor:-}" "${vendor_run:-}" "${protects:-}" \
          "" "" "" "" "" "" "" "" "" "" "" "" "" "" "" "" "" "$scan_date" "$tool" "$err" >> "$out"
      continue
    fi
  fi

  proto="$(neg_proto "$raw")"
  cipher="$(neg_cipher "$raw")"
  group="$(field '^(Negotiated TLS1\.3 group|Server Temp Key|Peer Temp Key):' "$raw")"
  if [ -z "$group" ] && [[ "$proto" != "TLSv1.3" && "$cipher" != *DHE* ]]; then
    group="RSA key transport (no forward secrecy)"
  fi

  if [[ "$group" == *MLKEM* || "$group" == *mlkem* ]]; then
    pq="Yes ($group)"
  elif [ "$proto" != "TLSv1.3" ]; then
    pq="No (server negotiated $proto; ML-KEM needs TLS 1.3)"
  elif [ "$pq_capable" = yes ]; then
    pqraw="$(handshake "$host" "$port" "$st" -tls1_3 -groups "$PQ_GROUP")"
    if ok_handshake "$pqraw"; then pq="Yes ($PQ_GROUP)"; else pq="No"; fi
  else
    pq="Not tested (needs OpenSSL 3.5+, this is $ossl_ver)"
  fi

  verify="$(field '^[[:space:]]*Verify return code:' "$raw")"
  if [[ "$verify" == 0* ]]; then trusted="Yes"; else trusted="No: ${verify:-unknown}"; fi

  leaf="$(awk '/-----BEGIN CERTIFICATE-----/{f=1} f{print} /-----END CERTIFICATE-----/{if(f) exit}' <<<"$raw")"
  if [ -n "$leaf" ]; then
    text="$(openssl x509 -noout -text <<<"$leaf" 2>/dev/null)"
    alg="$(field '^[[:space:]]*Public Key Algorithm:' "$text")"
    keybits="$(grep -m1 -oE 'Public-Key: \(([0-9]+) bit\)' <<<"$text" | grep -oE '[0-9]+')"
    curve="$(field '^[[:space:]]*NIST CURVE:' "$text")"
    [ -z "$curve" ] && curve="$(field '^[[:space:]]*ASN1 OID:' "$text")"
    case "$alg" in
      rsaEncryption) keytype="RSA" ;;
      rsassaPss) keytype="RSA-PSS" ;;
      id-ecPublicKey) keytype="ECDSA${curve:+ $curve}" ;;
      *) keytype="$alg" ;;
    esac
    sigalg="$(field '^[[:space:]]*Signature Algorithm:' "$text")"
    issuer="$(openssl x509 -noout -issuer -nameopt RFC2253 <<<"$leaf" 2>/dev/null | sed 's/^issuer=//')"
    subject="$(openssl x509 -noout -subject -nameopt RFC2253 <<<"$leaf" 2>/dev/null | sed 's/^subject=//')"
    sans="$(openssl x509 -noout -ext subjectAltName <<<"$leaf" 2>/dev/null | tail -n +2 | sed 's/^[[:space:]]*//' | tr '\n' ' ' | sed 's/[[:space:]]*$//')"
    enddate="$(openssl x509 -noout -enddate <<<"$leaf" 2>/dev/null | cut -d= -f2)"
    if [ -n "$enddate" ]; then
      expiry="$(date -u -d "$enddate" +%Y-%m-%d 2>/dev/null)"
      days="$(( ( $(date -u -d "$enddate" +%s) - $(date -u +%s) ) / 86400 ))"
    fi
  else
    err="Handshake worked but no certificate was returned"
  fi

  row "${system:-}" "$host" "$port" "${owner:-}" "${vendor:-}" "${vendor_run:-}" "${protects:-}" \
      "$proto" "$cipher" "$group" "$pq" "$keytype" "$keybits" "$sigalg" "$issuer" "$subject" \
      "$sans" "$expiry" "$days" "$trusted" "" "" "" "$notes" "$scan_date" "$tool" "$err" >> "$out"
done < "$in"

echo "Done. $count target(s) written to $out" >&2

# ---- Optional upload --------------------------------------------------------
if [ -n "${TRACKER_URL:-}" ]; then
  case "$TRACKER_URL" in
    https://*|http://localhost*|http://127.0.0.1*) ;;
    *) echo "Upload skipped: TRACKER_URL must start with https:// (CSV is still at $out)" >&2; exit 2 ;;
  esac
  [ -n "${TRACKER_TOKEN:-}" ] || { echo "Upload skipped: TRACKER_TOKEN is not set (CSV is still at $out)" >&2; exit 2; }
  for cmd in curl python3; do
    command -v "$cmd" >/dev/null 2>&1 || { echo "Upload skipped: $cmd not installed (CSV is still at $out)" >&2; exit 2; }
  done
  echo "Uploading $count row(s) to $TRACKER_URL" >&2
  answer="$(mktemp)"
  trap 'rm -f "$answer"' EXIT
  status="$(python3 -I -c 'import csv,json,sys; print(json.dumps(list(csv.DictReader(open(sys.argv[1], newline="", encoding="utf-8")))))' "$out" \
    | curl -sS -o "$answer" -w '%{http_code}' --max-time 60 -X POST \
        -H "Content-Type: application/json" \
        -H @<(printf 'Authorization: Bearer %s\n' "$TRACKER_TOKEN") \
        --data-binary @- "$TRACKER_URL")"
  # Prints the counts and each rejected row from the answer. An answer that will not parse prints nothing.
  # Server text can echo uploaded values, so control characters never reach the terminal.
  print_answer() {
    python3 -I -c '
import json, sys, unicodedata
clean = lambda v: "".join(ch for ch in str(v) if unicodedata.category(ch)[0] != "C")
try:
    a = json.load(open(sys.argv[1], encoding="utf-8"))
    if "counts" in a:
        c = a["counts"]
        print(", ".join("%d %s" % (int(c[k]), k) for k in ("new", "changed", "unchanged", "unreachable", "rejected")))
        for r in a.get("rejected") or []:
            print("Rejected row %s: %s" % (clean(r.get("row")), clean(r.get("reason"))))
    else:
        for key, reasons in (a.get("errors") or {}).items():
            if key.startswith("rows."):
                for reason in reasons:
                    print("Rejected row %s: %s" % (clean(key[5:]), clean(reason)))
except Exception:
    pass
' "$answer" >&2
  }
  if [[ "$status" == 2* ]]; then
    echo "Upload OK (HTTP $status)" >&2
    print_answer
  else
    echo "Upload failed (HTTP ${status:-no response}). CSV is still at $out" >&2
    [ "$status" = 422 ] && print_answer
    exit 3
  fi
fi
