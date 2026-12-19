<?php
declare(strict_types=1);

/* ============================================================
 * Club Iraqi — core helpers (DB, auth, security, uploads, views)
 * ============================================================ */

final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = CONFIG['db'];
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo->exec("SET time_zone = '+03:00'");
        }
        return self::$pdo;
    }

    public static function q(string $sql, array $p = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($p);
        return $st;
    }

    public static function one(string $sql, array $p = []): ?array
    {
        $r = self::q($sql, $p)->fetch();
        return $r === false ? null : $r;
    }

    public static function all(string $sql, array $p = []): array
    {
        return self::q($sql, $p)->fetchAll();
    }

    public static function val(string $sql, array $p = [])
    {
        $v = self::q($sql, $p)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::q($sql, array_values($data));
        return (int)self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $wp = []): void
    {
        $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($data)));
        self::q("UPDATE `$table` SET $set WHERE $where", array_merge(array_values($data), $wp));
    }
}

/** SQL fragment: content visible to the public (published, or scheduled and due). */
const PUB = "(status='published' OR (status='scheduled' AND published_at <= NOW()))";

/* ---------------- general helpers ---------------- */

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function base_url(string $path = ''): string
{
    return rtrim(CONFIG['app_url'], '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $f = ROOT . '/assets/' . $path;
    $v = is_file($f) ? filemtime($f) : 1;
    return base_url('assets/' . $path) . '?v=' . $v;
}

function media_url(?string $path): ?string
{
    if ($path === null || $path === '') return null;
    if (preg_match('~^https?://~i', $path)) return $path;
    if (str_starts_with($path, 'r2:')) return function_exists('r2_url') ? r2_url($path) : null;
    return base_url($path);
}

function redirect(string $to): never
{
    header('Location: ' . (preg_match('~^https?://~', $to) ? $to : base_url($to)));
    exit;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $code = 400, array $extra = []): never
{
    json_out(['ok' => false, 'error' => $message] + $extra, $code);
}

function input(): array
{
    static $data = null;
    if ($data !== null) return $data;
    $data = $_POST;
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $j = json_decode($raw ?: '[]', true);
        if (is_array($j)) $data = array_merge($data, $j);
    }
    return $data;
}

