<?php
declare(strict_types=1);
/*
 * Club Iraqi — web installer.
 * Upload the files, open /install/ in the browser, fill the form. Done.
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Baghdad');
session_start();

$ROOT = dirname(__DIR__);
$lock = $ROOT . '/storage/installed.lock';
$cfgFile = $ROOT . '/config/config.php';

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$installed = is_file($lock) && is_file($cfgFile);
if ($installed && empty($_SESSION['inst_result'])) {
    // The installer is closed once the platform is installed (and should be deleted).
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not Found');
}

// ---- requirements ----
$req = [
    ['PHP 8.1 أو أحدث', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION],
    ['PDO MySQL', extension_loaded('pdo_mysql'), ''],
    ['mbstring', extension_loaded('mbstring'), ''],
    ['fileinfo', extension_loaded('fileinfo'), ''],
    ['GD (معالجة الصور)', extension_loaded('gd'), ''],
    ['مجلد config قابل للكتابة', is_writable($ROOT . '/config'), 'config/'],
    ['مجلد uploads قابل للكتابة', is_writable($ROOT . '/uploads'), 'uploads/'],
    ['مجلد storage قابل للكتابة', is_writable($ROOT . '/storage'), 'storage/'],
];
$reqOk = !in_array(false, array_column($req, 1), true);
$limits = ['upload_max_filesize' => ini_get('upload_max_filesize'), 'post_max_size' => ini_get('post_max_size'), 'max_execution_time' => ini_get('max_execution_time')];

// ---- detect URL ----
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $https ? 'https' : 'http';
$dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/');
$guessUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;

if (empty($_SESSION['inst_csrf'])) $_SESSION['inst_csrf'] = bin2hex(random_bytes(16));

$errors = [];
$done = false;
$v = fn($k, $d = '') => trim((string)($_POST[$k] ?? $d));

if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['inst_csrf'], (string)($_POST['_t'] ?? ''))) $errors[] = 'انتهت صلاحية النموذج، حدّث الصفحة.';
    $db = ['host' => $v('db_host', 'localhost'), 'port' => (int)$v('db_port', '3306'), 'name' => $v('db_name'), 'user' => $v('db_user'), 'pass' => (string)($_POST['db_pass'] ?? '')];
    $site = $v('site_name', 'Club Iraqi');
    $url = rtrim($v('site_url', $guessUrl), '/');
    $email = $v('contact_email');
    $aName = $v('admin_name');
    $aUser = strtolower($v('admin_username'));
    $aEmail = strtolower($v('admin_email'));
    $aPass = (string)($_POST['admin_password'] ?? '');

    if (!$reqOk) $errors[] = 'المتطلبات غير مكتملة.';
    if ($db['name'] === '' || $db['user'] === '') $errors[] = 'أدخل اسم قاعدة البيانات واسم المستخدم.';
    if (!filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'رابط الموقع غير صالح.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'بريد الدعم غير صالح.';
    if ($aName === '') $errors[] = 'أدخل اسم المدير.';
    if (!preg_match('~^[a-z0-9_.]{3,30}$~', $aUser)) $errors[] = 'اسم مستخدم المدير: 3-30 حرفاً إنجليزياً أو أرقام أو _ .';
    if (!filter_var($aEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'بريد المدير غير صالح.';
    if (strlen($aPass) < 10) $errors[] = 'كلمة مرور المدير يجب أن تكون 10 أحرف على الأقل.';

    if (!$errors) {
        try {
            $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']), $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("SET time_zone = '+03:00'");
            $existing = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
            if ($existing) throw new RuntimeException('قاعدة البيانات تحتوي جداول Club Iraqi مسبقاً. استخدم قاعدة بيانات فارغة.');

            $sql = file_get_contents(__DIR__ . '/schema.sql');
            $sql = preg_replace('~^--.*$~m', '', $sql);
            foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) $pdo->exec($stmt);

            $defaults = (require __DIR__ . '/defaults.php')($site, $email);
            $pdo->beginTransaction();
            $hash = password_hash($aPass, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
            $pdo->prepare('INSERT INTO users (name, username, email, password_hash, role, verified, terms_accepted_at) VALUES (?,?,?,?,?,1,NOW())')->execute([$aName, $aUser, $aEmail, $hash, 'admin']);
            $adminId = (int)$pdo->lastInsertId();
            $st = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
            foreach ($defaults['settings'] as $k => $val) $st->execute([$k, $val]);
            $st = $pdo->prepare('INSERT INTO pages (slug, title, body) VALUES (?,?,?)');
            foreach ($defaults['pages'] as $slug => [$t, $b]) $st->execute([$slug, $t, $b]);
            $st = $pdo->prepare('INSERT INTO categories (name, slug, sort) VALUES (?,?,?)');
            foreach ($defaults['categories'] as $i => $c) $st->execute([$c, 'cat-' . ($i + 1), $i]);
            $st = $pdo->prepare('INSERT IGNORE INTO banned_words (word) VALUES (?)');
            foreach ($defaults['banned'] as $w) $st->execute([$w]);

            $demoNote = '';
            if (!empty($_POST['demo_account'])) {
                $demoPass = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(12))), 0, 12);
                $pdo->prepare('INSERT INTO users (name, username, email, password_hash, role, terms_accepted_at) VALUES (?,?,?,?,?,NOW())')
                    ->execute(['حساب المراجعة', 'appreview', 'review@' . (parse_url($url, PHP_URL_HOST) ?: 'example.com'), password_hash($demoPass, PASSWORD_BCRYPT), 'user']);
                $demoNote = 'review@' . (parse_url($url, PHP_URL_HOST) ?: 'example.com') . ' / ' . $demoPass;
            }
            if (!empty($_POST['sample_content'])) {
                $p = $pdo->prepare('INSERT INTO articles (title, slug, excerpt, body, category_id, status, featured, author_id, published_at) VALUES (?,?,?,?,?,?,?,?,NOW())');
                $p->execute(['مرحباً بكم في ' . $site, 'welcome', 'أول مقال على المنصة. يمكنك تعديله أو حذفه من لوحة التحكم.', "هذا مقال تجريبي أنشأه المثبّت تلقائياً.\n\n## ابدأ من لوحة التحكم\nارفع الفيديوهات، وأنشئ البرامج، واكتب المقالات من لوحة التحكم.\n\n- الفيديوهات القصيرة تظهر في قسم «قصيرة».\n- الحلقات تُربط ببرنامج.", 1, 'published', 1, $adminId]);
                $pdo->prepare('INSERT INTO programs (title, slug, description, host_name, category_id, status) VALUES (?,?,?,?,?,?)')
                    ->execute(['برنامج تجريبي', 'sample-program', 'برنامج تجريبي — أضف إليه حلقات من لوحة التحكم.', 'فريق التحرير', 2, 'published']);
            }
            $pdo->commit();

            $cfg = "<?php\n// Generated by the Club Iraqi installer on " . date('Y-m-d H:i') . "\nreturn " . var_export([
                'app_url' => $url,
                'app_key' => bin2hex(random_bytes(32)),
                'debug' => false,
                'db' => $db,
            ], true) . ";\n";
            if (file_put_contents($cfgFile, $cfg, LOCK_EX) === false) throw new RuntimeException('تعذّرت كتابة config/config.php');
            @chmod($cfgFile, 0640);
            file_put_contents($lock, date('c'));
            $done = true;
            $_SESSION['inst_result'] = ['url' => $url, 'admin' => $aEmail, 'demo' => $demoNote];
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $msg = $e->getMessage();
            if ($e instanceof PDOException) $msg = 'تعذّر الاتصال أو التنفيذ على قاعدة البيانات: ' . $msg;
            $errors[] = $msg;
        }
    }
}
$res = $_SESSION['inst_result'] ?? null;
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>تثبيت Club Iraqi</title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;background:#fff;color:#000;font:16px/1.6 -apple-system,"IBM Plex Sans Arabic",system-ui,sans-serif}
.w{max-width:760px;margin:0 auto;padding:40px 20px 80px}
.top{display:flex;align-items:center;gap:12px;margin-bottom:28px}.top img{height:34px;filter:invert(1)}
h1{font-size:38px;line-height:1.1;margin:0 0 6px;letter-spacing:-.02em}.sub{color:#8E8E93;margin:0 0 28px}
h2{font-size:19px;margin:30px 0 12px;padding-top:18px;border-top:1px solid #000}
.req{display:grid;gap:0;border:1px solid #e5e5ea;border-radius:14px;overflow:hidden}
.req div{display:flex;justify-content:space-between;padding:10px 14px;border-bottom:1px solid #f2f2f7;font-size:15px}.req div:last-child{border:0}
.ok{font-weight:700}.bad{font-weight:700;text-decoration:underline}
.g{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:600px){.g{grid-template-columns:1fr}}
label{display:grid;gap:5px;font-size:13px;font-weight:600;color:#3a3a3c}
input[type=text],input[type=password],input[type=email],input[type=url],input[type=number]{width:100%;border:1px solid #d1d1d6;background:#F2F2F7;border-radius:12px;padding:12px 14px;font:inherit;font-size:16px}
input:focus{outline:2px solid #000;outline-offset:1px}
.ck{display:flex;gap:10px;align-items:flex-start;font-size:15px;font-weight:500;color:#000;margin-top:10px}.ck input{width:20px;height:20px;accent-color:#000;margin-top:3px}
button{margin-top:26px;width:100%;background:#000;color:#fff;border:0;border-radius:14px;padding:16px;font:inherit;font-weight:700;font-size:17px;cursor:pointer}
button[disabled]{opacity:.3}
.err{border:1.5px solid #000;border-radius:14px;padding:12px 16px;margin-bottom:18px}.err p{margin:4px 0}
.note{font-size:13px;color:#8E8E93;margin-top:6px}
.done{border:2px solid #000;border-radius:18px;padding:22px}
code{background:#F2F2F7;padding:2px 6px;border-radius:6px;direction:ltr;display:inline-block}
a.b{display:inline-block;background:#000;color:#fff;text-decoration:none;border-radius:12px;padding:12px 18px;font-weight:700;margin:8px 0 0 8px}
</style>
</head>
<body><div class="w">
<div class="top"><img src="../assets/img/logo.png" alt=""><b>Club Iraqi</b></div>
<?php if ($done || ($installed && $res)): ?>
  <h1>تم التثبيت ✓</h1>
  <p class="sub">المنصة جاهزة.</p>
  <div class="done">
    <p><b>لوحة التحكم:</b> <code><?= h($res['url']) ?>/admin</code></p>
    <p><b>دخول المدير:</b> <code><?= h($res['admin']) ?></code> بكلمة المرور التي اخترتها.</p>
    <?php if (!empty($res['demo'])): ?><p><b>حساب مراجعة Apple / Google:</b> <code><?= h($res['demo']) ?></code><br><span class="note">احفظه الآن — لن يظهر مرة أخرى. ضعه في App Review Information.</span></p><?php endif; ?>
    <p><b>رابط الـ API للتطبيق:</b> <code><?= h($res['url']) ?>/api</code></p>
    <p class="note">للأمان: احذف مجلد <code>install</code> من الاستضافة الآن.</p>
    <a class="b" href="<?= h($res['url']) ?>/admin">فتح لوحة التحكم</a><a class="b" href="<?= h($res['url']) ?>/">فتح الموقع</a>
  </div>
<?php elseif ($installed): ?>
  <h1>المنصة مثبّتة مسبقاً</h1>
  <p class="sub">لإعادة التثبيت احذف <code>config/config.php</code> و <code>storage/installed.lock</code> واستخدم قاعدة بيانات فارغة. ويُنصح بحذف مجلد <code>install</code>.</p>
<?php else: ?>
  <h1>تثبيت Club Iraqi</h1>
  <p class="sub">اربط قاعدة البيانات وأنشئ حساب المدير. يستغرق أقل من دقيقة.</p>
  <?php if ($errors): ?><div class="err"><?php foreach ($errors as $er): ?><p><?= h($er) ?></p><?php endforeach; ?></div><?php endif; ?>

  <h2>1 · فحص الاستضافة</h2>
  <div class="req">
    <?php foreach ($req as [$n, $ok, $x]): ?><div><span><?= h($n) ?> <?= $x ? '<span class="note">' . h($x) . '</span>' : '' ?></span><span class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗ غير متوفر' ?></span></div><?php endforeach; ?>
    <div><span>حد رفع الملفات</span><span class="note" dir="ltr">upload <?= h($limits['upload_max_filesize']) ?> · post <?= h($limits['post_max_size']) ?></span></div>
  </div>
  <p class="note">لرفع فيديوهات كبيرة ارفع قيمتي upload_max_filesize و post_max_size من إعدادات PHP في الاستضافة (مثلاً 512M).</p>

  <form method="post" autocomplete="off">
    <input type="hidden" name="_t" value="<?= h($_SESSION['inst_csrf']) ?>">
    <h2>2 · قاعدة البيانات</h2>
    <p class="note" style="margin-top:-6px">أنشئ قاعدة بيانات MySQL فارغة من لوحة الاستضافة ثم أدخل بياناتها.</p>
    <div class="g">
      <label>الخادم<input type="text" name="db_host" value="<?= h($v('db_host', 'localhost')) ?>" dir="ltr"></label>
      <label>المنفذ<input type="number" name="db_port" value="<?= h($v('db_port', '3306')) ?>" dir="ltr"></label>
      <label>اسم قاعدة البيانات<input type="text" name="db_name" value="<?= h($v('db_name')) ?>" dir="ltr" required></label>
      <label>اسم المستخدم<input type="text" name="db_user" value="<?= h($v('db_user')) ?>" dir="ltr" required></label>
      <label>كلمة المرور<input type="password" name="db_pass" dir="ltr"></label>
    </div>
    <h2>3 · الموقع</h2>
    <div class="g">
      <label>اسم المنصة<input type="text" name="site_name" value="<?= h($v('site_name', 'Club Iraqi')) ?>" required></label>
      <label>رابط الموقع<input type="url" name="site_url" value="<?= h($v('site_url', $guessUrl)) ?>" dir="ltr" required></label>
      <label>بريد الدعم (يظهر للمستخدمين)<input type="email" name="contact_email" value="<?= h($v('contact_email')) ?>" dir="ltr" required></label>
    </div>
    <h2>4 · حساب المدير</h2>
    <div class="g">
      <label>الاسم<input type="text" name="admin_name" value="<?= h($v('admin_name')) ?>" required></label>
      <label>اسم المستخدم (إنجليزي)<input type="text" name="admin_username" value="<?= h($v('admin_username', 'admin')) ?>" dir="ltr" required></label>
      <label>البريد الإلكتروني<input type="email" name="admin_email" value="<?= h($v('admin_email')) ?>" dir="ltr" required></label>
      <label>كلمة المرور (10 أحرف على الأقل)<input type="password" name="admin_password" dir="ltr" minlength="10" required></label>
    </div>
    <label class="ck"><input type="checkbox" name="demo_account" value="1" checked> إنشاء حساب مراجعة لمتجري Apple و Google</label>
    <label class="ck"><input type="checkbox" name="sample_content" value="1" checked> إضافة محتوى تجريبي (مقال وبرنامج)</label>
    <button type="submit" <?= $reqOk ? '' : 'disabled' ?>>تثبيت</button>
  </form>
<?php endif; ?>
</div></body></html>
