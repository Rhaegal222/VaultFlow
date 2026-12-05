#!/usr/bin/env bash
# Synthetic isolation only. No GitHub networking or real credentials.
set -euo pipefail
tmp=$(mktemp -d)
container="vf-metadata-synthetic-$$"
watchdog="vf-watchdog-synthetic-$$"
cleanup() {
  docker rm -f "$container" "$watchdog" >/dev/null 2>&1 || true
  sudo rm -rf -- "$tmp"
}
trap cleanup EXIT
mkdir "$tmp"/{release,metadata,publisher,ipc,synthetic-key}
chmod 755 "$tmp" "$tmp/release"
sudo chown 12104:12100 "$tmp/metadata" "$tmp/ipc" "$tmp/synthetic-key"
sudo chmod 700 "$tmp/metadata" "$tmp/synthetic-key"
sudo chmod 750 "$tmp/ipc"
sudo chown 12105:12100 "$tmp/publisher"
sudo chmod 700 "$tmp/publisher"
sudo sh -c 'umask 077; printf synthetic-only > "$1"' sh "$tmp/synthetic-key/app.pem"
sudo chown 12104:12100 "$tmp/synthetic-key/app.pem"
sudo chmod 400 "$tmp/synthetic-key/app.pem"
openssl genpkey -algorithm ED25519 -out "$tmp/owner.pem"
openssl pkey -in "$tmp/owner.pem" -pubout -out "$tmp/release/owner.pub"
openssl genpkey -algorithm ED25519 -out "$tmp/scanner.pem"
openssl pkey -in "$tmp/scanner.pem" -pubout -out "$tmp/release/scanner.pub"
chmod 400 "$tmp/owner.pem" "$tmp/scanner.pem"
read -r PACKAGE POLICY <<< "$(docker run --rm --network none vf-synthetic python3 -B -m v2.manifest digest)"
BASE=$(docker run --rm --network none vf-synthetic cat /app/build-base.txt)
INVENTORY=$(docker run --rm --network none vf-synthetic sha256sum /app/apt-inventory.txt | cut -d' ' -f1)
# Deliberately synthetic signed identity for testing container behavior only;
# this is NOT a production registry/image/SBOM attestation or host preflight.
export FIXTURE="$tmp" PACKAGE POLICY BASE INVENTORY
export VERIFIER_IMAGE=example/synthetic@sha256:1111111111111111111111111111111111111111111111111111111111111111
export PUBLISH_CHECKS=0
python3 - <<'PY'
import os
from pathlib import Path
from v2.core import canonical,sign,sha
p=Path(os.environ["FIXTURE"]);r=p/"release"
d="a"*64
b={"schema":2,"generation":d,"package":os.environ["PACKAGE"],"policy":os.environ["POLICY"],
   "main":"1"*40,"image":os.environ["VERIFIER_IMAGE"],"base_image":os.environ["BASE"],
   "config":d,"sbom":d,"vulnerability_report":d,"apt_inventory":os.environ["INVENTORY"],
   "scanner_key":sha((r/"scanner.pub").read_bytes()),"publish":False}
(r/"manifest.json").write_bytes(canonical({"body":b,"signature":sign(b,p/"owner.pem")}))
PY
chmod 644 "$tmp/release/"*
common=(--network none --read-only --cap-drop ALL --security-opt no-new-privileges:true
  --tmpfs /tmp:rw,noexec,nosuid,nodev,size=64m,mode=1777
  -e VERIFIER_IMAGE -e PUBLISH_CHECKS -v "$tmp/release:/release:ro")
metadata=(--user 12104:12100 -v "$tmp/metadata:/state:rw" -v "$tmp/ipc:/ipc/metadata:rw")
publisher=(--user 12105:12100 -v "$tmp/publisher:/state:rw")
docker run --rm "${common[@]}" "${metadata[@]}" vf-synthetic python3 -B -m v2.service init metadata
docker run --rm "${common[@]}" "${publisher[@]}" vf-synthetic python3 -B -m v2.service init publisher
docker run -d --name "$container" "${common[@]}" "${metadata[@]}" \
  -v "$tmp/synthetic-key/app.pem:/run/secrets/metadata_app_key:ro" \
  vf-synthetic python3 -B -m v2.service metadata >/dev/null
for i in $(seq 1 30); do
  if sudo test -S "$tmp/ipc/rpc.sock"; then break; fi
  sleep 1
done
sudo test -S "$tmp/ipc/rpc.sock"
docker exec "$container" sh -ec 'test "$(id -u)" = 12104; test -r /run/secrets/metadata_app_key; test ! -e /run/secrets/checks_app_key; test ! -e /app/worker.py'
docker run --rm "${common[@]}" --user 12105:12100 -v "$tmp/ipc:/ipc/metadata:ro" vf-synthetic \
  python3 -B -c 'from v2.core import call; assert call("metadata","health",timeout=3)=={"ready":True}'
docker run --rm "${common[@]}" --user 12101:12100 -v "$tmp/ipc:/ipc/metadata:ro" vf-synthetic python3 -B -c '
from v2.core import call
from auth import Denied
try: call("metadata","health",timeout=3)
except Denied: pass
else: raise SystemExit("unauthorized peer accepted")
'
docker run --rm "${common[@]}" --user 12103:12100 -v "$tmp/ipc:/ipc/metadata:ro" \
  -v "$tmp/synthetic-key/app.pem:/synthetic-forbidden.pem:ro" vf-synthetic python3 -B -c '
from v2.core import call
from auth import Denied
try: open("/synthetic-forbidden.pem","rb").read()
except PermissionError: pass
else: raise SystemExit("cross-domain key read")
try: call("metadata","health",timeout=3)
except Denied: pass
else: raise SystemExit("unauthorized operation accepted")
'
docker run --rm "${common[@]}" "${publisher[@]}" vf-synthetic python3 -B -c '
from v2.core import state
c=state("/state/publisher.sqlite3","publisher","a"*64)
c.execute("INSERT INTO attestations VALUES(?,?,?,?,?,NULL,NULL,0)",("synthetic","synthetic","{}","synthetic","success"))
'
docker run -d --name "$watchdog" "${common[@]}" "${publisher[@]}" \
  vf-synthetic python3 -B -m v2.service watchdog >/dev/null
sleep 4
docker run --rm "${common[@]}" "${publisher[@]}" vf-synthetic python3 -B -c '
from v2.core import state,CLOCK
c=state("/state/publisher.sqlite3","publisher","a"*64)
assert c.execute("SELECT state FROM attestations").fetchone()==("invalidating",)
assert 0<=CLOCK.now()-c.execute("SELECT seen FROM heartbeat").fetchone()[0]<=8
'
echo synthetic_container_uid_ipc_watchdog=passed
