#!/usr/bin/env bash
# Opt-in isolated native transport fixture; use a locally prepared test image.
set -euo pipefail
: "${VAULTFLOW_TLS_TEST_IMAGE:?Set a local image containing PHP >=8.4.27 with curl, Python3, openssl, iproute2 and bash}"
root="$(cd "$(dirname "$0")/.." && pwd)"
docker run --rm -i --pull never --network none --cap-drop ALL --cap-add NET_ADMIN --cap-add NET_BIND_SERVICE \
  --security-opt no-new-privileges --read-only --tmpfs /tmp:rw,nosuid,nodev,size=32m \
  --mount "type=bind,src=$root/app/Services/FinancialPlanning/MarketData,dst=/source,readonly" \
  --entrypoint /bin/bash "$VAULTFLOW_TLS_TEST_IMAGE" -se <<'INNER'
set -euo pipefail
php -r 'if (version_compare(PHP_VERSION,"8.4.27","<") || !extension_loaded("curl")) exit(1);'
# Network namespace must have loopback only, no route out.
test "$(ip -o link show | wc -l)" -eq 1
test -z "$(ip route show default)"
ip link set lo up
ip addr add 8.8.8.8/32 dev lo
ip addr add 8.8.4.4/32 dev lo
cd /tmp
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=VaultFlow-synthetic-root \
  -addext 'basicConstraints=critical,CA:TRUE' -addext 'keyUsage=critical,keyCertSign,cRLSign' \
  -keyout root.key -out root.crt >/dev/null 2>&1
openssl req -new -newkey rsa:2048 -nodes -subj /CN=market.example.test \
  -keyout fixture.key -out fixture.csr >/dev/null 2>&1
cat > leaf.ext <<'EXT'
basicConstraints=critical,CA:FALSE
keyUsage=critical,digitalSignature,keyEncipherment
extendedKeyUsage=serverAuth
subjectAltName=DNS:market.example.test,DNS:api.coingecko.com
EXT
openssl x509 -req -in fixture.csr -CA root.crt -CAkey root.key -CAcreateserial \
  -days 1 -extfile leaf.ext -out fixture.crt >/dev/null 2>&1
openssl verify -purpose sslserver -CAfile root.crt -verify_hostname market.example.test fixture.crt
openssl verify -purpose sslserver -CAfile root.crt -verify_hostname api.coingecko.com fixture.crt
cat > server.py <<'PY'
import http.server, ssl, time, sys
address = sys.argv[1] if len(sys.argv) > 1 else '8.8.8.8'
generation = 'old' if address == '8.8.8.8' else 'new'
log_path = '/tmp/requests' if generation == 'old' else '/tmp/requests-new'
class Handler(http.server.BaseHTTPRequestHandler):
    def log_message(self, *args): pass
    def do_GET(self):
        try:
            with open(log_path,'a') as log: log.write(self.path+'\n')
            if self.path.startswith('/slow'):
                time.sleep(2)
            if self.path.startswith('/redirect'):
                self.send_response(302)
                self.send_header('Location', 'https://other.example.test/target')
                self.send_header('Content-Length', '0')
                self.end_headers()
                return
            if self.path == '/rotation':
                body = ('{"generation":"'+generation+'"}').encode('ascii')
            elif self.path.startswith('/body'):
                body = b'x'*1024
            elif self.path.startswith('/api/v3/simple/price'):
                body = b'{"header_ok":true}' if self.headers.get('x-cg-demo-api-key') == 'synthetic-only' else b'{"header_ok":false}'
            else:
                body = b'{"ok":true}'
            self.send_response(200)
            self.send_header('Content-Length', str(len(body)))
            if self.path.startswith('/headers'):
                for i in range(40):
                    self.send_header('X-Fixture-'+str(i), 'a'*1024)
            self.end_headers()
            self.wfile.write(body)
            self.wfile.flush()
        except (BrokenPipeError, ConnectionResetError, ssl.SSLError):
            pass