function in(string $k, $default = null)
{
    $d = input();
    if (!array_key_exists($k, $d)) return $default;
    return is_string($d[$k]) ? trim($d[$k]) : $d[$k];
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function setting(string $k, $default = null)
{
    $cache = &$GLOBALS['__settings_cache'];
    if ($cache === null) {
        $cache = [];
        try {
            foreach (DB::all('SELECT k, v FROM settings') as $r) $cache[$r['k']] = $r['v'];
        } catch (Throwable $e) {
        }
    }
    return $cache[$k] ?? $default;
}

function set_setting(string $k, ?string $v): void
{
    DB::q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
    if (isset($GLOBALS['__settings_cache'])) $GLOBALS['__settings_cache'][$k] = $v;
}

function site_name(): string
{
    return (string)setting('site_name', 'Club Iraqi');
}

/** URL-friendly slug that keeps Arabic letters. */
function slugify(string $text, string $table, ?int $exceptId = null): string
{
    $s = mb_strtolower(trim($text));
    $s = preg_replace('~[^\p{L}\p{N}]+~u', '-', $s);
    $s = trim((string)$s, '-');
    $s = mb_substr($s, 0, 80);
    if ($s === '') $s = 'item';
    $base = $s;
    $i = 2;
    while (true) {
        $row = DB::one("SELECT id FROM `$table` WHERE slug = ?", [$s]);
        if (!$row || ($exceptId && (int)$row['id'] === $exceptId)) return $s;
        $s = $base . '-' . $i++;
    }
}

function audit_as(?int $uid, string $action): void
{
    try {
        DB::insert('audit_logs', ['user_id' => $uid, 'action' => mb_substr($action, 0, 160), 'ip' => client_ip()]);
    } catch (Throwable $e) {
    }
}

function audit(string $action): void
{
    try {
        DB::insert('audit_logs', ['user_id' => current_user()['id'] ?? null, 'action' => mb_substr($action, 0, 160), 'ip' => client_ip()]);
    } catch (Throwable $e) {
    }
}

function time_ago(?string $dt, string $lang = 'ar'): string
{
    if (!$dt) return '';
    $d = time() - strtotime($dt);
    if ($d < 60) return 'الآن';
    if ($d < 3600) return 'منذ ' . intdiv($d, 60) . ' د';
    if ($d < 86400) return 'منذ ' . intdiv($d, 3600) . ' س';
    if ($d < 86400 * 30) return 'منذ ' . intdiv($d, 86400) . ' يوم';
    return date('Y/m/d', strtotime($dt));
}

function fmt_num(int $n): string
{
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.') . 'M';
    if ($n >= 1000) return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'K';
    return (string)$n;
}

function fmt_duration(int $s): string
{
    if ($s <= 0) return '';
    $h = intdiv($s, 3600);
    $m = intdiv($s % 3600, 60);
    $sec = $s % 60;
    return $h ? sprintf('%d:%02d:%02d', $h, $m, $sec) : sprintf('%d:%02d', $m, $sec);
}

/** Minimal, safe markdown: paragraphs, ## headings, **bold**, [links](https://..), - lists. */
function md_lite(string $text): string
{
    $out = [];
    $para = [];
    $list = [];
    $flush = function () use (&$out, &$para, &$list) {
        if ($para) $out[] = '<p>' . implode('<br>', array_map('md_inline', $para)) . '</p>';
        if ($list) $out[] = '<ul>' . implode('', array_map(fn($l) => '<li>' . md_inline($l) . '</li>', $list)) . '</ul>';
        $para = [];
        $list = [];
    };
    foreach (preg_split('~\R~u', str_replace("\r", '', trim($text))) as $line) {
        $t = trim($line);
        if ($t === '') {
            $flush();
        } elseif (preg_match('~^#{1,3}\s+(.+)$~u', $t, $m)) {
            $flush();
            $out[] = '<h2>' . md_inline($m[1]) . '</h2>';
        } elseif (preg_match('~^[-•*]\s+(.+)$~u', $t, $m)) {
            if ($para) { $l = $list; $list = []; $flush(); $list = $l; }
            $list[] = $m[1];
        } else {
            if ($list) { $p = $para; $para = []; $flush(); $para = $p; }
            $para[] = $t;
        }
    }
    $flush();
    return implode("\n", $out);
}

function md_inline(string $s): string
{
    $s = e($s);
    $s = preg_replace('~\*\*(.+?)\*\*~u', '<strong>$1</strong>', $s);
    $s = preg_replace_callback('~\[([^\]]+)\]\((https?://[^\s)]+)\)~u', fn($m) => '<a href="' . $m[2] . '" rel="noopener nofollow" target="_blank">' . $m[1] . '</a>', $s);
    return $s;
}

/* ---------------- security ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $t): bool
{
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function require_csrf(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_valid($t)) {
        http_response_code(419);
        exit('انتهت صلاحية الصفحة. حدّث الصفحة وحاول مجدداً.');
    }
}

/** Fixed-window rate limit. Returns true when allowed. */
function rate_limit(string $key, int $max, int $window): bool
{
    $k = substr(hash('sha256', $key), 0, 60);
    $t = time();
    $row = DB::one('SELECT hits, reset_at FROM rate_limits WHERE k = ?', [$k]);
    if (!$row || (int)$row['reset_at'] < $t) {
        DB::q('REPLACE INTO rate_limits (k, hits, reset_at) VALUES (?, 1, ?)', [$k, $t + $window]);
        if (mt_rand(1, 50) === 1) DB::q('DELETE FROM rate_limits WHERE reset_at < ?', [$t]);
        return true;
    }
    if ((int)$row['hits'] >= $max) return false;
    DB::q('UPDATE rate_limits SET hits = hits + 1 WHERE k = ?', [$k]);
    return true;
}

function hash_password(string $p): string
{
    return password_hash($p, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
}

/** Normalise Arabic/Latin text for word filtering. */
function normalize_text(string $s): string
{
    $s = mb_strtolower($s);
    $s = preg_replace('~[\x{064B}-\x{065F}\x{0670}\x{0640}]~u', '', $s); // tashkeel + tatweel
    $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '@' => 'a', '$' => 's']);
    $s = preg_replace('~(.)\1{2,}~u', '$1$1', $s); // collapse long repeats
    return ' ' . preg_replace('~[^\p{L}\p{N}]+~u', ' ', $s) . ' ';
}

