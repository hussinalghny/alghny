<?php
declare(strict_types=1);

/*
 * Video storage: Cloudflare R2 (S3-compatible) without extra libraries, plus an MP4 "fast start" fixer.
 *
 * A video stored on R2 is saved in videos.file as "r2:<key>" (e.g. r2:videos/202612/abc.mp4).
 * media_url() turns it into the public URL (r2_public_url) or a signed, time-limited link.
 * When R2 is off or an upload fails, videos stay on the local disk exactly as before.
 */

const R2_PREFIX = 'r2:';

/** [account, accessKey, secret, bucket, endpointBase] or null when R2 is off or incomplete. */
function r2_conf(bool $requireEnabled = true): ?array
{
    if ($requireEnabled && setting('r2_enabled', '0') !== '1') return null;
    $acc = trim(setting('r2_account_id', ''));
    $ak = trim(setting('r2_access_key', ''));
    $sk = trim(setting('r2_secret', ''));
    $bucket = trim(setting('r2_bucket', ''));
    if ($acc === '' || $ak === '' || $sk === '' || $bucket === '') return null;
    $base = rtrim(trim(setting('r2_endpoint', '')), '/') ?: "https://$acc.r2.cloudflarestorage.com";
    return [$acc, $ak, $sk, $bucket, $base];
}

function is_r2(?string $path): bool
{
    return $path !== null && str_starts_with($path, R2_PREFIX);
}

function r2_key(string $path): string
{
    return substr($path, strlen(R2_PREFIX));
}

/** AWS SigV4 query-string signature (region "auto", service "s3"). */
function r2_presign(string $key, string $method = 'GET', int $ttl = 43200, array $query = [], ?array $conf = null): string
{
    $conf ??= r2_conf(false);
    if (!$conf) throw new RuntimeException('R2 غير مضبوط.');
    [, $ak, $sk, $bucket, $base] = $conf;
    $t = gmdate('Ymd\THis\Z');
    $d = substr($t, 0, 8);
    $scope = "$d/auto/s3/aws4_request";
    $host = parse_url($base, PHP_URL_HOST) . (parse_url($base, PHP_URL_PORT) ? ':' . parse_url($base, PHP_URL_PORT) : '');
    $scheme = parse_url($base, PHP_URL_SCHEME) ?: 'https';
    $uri = '/' . rawurlencode($bucket) . ($key === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $key))));
    $q = $query + [
        'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
        'X-Amz-Credential' => "$ak/$scope",
        'X-Amz-Date' => $t,
        'X-Amz-Expires' => (string)$ttl,
        'X-Amz-SignedHeaders' => 'host',
    ];
    ksort($q);
    $qs = http_build_query($q, '', '&', PHP_QUERY_RFC3986);
    $canonical = "$method\n$uri\n$qs\nhost:$host\n\nhost\nUNSIGNED-PAYLOAD";
    $sts = "AWS4-HMAC-SHA256\n$t\n$scope\n" . hash('sha256', $canonical);
    $k = hash_hmac('sha256', $d, 'AWS4' . $sk, true);
    $k = hash_hmac('sha256', 'auto', $k, true);
    $k = hash_hmac('sha256', 's3', $k, true);
    $k = hash_hmac('sha256', 'aws4_request', $k, true);
    return "$scheme://$host$uri?$qs&X-Amz-Signature=" . hash_hmac('sha256', $sts, $k);
}

/** Runs a signed request. Returns [status, body, headers]. */
function r2_request(string $method, string $key, ?string $file = null, string $mime = 'application/octet-stream', ?array $conf = null, ?string $body = null): array
{
    $ch = curl_init(r2_presign($key, $method, 3600, [], $conf));
    $headers = [];
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_TIMEOUT => 3600, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$headers) {
            $p = explode(':', $h, 2);
            if (count($p) === 2) $headers[strtolower(trim($p[0]))] = trim($p[1]);
            return strlen($h);
        }];
    $fh = null;
    if ($file !== null) {
        $fh = fopen($file, 'rb');
        $opts += [CURLOPT_UPLOAD => true, CURLOPT_INFILE => $fh, CURLOPT_INFILESIZE => filesize($file),
            CURLOPT_HTTPHEADER => ['Content-Type: ' . $mime, 'Cache-Control: public, max-age=31536000, immutable', 'Expect:']];
    } elseif ($body !== null) {
        $opts += [CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => ['Content-Type: ' . $mime, 'Expect:']];
    } elseif ($method === 'HEAD') {
        $opts[CURLOPT_NOBODY] = true;
    }
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($fh) fclose($fh);
    if ($res === false) throw new RuntimeException('تعذّر الاتصال بـ R2: ' . $err);
    return [$code, (string)$res, $headers];
}

