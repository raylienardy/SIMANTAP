<?php
/**
 * SIMANTAP Stage 3 — FastCGI runtime healthcheck probe.
 *
 * Menjalankan PHP CLI sebagai FastCGI *client* yang berbicara ke PHP-FPM di
 * 127.0.0.1:9000, mengeksekusi probe_target.php secara NYATA, lalu memvalidasi:
 *   1. Respons STDOUT mengandung marker eksekusi PHP ("OK PHP", "PHP 8.2").
 *   2. Record FCGI_END_REQUEST diterima.
 *   3. protocolStatus END_REQUEST == FCGI_REQUEST_COMPLETE (0).
 *
 * Probe berada di dalam image (/usr/local/etc/fpm-health/), BUKAN di ./app.
 * Exit 0 = sehat, exit 1 = tidak sehat.
 *
 * STATUS: diuji pada Fase 1 (lihat laporan pengujian). Bukan klaim teoretis.
 */
declare(strict_types=1);

const FCGI_VERSION_1 = 1;
const FCGI_BEGIN_REQUEST = 1;
const FCGI_END_REQUEST = 3;
const FCGI_PARAMS = 4;
const FCGI_STDIN = 5;
const FCGI_STDOUT = 6;
const FCGI_STDERR = 7;
const FCGI_RESPONDER = 1;
const FCGI_REQUEST_COMPLETE = 0;

const REQUEST_ID = 1;
const PROBE_HOST = '127.0.0.1';
const PROBE_PORT = 9000;
const SCRIPT_FILENAME = '/usr/local/etc/fpm-health/probe_target.php';
const CONNECT_TIMEOUT_S = 2;
const READ_TIMEOUT_S = 5;
/** Marker yang hanya bisa dihasilkan oleh eksekusi PHP nyata. */
const MARKERS = ['OK PHP', 'PHP 8.2'];

function fail(string $msg): never
{
    fwrite(STDERR, "FastCGI probe FAILED: {$msg}\n");
    exit(1);
}

/** Susun satu record FastCGI (header 8 byte + content + padding kelipatan 8). */
function fcgiRecord(int $type, string $content = ''): string
{
    $len = strlen($content);
    $pad = (8 - ($len % 8)) % 8;
    return pack('CCnnCC', FCGI_VERSION_1, $type, REQUEST_ID, $len, $pad, 0)
        . $content
        . str_repeat("\0", $pad);
}

/**
 * Pasangan name-value FastCGI.
 *
 * SPESIFIKASI FastCGI (FCGI_NameValuePair11) untuk nilai < 128:
 *   nameLength (1 byte), valueLength (1 byte), nameData, valueData
 *   -- KEDUA length DIDAHULUKAN, baru name, lalu value (BUKAN interleaved).
 * Kesalahan urutan ini membuat FPM membaca valueLength dari byte name
 * (mis. 'F'=0x46=70) -> melebihi panjang record -> koneksi ditutup diam-diam.
 */
function fcgiParam(string $name, string $value): string
{
    if (strlen($name) > 127 || strlen($value) > 127) {
        fail("parameter FastCGI terlalu panjang: {$name}");
    }
    return chr(strlen($name)) . chr(strlen($value)) . $name . $value;
}

/** Baca tepat $n byte dari stream (menangani partial read). */
function readExact($stream, int $n): string
{
    $buf = '';
    while (strlen($buf) < $n) {
        $chunk = fread($stream, $n - strlen($buf));
        if ($chunk === false || $chunk === '') {
            $meta = stream_get_meta_data($stream);
            if (!empty($meta['timed_out'])) {
                fail('timeout saat membaca record FastCGI');
            }
            if (feof($stream)) {
                fail('koneksi ditutup sebelum FCGI_END_REQUEST diterima');
            }
            fail('membaca record FastCGI gagal');
        }
        $buf .= $chunk;
    }
    return $buf;
}

