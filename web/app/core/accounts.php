<?php
declare(strict_types=1);
/* Account logic shared by the API and the website forms. */

/** @return array{0:?array,1:array} [user, field errors] */
function create_account(array $d): array
{
    $name = mb_substr(trim((string)($d['name'] ?? '')), 0, 80);
    $username = strtolower(trim((string)($d['username'] ?? '')));
    $email = strtolower(trim((string)($d['email'] ?? '')));
    $pass = (string)($d['password'] ?? '');
    $terms = $d['accept_terms'] ?? null;
    $err = [];
    if (mb_strlen($name) < 2) $err['name'] = 'أدخل اسمك.';
    if (!valid_username($username)) $err['username'] = 'اسم المستخدم: 3-30 حرفاً إنجليزياً أو أرقام أو _ .';
    elseif (DB::val('SELECT id FROM users WHERE username = ?', [$username])) $err['username'] = 'اسم المستخدم مستخدم مسبقاً.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = 'البريد الإلكتروني غير صالح.';
    elseif (DB::val('SELECT id FROM users WHERE email = ?', [$email])) $err['email'] = 'البريد الإلكتروني مسجّل مسبقاً.';
    if (strlen($pass) < 8) $err['password'] = 'كلمة المرور 8 أحرف على الأقل.';
    if (!in_array($terms, [true, 1, '1', 'true', 'on'], true)) $err['accept_terms'] = 'يجب الموافقة على شروط الاستخدام وإرشادات المجتمع.';
    if (!isset($err['name']) && (contains_banned($name) || contains_banned($username))) $err['name'] = 'الاسم يحتوي كلمات غير مسموحة.';
    if ($err) return [null, $err];
    $id = DB::insert('users', ['name' => $name, 'username' => $username, 'email' => $email, 'password_hash' => hash_password($pass), 'terms_accepted_at' => now()]);
    return [DB::one('SELECT * FROM users WHERE id = ?', [$id]), []];
}

/** @return array{0:?array,1:?string,2:int} [user, error, http code] */
function authenticate(string $login, string $pass): array
{
    $login = strtolower(trim($login));
    if (!rate_limit('login:' . client_ip(), 60, 900) || !rate_limit('login:' . $login, 8, 900)) return [null, 'محاولات كثيرة. حاول بعد 15 دقيقة.', 429];
    $u = DB::one('SELECT * FROM users WHERE email = ? OR username = ?', [$login, $login]);
    if (!$u || !password_verify($pass, $u['password_hash'])) return [null, 'بيانات الدخول غير صحيحة.', 401];
    if ($u['status'] !== 'active') return [null, 'هذا الحساب موقوف لمخالفته إرشادات المجتمع.', 403];
    if (password_needs_rehash($u['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
        DB::q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password($pass), $u['id']]);
    }
    return [$u, null, 200];
}

function send_password_reset(string $email): void
{
    $u = DB::one("SELECT id, name, email FROM users WHERE email = ? AND status = 'active'", [strtolower(trim($email))]);
    if (!$u) return;
    $tok = bin2hex(random_bytes(24));
    DB::insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $tok), 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
    $link = base_url('reset?token=' . $tok);
    $site = site_name();
    $from = 'no-reply@' . (parse_url(CONFIG['app_url'], PHP_URL_HOST) ?: 'localhost');
    @mail($u['email'], '=?UTF-8?B?' . base64_encode("استعادة كلمة المرور — $site") . '?=',
        "مرحباً {$u['name']}\n\nلتعيين كلمة مرور جديدة افتح الرابط (صالح لساعة واحدة):\n$link\n\nإذا لم تطلب ذلك تجاهل هذه الرسالة.",
        "From: =?UTF-8?B?" . base64_encode($site) . "?= <$from>\r\nContent-Type: text/plain; charset=UTF-8");
}