function r2_error(int $code, string $body): string
{
    if (preg_match('~<Code>([^<]+)</Code>~', $body, $m)) {
        return match ($m[1]) {
            'SignatureDoesNotMatch' => 'الـ Secret غير صحيح.',
            'InvalidAccessKeyId' => 'الـ Access Key غير صحيح.',
            'NoSuchBucket' => 'اسم الـ Bucket غير موجود.',
            'AccessDenied' => 'المفتاح ما عنده صلاحية على هذا الـ Bucket (لازم Object Read & Write).',
            'InvalidArgument' => 'بيانات المفتاح غير صحيحة (غالباً انلصق Token value بدل Access Key ID أو Secret Access Key)' . (preg_match('~<Message>([^<]+)</Message>~', $body, $mm) ? ': ' . $mm[1] : '.'),
            default => $m[1] . (preg_match('~<Message>([^<]+)</Message>~', $body, $mm) ? ': ' . $mm[1] : ''),
        };
    }
    return "HTTP $code";
}

function r2_put_file(string $key, string $abs, string $mime, ?array $conf = null): void
{
    [$code, $body] = r2_request('PUT', $key, $abs, $mime, $conf);
    if ($code < 200 || $code >= 300) throw new RuntimeException('فشل الرفع إلى R2: ' . r2_error($code, $body));
}

/** Size in bytes, or null when the object is missing. */
function r2_size(string $key, ?array $conf = null): ?int
{
    [$code, , $h] = r2_request('HEAD', $key, null, '', $conf);
    return $code === 200 ? (int)($h['content-length'] ?? 0) : null;
}

function r2_delete(string $key): void
{
    try {
        r2_request('DELETE', $key);
    } catch (Throwable) {
        // best effort: a leftover object only costs storage
    }
}

/** Full check used by the settings page: write, read back, delete. Returns '' on success or an error text. */
function r2_selftest(array $conf): string
{
    $key = 'healthcheck/' . bin2hex(random_bytes(6)) . '.txt';
    try {
        [$c, $b] = r2_request('PUT', $key, null, 'text/plain', $conf, 'ok');
        if ($c < 200 || $c >= 300) return r2_error($c, $b);
        $pub = rtrim(setting('r2_public_url', ''), '/');
        $url = $pub !== '' ? "$pub/$key" : r2_presign($key, 'GET', 300, [], $conf);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
        $got = curl_exec($ch);
        $gc = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        r2_request('DELETE', $key, null, '', $conf);
        if ($got !== 'ok') return $pub !== '' ? "الرفع يشتغل، لكن الرابط العام ما يفتح الملف (HTTP $gc). تأكد من ربط الدومين بالـ Bucket." : "الرفع يشتغل لكن القراءة فشلت (HTTP $gc).";
        return '';
    } catch (Throwable $e) {
        return $e->getMessage();
    }
}

/** Public or signed URL for an r2: path. */
function r2_url(string $path): string
{
    $key = r2_key($path);
    $pub = rtrim(setting('r2_public_url', ''), '/');
    if ($pub !== '') return $pub . '/' . implode('/', array_map('rawurlencode', explode('/', $key)));
    try {
        return r2_presign($key, 'GET', 43200);
    } catch (Throwable) {
        return '';
    }
}

/**
 * Moves an uploaded local video to R2 when R2 is on. Returns the new stored path,
 * or the local path unchanged if R2 is off or the upload fails ($err gets the reason).
 */
function offload_video(string $rel, ?string &$err = null): string
{
    $conf = r2_conf();
    if (!$conf || is_r2($rel) || !str_starts_with($rel, 'uploads/videos/')) return $rel;
    $abs = ROOT . '/' . $rel;
    if (!is_file($abs)) return $rel;
    $key = substr($rel, strlen('uploads/'));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($abs) ?: 'video/mp4';
    try {
        r2_put_file($key, $abs, $mime, $conf);
        if (r2_size($key, $conf) !== filesize($abs)) throw new RuntimeException('حجم الملف على R2 لا يطابق الأصل.');
    } catch (Throwable $e) {
        $err = $e->getMessage();
        return $rel;
    }
    @unlink($abs);
    return R2_PREFIX . $key;
}

/* ---------------- MP4 fast start ---------------- */