function contains_banned(string $text): bool
{
    static $words = null;
    if ($words === null) {
        $words = array_values(array_filter(array_map(fn($w) => trim(normalize_text((string)$w)), array_column(DB::all('SELECT word FROM banned_words'), 'word'))));
    }
    if (!$words) return false;
    $n = normalize_text($text);
    $compact = str_replace(' ', '', $n);
    foreach ($words as $w) {
        if ($w === '') continue;
        if (mb_strpos($n, ' ' . $w . ' ') !== false) return true;
        if (mb_strlen($w) >= 4 && mb_strpos($compact, str_replace(' ', '', $w)) !== false) return true;
    }
    return false;
}

function valid_username(string $u): bool
{
    return (bool)preg_match('~^[a-zA-Z0-9_.]{3,30}$~', $u);
}

/* ---------------- auth ---------------- */

function bearer_token(): ?string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('apache_request_headers')) {
        $hs = array_change_key_case(apache_request_headers(), CASE_LOWER);
        $h = $hs['authorization'] ?? '';
    }
    if (preg_match('~^Bearer\s+([A-Za-z0-9]{40,100})$~', trim($h), $m)) return $m[1];
    $x = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
    return preg_match('~^[A-Za-z0-9]{40,100}$~', $x) ? $x : null;
}

/** @return array|null current user (session or bearer token) */
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    $tok = bearer_token();
    if ($tok) {
        $row = DB::one('SELECT u.*, t.id AS token_id FROM api_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.expires_at > NOW()', [hash('sha256', $tok)]);
        if ($row && $row['status'] === 'active') {
            $u = $row;
            $u['via'] = 'token';
            if (mt_rand(1, 10) === 1) DB::q('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?', [$row['token_id']]);
        }
        return $u;
    }
    if (!empty($_SESSION['uid'])) {
        $row = DB::one('SELECT * FROM users WHERE id = ?', [(int)$_SESSION['uid']]);
        if ($row && $row['status'] === 'active' && (int)($row['auth_ver'] ?? 0) === (int)($_SESSION['ver'] ?? 0)) {
            $u = $row;
            $u['via'] = 'session';
        } else {
            $_SESSION = [];
            session_regenerate_id(true);
        }
    }
    return $u;
}

function login_session(array $user): void
{
    bind_session($user);
    DB::q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
}

function issue_token(int $uid, string $device = ''): string
{
    $tok = bin2hex(random_bytes(32));
    DB::insert('api_tokens', [
        'user_id' => $uid,
        'token_hash' => hash('sha256', $tok),
        'device' => mb_substr($device, 0, 120),
        'expires_at' => date('Y-m-d H:i:s', time() + 86400 * 90),
    ]);
    DB::q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$uid]);
    return $tok;
}

function has_role(?array $u, array $roles): bool
{
    return $u !== null && in_array($u['role'], $roles, true);
}

function staff_roles(): array
{
    return ['admin', 'editor', 'moderator'];
}

/* ---------------- uploads ---------------- */

const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov', 'video/x-m4v' => 'm4v'];

function upload_error_text(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'حجم الملف أكبر من الحد المسموح على الاستضافة (upload_max_filesize).',
        UPLOAD_ERR_PARTIAL => 'لم يكتمل رفع الملف.',
        UPLOAD_ERR_NO_FILE => 'لم يتم اختيار ملف.',
        default => 'تعذّر رفع الملف.',
    };
}

/**
 * Validate and store an uploaded image. Re-encodes with GD (strips metadata, rejects disguised files).
 * Returns the relative path (uploads/images/xxx.jpg).
 */
function store_image(array $f, string $dir = 'images', int $maxSide = 1600): string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(upload_error_text((int)($f['error'] ?? 4)));
    if ($f['size'] > 8 * 1024 * 1024) throw new RuntimeException('الصورة أكبر من 8MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(IMAGE_TYPES[$mime])) throw new RuntimeException('صيغة الصورة غير مدعومة (JPG, PNG, WEBP).');
    $info = @getimagesize($f['tmp_name']);
    if (!$info) throw new RuntimeException('ملف الصورة غير صالح.');
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($f['tmp_name']),
        'image/png' => @imagecreatefrompng($f['tmp_name']),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($f['tmp_name']) : false,
    };
    if (!$src) throw new RuntimeException('تعذّرت قراءة الصورة.');
    [$w, $h] = [imagesx($src), imagesy($src)];
    $scale = min(1, $maxSide / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $name = date('Ym') . '/' . bin2hex(random_bytes(12)) . '.jpg';
    $abs = ROOT . '/uploads/' . $dir . '/' . $name;
    if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0755, true);
    imagejpeg($dst, $abs, 84);
    imagedestroy($src);
    imagedestroy($dst);
    return 'uploads/' . $dir . '/' . $name;
}