server = http.server.ThreadingHTTPServer((address,443), Handler)
ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain('fixture.crt','fixture.key')
server.socket = ctx.wrap_socket(server.socket,server_side=True)
open('/tmp/ready' if generation == 'old' else '/tmp/ready-new','w').close()
server.serve_forever()
PY
echo "Synthetic TLS server startup"
python3 -u /tmp/server.py </dev/null &
pid=$!
trap 'kill "$pid" 2>/dev/null || true' EXIT
for i in $(seq 1 100); do
  test ! -f /tmp/ready || break
  if ! kill -0 "$pid" 2>/dev/null; then
    echo "Synthetic TLS server exited before readiness" >&2
    exit 1
  fi
  sleep .1
done
if ! test -f /tmp/ready; then
  echo "Synthetic TLS server readiness deadline exceeded" >&2
  exit 1
fi
echo "Synthetic TLS server ready"
cat > verify.php <<'PHP'
<?php
declare(strict_types=1);
use App\Services\FinancialPlanning\MarketData\{CurlProviderHttpClient,ProviderHttpEndpoint,ProviderHttpResponse,MarketDataFailure,ProviderCredentialSource};
spl_autoload_register(static function(string $class): void {
    $prefix = 'App\\Services\\FinancialPlanning\\MarketData\\';
    if (str_starts_with($class,$prefix)) require '/source/'.substr($class,strlen($prefix)).'.php';
});
function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
$credentials = new class implements ProviderCredentialSource {
    public int $calls = 0;
    public function coinGeckoDemo(): ?string { $this->calls++; return 'synthetic-only'; }
};
$client = new CurlProviderHttpClient(['market.example.test'=>'8.8.8.8','wrong.example.test'=>'8.8.8.8',
    'api.coingecko.com'=>'8.8.8.8'], $credentials);
$get = static function(string $path, string $host='market.example.test', int $timeout=1000, int $bytes=128, ?string $auth=null) use ($client) {
    $endpoint = new ProviderHttpEndpoint($host,$path);
    return $client->get($endpoint,$endpoint->url([]),$timeout,$bytes,$auth);
};
if (getenv('FIXTURE_UNTRUSTED') === '1') {
    $result = $get('/ok');
    check($result instanceof MarketDataFailure,'untrusted CA rejected');
    exit;
}
$result = $get('/ok');
if ($result instanceof MarketDataFailure) {
    printf("Synthetic application positive probe: reason=%s\n", $result->reason);
}
check($result instanceof ProviderHttpResponse && $result->status===200 && $result->body==='{"ok":true}','trusted TLS and exact pin');
check($get('/ok','wrong.example.test') instanceof MarketDataFailure,'wrong hostname rejected');
$result = $get('/redirect');
check($result instanceof ProviderHttpResponse && $result->status===302,'redirect not followed');
foreach (['/headers','/body'] as $path) {
    $result = $get($path);
    check($result instanceof MarketDataFailure && $result->reason==='invalid_response','overflow rejected '.$path);
}
$result = $get('/slow',timeout:150);
check($result instanceof MarketDataFailure && $result->reason==='timeout','timeout');
$result = $get('/ok',auth:'coingecko_demo');
check($result instanceof MarketDataFailure && $result->reason==='authentication' && $credentials->calls===0,'credential destination denied');
$result = $get('/api/v3/simple/price','api.coingecko.com',auth:'coingecko_demo');
check($result instanceof ProviderHttpResponse && $result->body==='{"header_ok":true}' && $credentials->calls===1,'synthetic credential header');
$result = $get('/api/v3/simple/price','api.coingecko.com');
check($result instanceof ProviderHttpResponse && $result->body==='{"header_ok":false}' && $credentials->calls===1,'credential not reused');
$endpoint = new ProviderHttpEndpoint('market.example.test','/ok');
$wrongPin = new CurlProviderHttpClient(['market.example.test'=>'8.8.4.4']);
check($wrongPin->get($endpoint,$endpoint->url([]),300,128) instanceof MarketDataFailure,'wrong pin rejected');
PHP
# Deliberately invalid trust store, then the fixture trust store. No production trust changes.
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=unrelated-fixture \
  -keyout unrelated.key -out unrelated.crt >/dev/null 2>&1
