<?php
declare(strict_types=1);
/* Club Iraqi — security hardening: headers, session lifetime, password policy, sign-out-everywhere. */

const STAFF_IDLE_SECONDS = 4 * 3600;      // staff signed out after 4h without activity
const USER_IDLE_SECONDS = 30 * 86400;     // members: 30 days
const SESSION_ROTATE_SECONDS = 15 * 60;   // new session id every 15 minutes

function is_https(): bool
{
    return str_starts_with(strtolower((string)(CONFIG['app_url'] ?? '')), 'https://')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
}

function send_security_headers(bool $api): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    if (is_https()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    if ($api) {
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        return;
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; media-src 'self' blob: https:; "
        . "frame-src https://www.youtube-nocookie.com; connect-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'self'" . (is_https() ? '; upgrade-insecure-requests' : ''));
}

function start_secure_session(): void
{
    $https = is_https();
    // "__Host-" cookies can only be set over HTTPS, for "/", without a Domain: they can't be planted by subdomains.
    session_name($https ? '__Host-ci_sess' : 'ci_sess');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.sid_length', '48');
    ini_set('session.sid_bits_per_character', '6');
    ini_set('session.gc_maxlifetime', (string)USER_IDLE_SECONDS);
    session_start();

    $now = time();
    if (!empty($_SESSION['uid'])) {
        $idle = !empty($_SESSION['staff']) ? STAFF_IDLE_SECONDS : USER_IDLE_SECONDS;
        $ua = substr(hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
        if ($now - (int)($_SESSION['seen'] ?? $now) > $idle || ($_SESSION['ua'] ?? $ua) !== $ua) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
    }
    if ($now - (int)($_SESSION['rotated'] ?? 0) > SESSION_ROTATE_SECONDS) {
        if (isset($_SESSION['rotated'])) session_regenerate_id(true);
        $_SESSION['rotated'] = $now;
    }
    $_SESSION['seen'] = $now;
}

/** Called after a successful sign-in. */
function bind_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['ver'] = (int)($user['auth_ver'] ?? 0);
    $_SESSION['staff'] = in_array($user['role'], ['admin', 'editor', 'moderator'], true);
    $_SESSION['ua'] = substr(hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
    $_SESSION['rotated'] = $_SESSION['seen'] = time();
}

/** Signs the user out of every browser and every app install (after a password change or reset). */
function revoke_all_sessions(int $uid, ?int $keepTokenId = null): void
{
    DB::q('UPDATE users SET auth_ver = auth_ver + 1 WHERE id = ?', [$uid]);
    if ($keepTokenId) DB::q('DELETE FROM api_tokens WHERE user_id = ? AND id <> ?', [$uid, $keepTokenId]);
    else DB::q('DELETE FROM api_tokens WHERE user_id = ?', [$uid]);
    if ((int)($_SESSION['uid'] ?? 0) === $uid) $_SESSION['ver'] = (int)DB::val('SELECT auth_ver FROM users WHERE id = ?', [$uid]);
}

const COMMON_PASSWORDS = ['12345678', '123456789', '1234567890', '87654321', '11111111', '00000000', '12341234', '11223344',
    'password', 'password1', 'password123', 'passw0rd', 'qwerty123', 'qwertyuiop', 'iloveyou', 'abc12345', 'abcd1234',
    'aa123456', 'a1234567', '1q2w3e4r', '1qaz2wsx', 'zaq12wsx', 'admin123', 'administrator', 'welcome1', 'letmein1',
    'iraq1234', 'baghdad1', 'clubiraqi', '123123123', '147258369', '159753456', '987654321', '123qweasd', 'qweasdzxc'];

/** Returns an error message, or null when the password is acceptable. */
function password_problem(string $pass, string $username = '', string $email = ''): ?string
{
    if (strlen($pass) < 8) return 'كلمة المرور 8 أحرف على الأقل.';
    if (strlen($pass) > 128) return 'كلمة المرور طويلة جداً.';
    $l = strtolower($pass);
    if (in_array($l, COMMON_PASSWORDS, true) || preg_match('~^(.)\1+$~', $pass)) return 'كلمة المرور شائعة وسهلة التخمين. اختر كلمة أقوى.';
    $local = strtolower(explode('@', $email)[0] ?? '');
    if (($username !== '' && $l === strtolower($username)) || ($local !== '' && $l === $local)) return 'لا تستخدم اسم المستخدم أو البريد ككلمة مرور.';
    return null;
}

/** Runs password_verify even for unknown accounts so timing doesn't reveal which accounts exist. */
function verify_password_constant(?array $user, string $pass): bool
{
    static $dummy = null;
    if ($user === null) {
        $dummy ??= password_hash('dummy-' . bin2hex(random_bytes(4)), PASSWORD_BCRYPT);
        password_verify($pass, $dummy);
        return false;
    }
    return password_verify($pass, $user['password_hash']);
}

function safe_https_url(string $v): string
{
    $v = trim($v);
    return ($v !== '' && filter_var($v, FILTER_VALIDATE_URL) && preg_match('~^https://~i', $v)) ? $v : '';
}