function store_video(array $f): string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(upload_error_text((int)($f['error'] ?? 4)));
    $maxMb = (int)setting('max_video_mb', '500');
    if ($f['size'] > $maxMb * 1024 * 1024) throw new RuntimeException("الفيديو أكبر من {$maxMb}MB.");
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(VIDEO_TYPES[$mime])) throw new RuntimeException('صيغة الفيديو غير مدعومة. استخدم MP4 (H.264) لأفضل توافق مع iPhone.');
    $name = date('Ym') . '/' . bin2hex(random_bytes(12)) . '.' . VIDEO_TYPES[$mime];
    $abs = ROOT . '/uploads/videos/' . $name;
    if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0755, true);
    if (!move_uploaded_file($f['tmp_name'], $abs)) throw new RuntimeException('تعذّر حفظ الفيديو.');
    if (function_exists('mp4_faststart') && $mime !== 'video/webm') mp4_faststart($abs);
    $rel = 'uploads/videos/' . $name;
    return function_exists('offload_video') ? offload_video($rel, $GLOBALS['offload_error']) : $rel;
}

function delete_media(?string $rel): void
{
    if ($rel && str_starts_with($rel, 'r2:') && function_exists('r2_delete')) { r2_delete(substr($rel, 3)); return; }
    if (!$rel || preg_match('~^https?://~', $rel) || !str_starts_with($rel, 'uploads/')) return;
    $abs = realpath(ROOT . '/' . $rel);
    if ($abs && str_starts_with($abs, realpath(ROOT . '/uploads')) && is_file($abs)) @unlink($abs);
}

/* ---------------- counters ---------------- */

function recount(string $type, int $id): void
{
    $table = $type === 'video' ? 'videos' : 'articles';
    DB::q("UPDATE `$table` SET
        likes_count = (SELECT COUNT(*) FROM likes WHERE target_type = ? AND target_id = ?),
        comments_count = (SELECT COUNT(*) FROM comments WHERE target_type = ? AND target_id = ? AND status = 'visible')
        WHERE id = ?", [$type, $id, $type, $id, $id]);
}

/* ---------------- router ---------------- */

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $re = '~^' . preg_replace('~\{(\w+)\}~', '(?P<$1>[^/]+)', rtrim($pattern, '/')) . '/?$~u';
        $this->routes[] = [$method, $re, $handler];
    }

    public function get(string $p, callable $h): void { $this->add('GET', $p, $h); }
    public function post(string $p, callable $h): void { $this->add('POST', $p, $h); }
    public function delete(string $p, callable $h): void { $this->add('DELETE', $p, $h); }

    public function dispatch(string $method, string $path): bool
    {
        $path = '/' . trim(rawurldecode($path), '/');
        foreach ($this->routes as [$m, $re, $h]) {
            if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) continue;
            if (preg_match($re, $path, $mm)) {
                $args = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
                $h(...array_values($args));
                return true;
            }
        }
        return false;
    }
}

/* ---------------- views ---------------- */

function view(string $tpl, array $vars = [], ?string $layout = 'site/layout'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require ROOT . '/app/views/' . $tpl . '.php';
    $content = ob_get_clean();
    if ($layout) {
        require ROOT . '/app/views/' . $layout . '.php';
    } else {
        echo $content;
    }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['m' => $msg, 't' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function page_num(): int
{
    return min(500, max(1, (int)($_GET['page'] ?? 1)));
}

function governorates(): array
{
    return ['بغداد', 'البصرة', 'نينوى', 'أربيل', 'النجف', 'كربلاء', 'بابل', 'الأنبار', 'ديالى', 'ذي قار', 'السليمانية', 'دهوك', 'صلاح الدين', 'كركوك', 'واسط', 'ميسان', 'المثنى', 'القادسية', 'حلبجة'];
}

function report_reasons(): array
{
    return [
        'abuse' => 'محتوى مسيء أو خطاب كراهية',
        'harassment' => 'تحرّش أو تنمّر',
        'spam' => 'رسائل مزعجة (سبام)',
        'misinformation' => 'معلومات مضلّلة',
        'sexual' => 'محتوى جنسي أو غير لائق',
        'violence' => 'عنف أو تهديد',
        'copyright' => 'انتهاك حقوق نشر',
        'other' => 'سبب آخر',
    ];
}