FIXTURE_UNTRUSTED=1 php -d curl.cainfo=/tmp/unrelated.crt -d openssl.cafile=/tmp/unrelated.crt verify.php
# Independent strict probe to separate trust/namespace failures from application behavior.
# Explicit CA is fixture-only; no production client options are changed.
cat > probe.php <<'PHP'
<?php
$curl = curl_init('https://market.example.test/probe');
curl_setopt_array($curl, [
    CURLOPT_CAINFO => '/tmp/root.crt',
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_PROXY => '',
    CURLOPT_NOPROXY => '*',
    CURLOPT_RESOLVE => ['market.example.test:443:8.8.8.8'],
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT_MS => 1000,
]);
$result = curl_exec($curl);
$errno = curl_errno($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$peer = curl_getinfo($curl, CURLINFO_PRIMARY_IP) === '8.8.8.8'
    && (int) curl_getinfo($curl, CURLINFO_PRIMARY_PORT) === 443;
printf("Synthetic strict probe: errno=%d status=%d peer_match=%d TLS=%s\n",
    $errno, $status, (int) $peer, curl_version()['ssl_version']);
if ($result !== '{"ok":true}' || $errno !== 0 || $status !== 200 || !$peer) exit(1);
PHP
php probe.php
HTTPS_PROXY=http://127.0.0.1:9 ALL_PROXY=http://127.0.0.1:9 NO_PROXY= php -d curl.cainfo=/tmp/root.crt -d openssl.cafile=/tmp/root.crt verify.php
# Each accepted HTTP request must appear exactly once; failed TLS/pin/auth never reaches the handler.
for path in /probe /ok /redirect /headers /body /slow; do
  test "$(grep -Fxc "$path" /tmp/requests)" -eq 1
done
test "$(grep -Fxc /api/v3/simple/price /tmp/requests)" -eq 2
test "$(wc -l < /tmp/requests)" -eq 8
# Rehearse a stale client against a still-live old listener; firewall is local to this
# already verified loopback-only, network-none namespace. No host/network changes.
python3 -u /tmp/server.py 8.8.4.4 </dev/null &
newpid=$!
trap 'kill "$pid" "$newpid" 2>/dev/null || true' EXIT
for i in $(seq 1 100); do
  test ! -f /tmp/ready-new || break
  kill -0 "$newpid" 2>/dev/null || exit 1
  sleep .1
done
test -f /tmp/ready-new
kill -0 "$pid"
nft add table inet vf_fixture
nft 'add chain inet vf_fixture output { type filter hook output priority 0; policy accept; }'
cat > rotation.php <<'PHP'
<?php
declare(strict_types=1);
use App\Services\FinancialPlanning\MarketData\{CurlProviderHttpClient,ProviderHttpEndpoint,ProviderHttpResponse,MarketDataFailure,ProviderCredentialSource};
spl_autoload_register(static function(string $class): void {
    $prefix = 'App\\Services\\FinancialPlanning\\MarketData\\';
    if (str_starts_with($class,$prefix)) require '/source/'.substr($class,strlen($prefix)).'.php';
});
function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
function block(string $generation): void {
    // Fixed fixture-only commands; no request input or external access.
    $command = match ($generation) {
        'old' => 'nft add rule inet vf_fixture output ip daddr 8.8.8.8 tcp dport 443 reject with tcp reset',
        'new' => 'nft add rule inet vf_fixture output ip daddr 8.8.4.4 tcp dport 443 reject with tcp reset',
    };
    exec($command, $output, $status);
    if ($status !== 0) throw new RuntimeException('fixture firewall rule failed');
}
$endpoint = new ProviderHttpEndpoint('market.example.test','/rotation');
$read = static fn (CurlProviderHttpClient $client) => $client->get($endpoint,$endpoint->url([]),1000,128);
function waitForMarker(string $marker): void {
    $deadline = hrtime(true) + 10_000_000_000;
    while (!is_file('/tmp/'.$marker)) {
        if (hrtime(true) >= $deadline) throw new RuntimeException('fixture worker handshake timeout: '.$marker);
        usleep(20_000);
    }
}
function marker(string $name): void {
    if (!touch('/tmp/'.$name)) throw new RuntimeException('fixture worker handshake failed: '.$name);
}
$old = new CurlProviderHttpClient(['market.example.test'=>'8.8.8.8']);
if (getenv('FIXTURE_STALE_WORKER') === '1') {
    // Retain the same client across both control-plane changes, in a distinct PHP process.
    $result = $read($old);
    check($result instanceof ProviderHttpResponse && $result->status===200 && $result->body==='{"generation":"old"}','independent worker old generation reachable');
    marker('worker-ready');
    waitForMarker('old-blocked');
    check($read($old) instanceof MarketDataFailure,'independent stale worker denied after revocation');
    marker('worker-revoked');
    waitForMarker('new-verified');
    check($read($old) instanceof MarketDataFailure,'independent stale worker denied after replacement');
    marker('worker-finished');
    exit;
}
waitForMarker('worker-ready');
$result = $read($old);
check($result instanceof ProviderHttpResponse && $result->status===200 && $result->body==='{"generation":"old"}','old generation reachable before revocation');
block('old');
marker('old-blocked');
check($read($old) instanceof MarketDataFailure,'stale client blocked by namespace egress');
waitForMarker('worker-revoked');
$credentials = new class implements ProviderCredentialSource {
    public int $calls = 0;
    public function coinGeckoDemo(): ?string { $this->calls++; return 'synthetic-only'; }
};
$disabled = new CurlProviderHttpClient([], $credentials);
$authEndpoint = new ProviderHttpEndpoint('api.coingecko.com','/api/v3/simple/price');
$result = $disabled->get($authEndpoint,$authEndpoint->url([]),1000,128,'coingecko_demo');
check($result instanceof MarketDataFailure && $result->reason==='temporarily_unavailable' && $credentials->calls===0,'removed pin denied before credential lookup');
$new = new CurlProviderHttpClient(['market.example.test'=>'8.8.4.4']);
$result = $read($new);
check($result instanceof ProviderHttpResponse && $result->status===200 && $result->body==='{"generation":"new"}','replacement generation exact pin');
check($read($old) instanceof MarketDataFailure,'old client remains blocked after rotation');
marker('new-verified');
waitForMarker('worker-finished');
block('new');
check($read($new) instanceof MarketDataFailure,'replacement unavailable no automatic fallback');
PHP
FIXTURE_STALE_WORKER=1 php -d curl.cainfo=/tmp/root.crt -d openssl.cafile=/tmp/root.crt rotation.php </dev/null &
workerpid=$!
trap 'kill "$pid" "$newpid" "$workerpid" 2>/dev/null || true' EXIT
FIXTURE_STALE_WORKER=0 php -d curl.cainfo=/tmp/root.crt -d openssl.cafile=/tmp/root.crt rotation.php
wait "$workerpid"
# Restore the server-only cleanup trap once the stale worker has exited.
trap 'kill "$pid" "$newpid" 2>/dev/null || true' EXIT
kill -0 "$pid"
kill -0 "$newpid"
test "$(grep -Fxc /rotation /tmp/requests)" -eq 2
test "$(grep -Fxc /rotation /tmp/requests-new)" -eq 1
test "$(wc -l < /tmp/requests)" -eq 10
test "$(wc -l < /tmp/requests-new)" -eq 1
echo "PASS: exact old/new handler counts; both listeners still live"
INNER