// ---------------------------------------------------------------------------
// 1. Koneksi ke PHP-FPM
// ---------------------------------------------------------------------------
$stream = @fsockopen(PROBE_HOST, PROBE_PORT, $errno, $errstr, CONNECT_TIMEOUT_S);
if ($stream === false) {
    fail(sprintf('tidak dapat terhubung ke %s:%d (%s [%d])', PROBE_HOST, PROBE_PORT, $errstr, $errno));
}
stream_set_timeout($stream, READ_TIMEOUT_S);

// ---------------------------------------------------------------------------
// 2. Kirim request FastCGI: BEGIN_REQUEST + PARAMS + terminator STDIN kosong
// ---------------------------------------------------------------------------
$beginRequestBody = pack('n', FCGI_RESPONDER)   // role: RESPONDER
    . "\x00"                                    // flags: keepalive OFF
    . str_repeat("\0", 5);                      // reserved

$params = fcgiParam('SCRIPT_FILENAME', SCRIPT_FILENAME)
    . fcgiParam('SCRIPT_NAME', '/probe_target.php')
    . fcgiParam('REQUEST_URI', '/probe_target.php')
    . fcgiParam('REQUEST_METHOD', 'GET')
    . fcgiParam('QUERY_STRING', '')
    . fcgiParam('SERVER_SOFTWARE', 'simantap-healthcheck')
    . fcgiParam('SERVER_PROTOCOL', 'HTTP/1.1')
    . fcgiParam('REMOTE_ADDR', '127.0.0.1')
    . fcgiParam('SERVER_NAME', 'localhost');

$payload = fcgiRecord(FCGI_BEGIN_REQUEST, $beginRequestBody)
    . fcgiRecord(FCGI_PARAMS, $params)
    . fcgiRecord(FCGI_PARAMS)   // terminator PARAMS
    . fcgiRecord(FCGI_STDIN);   // terminator STDIN (body kosong)

if (fwrite($stream, $payload) !== strlen($payload)) {
    fail('gagal mengirim request FastCGI');
}
fflush($stream);

// ---------------------------------------------------------------------------
// 3. Baca respons hingga FCGI_END_REQUEST
// ---------------------------------------------------------------------------
$stdout = '';
$stderr = '';
$endAppStatus = null;
$endProtocolStatus = null;

while (true) {
    $header = readExact($stream, 8);
    $h = unpack('Cversion/Ctype/nrequestId/ncontentLength/CpaddingLength/Creserved', $header);
    $bodyLength = $h['contentLength'] + $h['paddingLength'];
    $body = $bodyLength > 0 ? readExact($stream, $bodyLength) : '';
    $content = substr($body, 0, $h['contentLength']);

    if ($h['type'] === FCGI_STDOUT) {
        $stdout .= $content;
    } elseif ($h['type'] === FCGI_STDERR) {
        $stderr .= $content;
    } elseif ($h['type'] === FCGI_END_REQUEST) {
        $er = unpack('NappStatus/CprotocolStatus/Creserved', $content);
        $endAppStatus = $er['appStatus'];
        $endProtocolStatus = $er['protocolStatus'];
        break;
    }
    // tipe lain (mis. FCGI_GET_VALUES_RESULT) diabaikan
}
fclose($stream);

// ---------------------------------------------------------------------------
// 4. Validasi
// ---------------------------------------------------------------------------
if ($endProtocolStatus === null) {
    fail('record FCGI_END_REQUEST tidak diterima');
}
if ($endProtocolStatus !== FCGI_REQUEST_COMPLETE) {
    fail(sprintf(
        'protocolStatus END_REQUEST = %d (diharapkan 0 / FCGI_REQUEST_COMPLETE)',
        $endProtocolStatus
    ));
}
if ($stderr !== '') {
    fail('PHP-FPM mengirim STDERR: ' . trim($stderr));
}
foreach (MARKERS as $marker) {
    if (stripos($stdout, $marker) === false) {
        fail(sprintf(
            'STDOUT tidak mengandung marker "%s" (bukti eksekusi PHP nyata). STDOUT: %s',
            $marker,
            trim($stdout) === '' ? '(kosong)' : trim($stdout)
        ));
    }
}

echo sprintf(
    "FastCGI probe OK: protocolStatus=%d appStatus=%d | %s\n",
    $endProtocolStatus,
    $endAppStatus,
    trim($stdout)
);
exit(0);
