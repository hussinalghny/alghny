<?php
/* Club Iraqi — outgoing mail. Uses SMTP when configured in Settings (recommended on shared hosting),
   otherwise PHP mail(). No external libraries. */

function mail_config(): array
{
    return [
        'host' => trim((string)setting('smtp_host', '')),
        'port' => (int)setting('smtp_port', '465'),
        'secure' => setting('smtp_secure', 'ssl'), // ssl | tls | none
        'user' => trim((string)setting('smtp_user', '')),
        'pass' => (string)setting('smtp_pass', ''),
        'from' => trim((string)setting('mail_from', '')),
        'from_name' => trim((string)setting('mail_from_name', '')) ?: site_name(),
    ];
}

function mail_from_address(array $c): string
{
    // SMTP providers (Hostinger, Gmail…) only accept the signed-in mailbox as sender.
    if ($c['host'] !== '' && filter_var($c['user'], FILTER_VALIDATE_EMAIL)) return $c['user'];
    if ($c['from'] !== '') return $c['from'];
    if (filter_var($c['user'], FILTER_VALIDATE_EMAIL)) return $c['user'];
    return 'no-reply@' . (parse_url(CONFIG['app_url'], PHP_URL_HOST) ?: 'localhost');
}

/** Sends a message. Returns '' on success or an error description. */
function send_mail(string $to, string $subject, string $text, ?string $html = null): string
{
    $c = mail_config();
    $from = mail_from_address($c);
    $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
    $boundary = 'b' . bin2hex(random_bytes(8));
    $headers = [
        'From: ' . $enc($c['from_name']) . " <$from>",
        'Reply-To: ' . (($c['from'] !== '' && strcasecmp($c['from'], $from) !== 0) ? $c['from'] : (setting('contact_email', '') ?: $from)),
        'MIME-Version: 1.0',
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
    ];
    if ($html !== null) {
        $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
            . "--$boundary--\r\n";
    } else {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body = chunk_split(base64_encode($text));
    }

    if ($c['host'] === '') {
        return @mail($to, $enc($subject), $body, implode("\r\n", $headers), '-f' . $from) ? '' : 'تعذّر الإرسال عبر mail() على الخادم. اضبط SMTP في الإعدادات.';
    }
    try {
        smtp_send($c, $from, $to, 'Subject: ' . $enc($subject) . "\r\nTo: <$to>\r\n" . implode("\r\n", $headers) . "\r\n\r\n" . $body);
        return '';
    } catch (Throwable $e) {
        return $e->getMessage();
    }
}

function smtp_send(array $c, string $from, string $to, string $data): void
{
    $host = ($c['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . ($c['port'] ?: 465);
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $s = @stream_socket_client($host, $errno, $err, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) throw new RuntimeException("تعذّر الاتصال بخادم البريد {$c['host']}:{$c['port']} ($err)");
    stream_set_timeout($s, 20);
    $read = function () use ($s): string {
        $out = '';
        while (($line = fgets($s, 1024)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $out;
    };
    $cmd = function (?string $line, array $ok) use ($s, $read): string {
        if ($line !== null) fwrite($s, $line . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) {
            $shown = $line && str_starts_with($line, 'AUTH') ? 'AUTH' : ($line ?? 'CONNECT');
            throw new RuntimeException('رفض خادم البريد ' . explode(' ', $shown)[0] . ': ' . trim($r));
        }
        return $r;
    };
    $ehlo = parse_url(CONFIG['app_url'], PHP_URL_HOST) ?: 'localhost';
    $cmd(null, [220]);
    $cmd("EHLO $ehlo", [250]);
    if ($c['secure'] === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('فشل تفعيل TLS مع خادم البريد');
        $cmd("EHLO $ehlo", [250]);
    }
    if ($c['user'] !== '') {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($c['user']), [334]);
        try {
            $cmd(base64_encode($c['pass']), [235]);
        } catch (RuntimeException $e) {
            throw new RuntimeException('اسم المستخدم أو كلمة مرور البريد غير صحيحة.');
        }
    }
    $cmd("MAIL FROM:<$from>", [250]);
    $cmd("RCPT TO:<$to>", [250, 251]);
    $cmd('DATA', [354]);
    $data = preg_replace('/^\./m', '..', $data);
    $cmd($data . "\r\n.", [250]);
    fwrite($s, "QUIT\r\n");
    fclose($s);
}

/** Simple branded HTML email (black & white). */
function mail_html(string $title, string $intro, ?string $btnText = null, ?string $btnUrl = null, string $foot = ''): string
{
    $site = e(site_name());
    $btn = $btnUrl ? '<p style="margin:28px 0"><a href="' . e($btnUrl) . '" style="background:#000;color:#fff;text-decoration:none;padding:14px 26px;border-radius:12px;font-weight:700;display:inline-block">' . e($btnText) . '</a></p><p style="color:#8e8e93;font-size:13px;word-break:break-all">أو انسخ الرابط: ' . e($btnUrl) . '</p>' : '';
    return '<!DOCTYPE html><html lang="ar" dir="rtl"><body style="margin:0;background:#f2f2f7;font-family:-apple-system,Segoe UI,Tahoma,sans-serif">'
        . '<div style="max-width:520px;margin:0 auto;padding:32px 18px"><div style="background:#fff;border-radius:20px;padding:30px 26px;text-align:right">'
        . '<div style="font-weight:800;font-size:20px;margin-bottom:18px">' . $site . '</div>'
        . '<h1 style="font-size:22px;margin:0 0 12px">' . e($title) . '</h1>'
        . '<p style="font-size:15px;line-height:1.8;color:#1c1c1e;margin:0">' . nl2br(e($intro)) . '</p>' . $btn
        . ($foot ? '<p style="color:#8e8e93;font-size:13px;line-height:1.7;margin-top:22px">' . nl2br(e($foot)) . '</p>' : '')
        . '</div><p style="text-align:center;color:#8e8e93;font-size:12px;margin-top:16px">' . $site . '</p></div></body></html>';
}