/** Reads the top-level boxes of an MP4/MOV: list of [type, offset, size, headerLen]. */
function mp4_boxes($fh, int $total): array
{
    $out = [];
    $off = 0;
    while ($off + 8 <= $total && count($out) < 1000) {
        fseek($fh, $off);
        $h = fread($fh, 16);
        if (strlen($h) < 8) break;
        $size = unpack('N', substr($h, 0, 4))[1];
        $type = substr($h, 4, 4);
        $hl = 8;
        if ($size === 1) {
            if (strlen($h) < 16) break;
            $size = unpack('J', substr($h, 8, 8))[1];
            $hl = 16;
        } elseif ($size === 0) {
            $size = $total - $off;
        }
        if ($size < $hl || $off + $size > $total) return [];
        $out[] = [$type, $off, $size, $hl];
        $off += $size;
    }
    return $off === $total ? $out : [];
}

/** True when the file needs fixing: moov comes after mdat. */
function mp4_needs_faststart(string $abs): bool
{
    $fh = @fopen($abs, 'rb');
    if (!$fh) return false;
    $types = array_column(mp4_boxes($fh, (int)filesize($abs)), 0);
    fclose($fh);
    $m = array_search('moov', $types, true);
    $d = array_search('mdat', $types, true);
    return $m !== false && $d !== false && $m > $d;
}

/** Adds $delta to every stco/co64 chunk offset inside a moov payload. False if impossible. */
function mp4_shift_offsets(string &$buf, int $start, int $end, int $delta): bool
{
    static $containers = ['moov', 'trak', 'mdia', 'minf', 'stbl', 'edts', 'dinf', 'mvex'];
    $p = $start;
    while ($p + 8 <= $end) {
        $size = unpack('N', substr($buf, $p, 4))[1];
        $type = substr($buf, $p + 4, 4);
        $hl = 8;
        if ($size === 1) { $size = unpack('J', substr($buf, $p + 8, 8))[1]; $hl = 16; }
        elseif ($size === 0) { $size = $end - $p; }
        if ($size < $hl || $p + $size > $end) return false;
        if ($type === 'cmov') return false; // compressed header: leave the file alone
        if (in_array($type, $containers, true)) {
            if (!mp4_shift_offsets($buf, $p + $hl, $p + $size, $delta)) return false;
        } elseif ($type === 'stco' || $type === 'co64') {
            $n = unpack('N', substr($buf, $p + $hl + 4, 4))[1];
            $w = $type === 'stco' ? 4 : 8;
            if ($hl + 8 + $n * $w > $size) return false;
            for ($i = 0, $q = $p + $hl + 8; $i < $n; $i++, $q += $w) {
                $v = unpack($w === 4 ? 'N' : 'J', substr($buf, $q, $w))[1] + $delta;
                if ($w === 4 && $v > 0xFFFFFFFF) return false;
                $buf = substr_replace($buf, pack($w === 4 ? 'N' : 'J', $v), $q, $w);
            }
        }
        $p += $size;
    }
    return true;
}

/**
 * Rewrites an MP4/MOV in place so the moov header comes first (what iPhone/Safari need to start
 * playing before the whole file downloads). Returns true if the file was changed.
 */
function mp4_faststart(string $abs): bool
{
    $total = (int)@filesize($abs);
    $fh = @fopen($abs, 'rb');
    if (!$fh || $total < 16) return false;
    $boxes = mp4_boxes($fh, $total);
    $types = array_column($boxes, 0);
    $mi = array_search('moov', $types, true);
    $di = array_search('mdat', $types, true);
    if ($mi === false || $di === false || $mi < $di) { fclose($fh); return false; }
    [, $moff, $msize] = $boxes[$mi];
    if ($msize > 128 * 1024 * 1024) { fclose($fh); return false; }
    fseek($fh, $moff);
    $moov = fread($fh, $msize);
    $hl = $boxes[$mi][3];
    if (strlen($moov) !== $msize || !mp4_shift_offsets($moov, $hl, $msize, $msize)) { fclose($fh); return false; }
    $tmp = $abs . '.faststart';
    $out = fopen($tmp, 'wb');
    if (!$out) { fclose($fh); return false; }
    $ok = true;
    foreach ($boxes as $i => [$type, $off, $size]) {
        if ($i === $mi) continue;
        if ($i === $di) $ok = $ok && fwrite($out, $moov) === $msize;
        fseek($fh, $off);
        $ok = $ok && stream_copy_to_stream($fh, $out, $size) === $size;
    }
    fclose($fh);
    fclose($out);
    clearstatcache(true, $tmp);
    if (!$ok || filesize($tmp) !== $total || mp4_needs_faststart($tmp)) { @unlink($tmp); return false; }
    return rename($tmp, $abs);
}
