<?php
declare(strict_types=1);
/* Admin dashboard. Every route checks the role on the server. */

/** @var Router $router */

const CONTENT_ROLES = ['admin', 'editor'];
const MOD_ROLES = ['admin', 'moderator'];
const ADMIN_ONLY = ['admin'];

function staff(array $roles = ['admin', 'editor', 'moderator']): array
{
    maybe_migrate();
    $u = current_user();
    if (!$u || $u['via'] !== 'session') redirect('login?next=admin');
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        admin_view('admin/denied', ['title' => 'غير مصرّح']);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') require_csrf();
    return $u;
}

function admin_view(string $tpl, array $vars = []): void
{
    view($tpl, $vars, 'admin/layout');
}

function post_str(string $k, int $max = 1000): string
{
    return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
}

function post_dt(string $k): ?string
{
    $v = trim((string)($_POST[$k] ?? ''));
    if ($v === '') return null;
    $t = strtotime($v);
    return $t ? date('Y-m-d H:i:s', $t) : null;
}

function parse_duration(string $s): int
{
    $s = trim($s);
    if ($s === '') return 0;
    if (ctype_digit($s)) return (int)$s;
    $p = array_map('intval', explode(':', $s));
    return count($p) === 3 ? $p[0] * 3600 + $p[1] * 60 + $p[2] : (count($p) === 2 ? $p[0] * 60 + $p[1] : 0);
}

function status_labels(): array
{
    return ['draft' => 'مسودة', 'scheduled' => 'مجدول', 'published' => 'منشور', 'archived' => 'مؤرشف', 'rejected' => 'مرفوض'];
}

/* ---------- dashboard ---------- */

$router->get('/admin', function () {
    $u = staff();
    $stats = [
        ['المستخدمون', (int)DB::val('SELECT COUNT(*) FROM users'), '+' . (int)DB::val('SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)') . ' هذا الأسبوع'],
        ['الفيديوهات المنشورة', (int)DB::val('SELECT COUNT(*) FROM videos WHERE ' . PUB), (int)DB::val("SELECT COUNT(*) FROM videos WHERE status = 'draft'") . ' مسودة'],
        ['المقالات المنشورة', (int)DB::val('SELECT COUNT(*) FROM articles WHERE ' . PUB), (int)DB::val("SELECT COUNT(*) FROM articles WHERE status = 'draft'") . ' مسودة'],
        ['المشاهدات', (int)DB::val('SELECT COALESCE(SUM(views),0) FROM videos') + (int)DB::val('SELECT COALESCE(SUM(views),0) FROM articles'), 'فيديو + مقالات'],
        ['التعليقات', (int)DB::val("SELECT COUNT(*) FROM comments WHERE status = 'visible'"), (int)DB::val("SELECT COUNT(*) FROM comments WHERE status = 'pending'") . ' بانتظار المراجعة'],
        ['بلاغات مفتوحة', (int)DB::val("SELECT COUNT(*) FROM reports WHERE status = 'open'"), 'تُراجع خلال 24 ساعة'],
    ];
    $daily = DB::all("SELECT DATE(created_at) d, COUNT(*) n FROM users WHERE created_at > DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(created_at)");
    $map = array_column($daily, 'n', 'd');
    $series = [];
    for ($i = 29; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $series[] = [$d, (int)($map[$d] ?? 0)];
    }
    admin_view('admin/dashboard', [
        'title' => 'نظرة عامة',
        'stats' => $stats,
        'series' => $series,
        'top' => DB::all('SELECT title, slug, views, likes_count FROM videos WHERE ' . PUB . ' ORDER BY views DESC LIMIT 5'),
        'reports' => DB::all("SELECT * FROM reports WHERE status = 'open' ORDER BY id DESC LIMIT 5"),
    ]);
});

/* ---------- videos ---------- */

$router->get('/admin/videos', function () {
    staff(CONTENT_ROLES);
    $st = $_GET['status'] ?? '';
    $fm = $_GET['format'] ?? '';
    $w = ['1'];
    $p = [];
    if (isset(status_labels()[$st])) { $w[] = 'v.status = ?'; $p[] = $st; }
    if (in_array($fm, ['short', 'long'], true)) { $w[] = 'v.format = ?'; $p[] = $fm; }
    if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $w[] = 'v.title LIKE ?'; $p[] = '%' . $q . '%'; }
    $page = page_num();
    $rows = DB::all('SELECT v.*, pr.title AS program_title FROM videos v LEFT JOIN programs pr ON pr.id = v.program_id WHERE ' . implode(' AND ', $w) . ' ORDER BY v.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50), $p);
    admin_view('admin/videos', ['title' => 'الفيديوهات', 'rows' => $rows, 'st' => $st, 'fm' => $fm, 'q' => $q, 'page' => $page]);
});

$videoForm = function ($id = null) {
    staff(CONTENT_ROLES);
    $v = $id ? DB::one('SELECT * FROM videos WHERE id = ?', [(int)$id]) : null;
    if ($id && !$v) redirect('admin/videos');
    $imp = (!$id && isset($_GET['import'])) ? imp_result((string)$_GET['import']) : null;
    if ($imp && empty($imp['saved'])) $v = ['format' => $imp['format'], 'source' => 'upload', 'status' => 'published', 'comments_enabled' => 1, 'title' => $imp['title'], 'description' => $imp['description'],
        'duration' => $imp['duration'], 'thumbnail' => $imp['thumb'], 'file' => $imp['file'], 'import_id' => (string)$_GET['import'], 'import_notes' => $imp['notes'] ?? [], 'import_url' => $imp['url'] ?? '', 'import_error' => $imp['error'] ?? ''];
    admin_view('admin/video_form', [
        'title' => $id ? 'تعديل فيديو' : 'فيديو جديد',
        'v' => $v ?? ['format' => $_GET['format'] ?? 'long', 'source' => 'upload', 'status' => 'published', 'comments_enabled' => 1, 'program_id' => $_GET['program'] ?? null],
        'programs' => DB::all('SELECT id, title FROM programs ORDER BY title'),
        'cats' => DB::all('SELECT id, name FROM categories ORDER BY sort, id'),
    ]);
};
$router->get('/admin/videos/new', $videoForm);
$router->get('/admin/videos/{id}', $videoForm);

$router->post('/admin/videos/save', function () {
    $u = staff(CONTENT_ROLES);
    $id = (int)($_POST['id'] ?? 0);
    $old = $id ? DB::one('SELECT * FROM videos WHERE id = ?', [$id]) : null;
    $title = post_str('title', 200);
    if ($title === '') {
        flash('العنوان مطلوب.', 'err');
        redirect($id ? "admin/videos/$id" : 'admin/videos/new');
    }
    $status = isset(status_labels()[$_POST['status'] ?? '']) ? $_POST['status'] : 'draft';
    $pubAt = post_dt('published_at');
    if ($status === 'published' && !$pubAt) $pubAt = $old['published_at'] ?? now();
    if ($status === 'scheduled' && !$pubAt) {
        flash('حدّد موعد النشر للمحتوى المجدول.', 'err');
        redirect($id ? "admin/videos/$id" : 'admin/videos/new');
    }
    $data = [
        'title' => $title,
        'description' => post_str('description', 5000) ?: null,
        'format' => ($_POST['format'] ?? '') === 'short' ? 'short' : 'long',
        'source' => ($_POST['source'] ?? '') === 'url' ? 'url' : 'upload',
        'url' => post_str('url', 500) ?: null,
        'duration' => parse_duration((string)($_POST['duration'] ?? '')),
        'program_id' => (int)($_POST['program_id'] ?? 0) ?: null,
        'episode' => ($_POST['episode'] ?? '') !== '' ? max(0, (int)$_POST['episode']) : null,
        'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
        'status' => $status,
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'comments_enabled' => isset($_POST['comments_enabled']) ? 1 : 0,
        'published_at' => $pubAt,
    ];
    if ($data['source'] === 'url' && ($data['url'] === null || !filter_var($data['url'], FILTER_VALIDATE_URL) || !preg_match('~^https://~i', $data['url']))) {
        flash('أدخل رابط فيديو صالحاً يبدأ بـ https://', 'err');
        redirect($id ? "admin/videos/$id" : 'admin/videos/new');
    }
    $impId = !$old ? (string)($_POST['import_id'] ?? '') : '';
    $imp = $impId !== '' ? imp_result($impId) : null;
    if ($imp && !empty($imp['saved'])) $imp = null;
    try {
        if ($data['source'] === 'upload' && !empty($_FILES['file']['name'])) {
            $data['file'] = store_video($_FILES['file']);
            if ($old) delete_media($old['file']);
            if ($imp && !empty($imp['file'])) delete_media($imp['file']);
        } elseif ($data['source'] === 'upload' && $imp && !empty($imp['file']) && is_file(ROOT . '/' . $imp['file'])) {
            $data['file'] = offload_video($imp['file'], $GLOBALS['offload_error']);
        } elseif ($data['source'] === 'upload' && !$old && empty($_FILES['file']['name'])) {
            throw new RuntimeException('اختر ملف الفيديو.');
        }
        if (!empty($_FILES['thumbnail']['name'])) {
            $data['thumbnail'] = store_image($_FILES['thumbnail'], 'images', 1600);
            if ($old) delete_media($old['thumbnail']);
            if ($imp && !empty($imp['thumb'])) delete_media($imp['thumb']);
        } elseif ($imp && !empty($imp['thumb'])) {
            $data['thumbnail'] = $imp['thumb'];
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
        redirect($id ? "admin/videos/$id" : 'admin/videos/new');
    }
    if ($old) {
        if ($old['title'] !== $title) $data['slug'] = slugify($title, 'videos', $id);
        DB::update('videos', $data, 'id = ?', [$id]);
        audit("تعديل فيديو #$id: $title");
    } else {
        $data['slug'] = slugify($title, 'videos');
        $data['author_id'] = $u['id'];
        $id = DB::insert('videos', $data);
        if ($imp) imp_mark_saved($impId);
        audit("إضافة فيديو #$id: $title" . ($imp ? ' (استيراد: ' . $imp['url'] . ')' : ''));
    }
    $msg = 'تم الحفظ.';
    if (!empty($GLOBALS['offload_error'])) $msg .= ' (الفيديو انحفظ على الاستضافة لأن رفعه إلى R2 فشل: ' . $GLOBALS['offload_error'] . ')';
    if (!empty($_POST['notify']) && $status === 'published') {
        [$ok, $out] = push_send((string)($_POST['notify_title'] ?: ($data['format'] === 'short' ? 'فيديو قصير جديد' : 'فيديو جديد')), $title, ($data['format'] === 'short' ? '/shorts?start=' : '/video/') . $id);
        $msg .= ' ' . $out;
    }
    flash($msg, isset($ok) && !$ok ? 'err' : 'ok');
    redirect('admin/videos');
});

/* ---------- import from a link (YouTube / Instagram) ---------- */

$router->get('/admin/import', function () {
    staff(CONTENT_ROLES);
    admin_view('admin/import', ['title' => 'استيراد فيديو من رابط', 'tools' => imp_tools()]);
});

$router->post('/admin/import/setup', function () {
    staff(CONTENT_ROLES);
    if (!imp_tools()['can_run']) json_out(['ok' => false, 'error' => 'أضف مهمة الكرون أولاً (التعليمات بالصفحة).'], 422);
    if (!imp_tools()['setup_running']) imp_setup_start();
    json_out(['ok' => true]);
});

$router->post('/admin/import/cookies', function () {
    staff(ADMIN_ONLY);
    if (!empty($_POST['remove'])) { @unlink(imp_cookies_file()); audit('حذف كوكيز الاستيراد'); flash('انحذف ملف الكوكيز.'); redirect('admin/import'); }
    $txt = (string)($_POST['cookies'] ?? '');
    if (!empty($_FILES['cookies_file']['tmp_name']) && is_uploaded_file($_FILES['cookies_file']['tmp_name'])) $txt = (string)file_get_contents($_FILES['cookies_file']['tmp_name']);
    if (!imp_save_cookies($txt)) { flash('الملف مو بصيغة cookies.txt (Netscape) أو ما بي كوكيز يوتيوب/إنستغرام.', 'err'); redirect('admin/import'); }
    audit('تحديث كوكيز الاستيراد');
    flash('✓ انحفظ ملف الكوكيز. جرّب الاستيراد هسه.');
    redirect('admin/import');
});

$router->get('/admin/import/tools', function () {
    staff(CONTENT_ROLES);
    json_out(['ok' => true] + imp_tools());
});

$router->post('/admin/import/start', function () {
    $u = staff(CONTENT_ROLES);
    $url = imp_valid_url((string)($_POST['url'] ?? ''));
    if (!$url) json_out(['ok' => false, 'error' => 'الصق رابط يوتيوب أو إنستغرام يبدأ بـ https://'], 422);
    $tl = imp_tools();
    if (!$tl['can_run']) json_out(['ok' => false, 'error' => 'مهمة الكرون ما دتشتغل. تأكد منها بـ hPanel وحدّث الصفحة.'], 422);
    if (!$tl['ytdlp']) json_out(['ok' => false, 'error' => 'الأداة غير مجهّزة. اضغط «تجهيز الأداة» أولاً.'], 422);
    if (!rate_limit('import:' . $u['id'], 30, 3600)) json_out(['ok' => false, 'error' => 'استوردت روابط كثيرة خلال ساعة. انتظر قليلاً.'], 429);
    json_out(['ok' => true, 'id' => imp_start($url, (int)$u['id'])]);
});

$router->get('/admin/import/status', function () {
    staff(CONTENT_ROLES);
    json_out(['ok' => true] + imp_status((string)($_GET['id'] ?? '')));
});

$router->post('/admin/videos/{id}/delete', function ($id) {
    staff(CONTENT_ROLES);
    $v = DB::one('SELECT * FROM videos WHERE id = ?', [(int)$id]);
    if ($v) {
        DB::q("DELETE FROM likes WHERE target_type = 'video' AND target_id = ?", [$v['id']]);
        DB::q("DELETE FROM bookmarks WHERE target_type = 'video' AND target_id = ?", [$v['id']]);
        DB::q("DELETE FROM comments WHERE target_type = 'video' AND target_id = ?", [$v['id']]);
        DB::q('DELETE FROM videos WHERE id = ?', [$v['id']]);
        delete_media($v['file']);
        delete_media($v['thumbnail']);
        audit("حذف فيديو #{$v['id']}: {$v['title']}");
        flash('تم حذف الفيديو.');
    }
    redirect('admin/videos');
});

/* ---------- programs ---------- */

$router->get('/admin/programs', function () {
    staff(CONTENT_ROLES);
    $rows = DB::all('SELECT p.*, (SELECT COUNT(*) FROM videos v WHERE v.program_id = p.id) AS eps FROM programs p ORDER BY p.sort, p.id DESC');
    admin_view('admin/programs', ['title' => 'البرامج', 'rows' => $rows]);
});

$programForm = function ($id = null) {
    staff(CONTENT_ROLES);
    $p = $id ? DB::one('SELECT * FROM programs WHERE id = ?', [(int)$id]) : null;
    if ($id && !$p) redirect('admin/programs');
    admin_view('admin/program_form', ['title' => $p ? 'تعديل برنامج' : 'برنامج جديد', 'p' => $p ?? ['status' => 'published', 'sort' => 0], 'cats' => DB::all('SELECT id, name FROM categories ORDER BY sort, id')]);
};
$router->get('/admin/programs/new', $programForm);
$router->get('/admin/programs/{id}', $programForm);

$router->post('/admin/programs/save', function () {
    staff(CONTENT_ROLES);
    $id = (int)($_POST['id'] ?? 0);
    $old = $id ? DB::one('SELECT * FROM programs WHERE id = ?', [$id]) : null;
    $title = post_str('title', 160);
    if ($title === '') {
        flash('العنوان مطلوب.', 'err');
        redirect('admin/programs');
    }
    $data = ['title' => $title, 'description' => post_str('description', 3000) ?: null, 'host_name' => post_str('host_name', 100) ?: null, 'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
        'status' => in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft', 'sort' => (int)($_POST['sort'] ?? 0)];
    try {
        if (!empty($_FILES['cover']['name'])) {
            $data['cover'] = store_image($_FILES['cover'], 'images', 1400);
            if ($old) delete_media($old['cover']);
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
        redirect($id ? "admin/programs/$id" : 'admin/programs/new');
    }
    if ($old) {
        if ($old['title'] !== $title) $data['slug'] = slugify($title, 'programs', $id);
        DB::update('programs', $data, 'id = ?', [$id]);
    } else {
        $data['slug'] = slugify($title, 'programs');
        $id = DB::insert('programs', $data);
    }
    audit("حفظ برنامج #$id: $title");
    flash('تم الحفظ.');
    redirect('admin/programs');
});

$router->post('/admin/programs/{id}/delete', function ($id) {
    staff(CONTENT_ROLES);
    $p = DB::one('SELECT * FROM programs WHERE id = ?', [(int)$id]);
    if ($p) {
        DB::q('DELETE FROM programs WHERE id = ?', [$p['id']]);
        delete_media($p['cover']);
        audit("حذف برنامج #{$p['id']}: {$p['title']}");
        flash('حُذف البرنامج. حلقاته بقيت كفيديوهات مستقلة.');
    }
    redirect('admin/programs');
});

/* ---------- articles ---------- */

$router->get('/admin/articles', function () {
    staff(CONTENT_ROLES);
    $st = $_GET['status'] ?? '';
    $w = '1';
    $p = [];
    if (isset(status_labels()[$st])) { $w = 'status = ?'; $p[] = $st; }
    admin_view('admin/articles', ['title' => 'المقالات', 'rows' => DB::all("SELECT * FROM articles WHERE $w ORDER BY id DESC LIMIT 200", $p), 'st' => $st]);
});

$articleForm = function ($id = null) {
    staff(CONTENT_ROLES);
    $a = $id ? DB::one('SELECT * FROM articles WHERE id = ?', [(int)$id]) : null;
    if ($id && !$a) redirect('admin/articles');
    admin_view('admin/article_form', ['title' => $a ? 'تعديل مقال' : 'مقال جديد', 'a' => $a ?? ['status' => 'published', 'comments_enabled' => 1], 'cats' => DB::all('SELECT id, name FROM categories ORDER BY sort, id')]);
};
$router->get('/admin/articles/new', $articleForm);
$router->get('/admin/articles/{id}', $articleForm);

$router->post('/admin/articles/save', function () {
    $u = staff(CONTENT_ROLES);
    $id = (int)($_POST['id'] ?? 0);
    $old = $id ? DB::one('SELECT * FROM articles WHERE id = ?', [$id]) : null;
    $title = post_str('title', 200);
    $body = trim((string)($_POST['body'] ?? ''));
    if ($title === '' || $body === '') {
        flash('العنوان والنص مطلوبان.', 'err');
        redirect($id ? "admin/articles/$id" : 'admin/articles/new');
    }
    $status = isset(status_labels()[$_POST['status'] ?? '']) ? $_POST['status'] : 'draft';
    $pubAt = post_dt('published_at');
    if ($status === 'published' && !$pubAt) $pubAt = $old['published_at'] ?? now();
    if ($status === 'scheduled' && !$pubAt) {
        flash('حدّد موعد النشر للمحتوى المجدول.', 'err');
        redirect($id ? "admin/articles/$id" : 'admin/articles/new');
    }
    $data = ['title' => $title, 'excerpt' => post_str('excerpt', 400) ?: null, 'author_name' => post_str('author_name', 100) ?: null, 'body' => $body, 'category_id' => (int)($_POST['category_id'] ?? 0) ?: null, 'status' => $status,
        'featured' => isset($_POST['featured']) ? 1 : 0, 'comments_enabled' => isset($_POST['comments_enabled']) ? 1 : 0, 'published_at' => $pubAt];
    try {
        if (!empty($_FILES['cover']['name'])) {
            $data['cover'] = store_image($_FILES['cover'], 'images', 1800);
            if ($old) delete_media($old['cover']);
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
        redirect($id ? "admin/articles/$id" : 'admin/articles/new');
    }
    if ($old) {
        if ($old['title'] !== $title) $data['slug'] = slugify($title, 'articles', $id);
        DB::update('articles', $data, 'id = ?', [$id]);
    } else {
        $data['slug'] = slugify($title, 'articles');
        $data['author_id'] = $u['id'];
        $id = DB::insert('articles', $data);
    }
    audit("حفظ مقال #$id: $title");
    $msg = 'تم الحفظ.';
    if (!empty($_POST['notify']) && $status === 'published') {
        [$ok, $out] = push_send((string)($_POST['notify_title'] ?: 'مقال جديد'), $title, '/article/' . $id);
        $msg .= ' ' . $out;
    }
    flash($msg, isset($ok) && !$ok ? 'err' : 'ok');
    redirect('admin/articles');
});

$router->post('/admin/articles/{id}/delete', function ($id) {
    staff(CONTENT_ROLES);
    $a = DB::one('SELECT * FROM articles WHERE id = ?', [(int)$id]);
    if ($a) {
        foreach (['likes', 'bookmarks', 'comments'] as $t) DB::q("DELETE FROM `$t` WHERE target_type = 'article' AND target_id = ?", [$a['id']]);
        DB::q('DELETE FROM articles WHERE id = ?', [$a['id']]);
        delete_media($a['cover']);
        audit("حذف مقال #{$a['id']}: {$a['title']}");
        flash('تم حذف المقال.');
    }
    redirect('admin/articles');
});

/* ---------- categories ---------- */

$router->get('/admin/categories', function () {
    staff(CONTENT_ROLES);
    admin_view('admin/categories', ['title' => 'التصنيفات', 'rows' => DB::all('SELECT c.*, (SELECT COUNT(*) FROM videos WHERE category_id = c.id) + (SELECT COUNT(*) FROM articles WHERE category_id = c.id) AS n FROM categories c ORDER BY sort, id')]);
});

$router->post('/admin/categories', function () {
    staff(CONTENT_ROLES);
    $act = $_POST['act'] ?? '';
    $name = post_str('name', 60);
    if ($act === 'add' && $name !== '') DB::insert('categories', ['name' => $name, 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'sort' => (int)($_POST['sort'] ?? 0)]);
    if ($act === 'edit' && $name !== '') DB::update('categories', ['name' => $name, 'sort' => (int)($_POST['sort'] ?? 0)], 'id = ?', [(int)$_POST['id']]);
    if ($act === 'delete') DB::q('DELETE FROM categories WHERE id = ?', [(int)$_POST['id']]);
    flash('تم.');
    redirect('admin/categories');
});

/* ---------- comments ---------- */

$router->get('/admin/comments', function () {
    staff(MOD_ROLES);
    $st = in_array($_GET['status'] ?? '', ['visible', 'pending', 'hidden'], true) ? $_GET['status'] : 'pending';
    $rows = DB::all("SELECT c.*, u.name, u.username, u.status AS ustatus,
        CASE c.target_type WHEN 'video' THEN (SELECT title FROM videos WHERE id = c.target_id) ELSE (SELECT title FROM articles WHERE id = c.target_id) END AS target_title,
        CASE c.target_type WHEN 'video' THEN (SELECT slug FROM videos WHERE id = c.target_id) ELSE (SELECT slug FROM articles WHERE id = c.target_id) END AS target_slug
        FROM comments c JOIN users u ON u.id = c.user_id WHERE c.status = ? ORDER BY c.id DESC LIMIT 200", [$st]);
    admin_view('admin/comments', ['title' => 'التعليقات', 'rows' => $rows, 'st' => $st]);
});

$router->post('/admin/comments', function () {
    staff(MOD_ROLES);
    $c = DB::one('SELECT * FROM comments WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    if ($c) {
        $act = $_POST['act'] ?? '';
        if (in_array($act, ['visible', 'hidden'], true)) DB::q('UPDATE comments SET status = ? WHERE id = ?', [$act, $c['id']]);
        if ($act === 'delete') DB::q('DELETE FROM comments WHERE id = ?', [$c['id']]);
        if ($act === 'ban') {
            DB::q("UPDATE users SET status = 'banned' WHERE id = ? AND role = 'user'", [$c['user_id']]);
            DB::q('DELETE FROM api_tokens WHERE user_id = ?', [$c['user_id']]);
            DB::q("UPDATE comments SET status = 'hidden' WHERE user_id = ?", [$c['user_id']]);
        }
        recount($c['target_type'], (int)$c['target_id']);
        audit("إشراف على تعليق #{$c['id']}: $act");
        flash('تم.');
    }
    redirect('admin/comments?status=' . urlencode($_POST['back'] ?? 'pending'));
});

/* ---------- reports ---------- */

function report_target(array $r): array
{
    return match ($r['target_type']) {
        'comment' => (function () use ($r) {
            $c = DB::one('SELECT c.*, u.name, u.username FROM comments c JOIN users u ON u.id = c.user_id WHERE c.id = ?', [$r['target_id']]);
            return $c ? ['label' => '«' . mb_substr($c['body'], 0, 200) . '» — ' . $c['name'] . ' (@' . $c['username'] . ')', 'user_id' => (int)$c['user_id'], 'exists' => true, 'status' => $c['status']] : ['label' => 'تعليق محذوف', 'exists' => false];
        })(),
        'user' => (function () use ($r) {
            $u = DB::one('SELECT name, username, status FROM users WHERE id = ?', [$r['target_id']]);
            return $u ? ['label' => $u['name'] . ' (@' . $u['username'] . ')' . ($u['status'] === 'banned' ? ' — موقوف' : ''), 'user_id' => (int)$r['target_id'], 'exists' => true] : ['label' => 'مستخدم محذوف', 'exists' => false];
        })(),
        'video' => ['label' => (string)(DB::val('SELECT title FROM videos WHERE id = ?', [$r['target_id']]) ?? 'فيديو محذوف'), 'exists' => true, 'link' => 'admin/videos/' . $r['target_id']],
        'article' => ['label' => (string)(DB::val('SELECT title FROM articles WHERE id = ?', [$r['target_id']]) ?? 'مقال محذوف'), 'exists' => true, 'link' => 'admin/articles/' . $r['target_id']],
    };
}

$router->get('/admin/reports', function () {
    staff(MOD_ROLES);
    $st = in_array($_GET['status'] ?? '', ['open', 'resolved', 'dismissed'], true) ? $_GET['status'] : 'open';
    $rows = DB::all('SELECT r.*, u.name AS reporter_name, h.name AS handler_name FROM reports r LEFT JOIN users u ON u.id = r.reporter_id LEFT JOIN users h ON h.id = r.handled_by WHERE r.status = ? ORDER BY r.id ' . ($st === 'open' ? 'ASC' : 'DESC') . ' LIMIT 200', [$st]);
    foreach ($rows as &$r) $r['t'] = report_target($r);
    admin_view('admin/reports', ['title' => 'البلاغات', 'rows' => $rows, 'st' => $st]);
});

$router->post('/admin/reports', function () {
    $me = staff(MOD_ROLES);
    $r = DB::one('SELECT * FROM reports WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    if (!$r) redirect('admin/reports');
    $act = $_POST['act'] ?? 'dismiss';
    $t = report_target($r);
    $resolution = 'تجاهل';
    if ($act === 'remove' && $r['target_type'] === 'comment') {
        $c = DB::one('SELECT * FROM comments WHERE id = ?', [$r['target_id']]);
        if ($c) {
            DB::q('DELETE FROM comments WHERE id = ?', [$c['id']]);
            recount($c['target_type'], (int)$c['target_id']);
        }
        $resolution = 'حذف التعليق';
    }
    if ($act === 'hide_content' && in_array($r['target_type'], ['video', 'article'], true)) {
        DB::q('UPDATE ' . ($r['target_type'] === 'video' ? 'videos' : 'articles') . " SET status = 'archived' WHERE id = ?", [$r['target_id']]);
        $resolution = 'أرشفة المحتوى';
    }
    if ($act === 'ban' && !empty($t['user_id'])) {
        DB::q("UPDATE users SET status = 'banned' WHERE id = ? AND role = 'user'", [$t['user_id']]);
        DB::q('DELETE FROM api_tokens WHERE user_id = ?', [$t['user_id']]);
        foreach (DB::all("SELECT DISTINCT target_type, target_id FROM comments WHERE user_id = ?", [$t['user_id']]) as $x) {
            DB::q("UPDATE comments SET status = 'hidden' WHERE user_id = ?", [$t['user_id']]);
            recount($x['target_type'], (int)$x['target_id']);
        }
        if ($r['target_type'] === 'comment') DB::q("UPDATE comments SET status = 'hidden' WHERE id = ?", [$r['target_id']]);
        $resolution = 'إيقاف الحساب وإخفاء تعليقاته';
    }
    if ($act === 'restore' && $r['target_type'] === 'comment') {
        DB::q("UPDATE comments SET status = 'visible' WHERE id = ?", [$r['target_id']]);
        $c = DB::one('SELECT target_type, target_id FROM comments WHERE id = ?', [$r['target_id']]);
        if ($c) recount($c['target_type'], (int)$c['target_id']);
        $resolution = 'إعادة إظهار التعليق';
    }
    $status = $act === 'dismiss' || $act === 'restore' ? 'dismissed' : 'resolved';
    // Close every open report about the same target.
    DB::q("UPDATE reports SET status = ?, resolution = ?, handled_by = ?, handled_at = NOW() WHERE target_type = ? AND target_id = ? AND status = 'open'", [$status, $resolution, $me['id'], $r['target_type'], $r['target_id']]);
    audit("بلاغ #{$r['id']} ({$r['target_type']} #{$r['target_id']}): $resolution");
    flash('تم: ' . $resolution);
    redirect('admin/reports');
});

/* ---------- users ---------- */

$router->get('/admin/users', function () {
    $me = staff(MOD_ROLES);
    $q = trim((string)($_GET['q'] ?? ''));
    $w = '1';
    $p = [];
    if ($q !== '') { $w = '(name LIKE ? OR username LIKE ? OR email LIKE ?)'; $p = array_fill(0, 3, '%' . $q . '%'); }
    if (($_GET['role'] ?? '') !== '' && in_array($_GET['role'], ['admin', 'editor', 'moderator', 'user', 'banned'], true)) {
        if ($_GET['role'] === 'banned') $w .= " AND status = 'banned'";
        else { $w .= ' AND role = ?'; $p[] = $_GET['role']; }
    }
    $page = page_num();
    $rows = DB::all("SELECT u.*, (SELECT COUNT(*) FROM comments WHERE user_id = u.id) AS ncomments FROM users u WHERE $w ORDER BY u.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $p);
    admin_view('admin/users', ['title' => 'المستخدمون', 'rows' => $rows, 'q' => $q, 'me' => $me, 'page' => $page]);
});

$router->post('/admin/users', function () {
    $me = staff(MOD_ROLES);
    $u = DB::one('SELECT * FROM users WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    if (!$u || (int)$u['id'] === (int)$me['id']) {
        flash('لا يمكن تنفيذ هذا الإجراء.', 'err');
        redirect('admin/users');
    }
    $act = $_POST['act'] ?? '';
    $isStaffTarget = in_array($u['role'], staff_roles(), true);
    if ($isStaffTarget && $me['role'] !== 'admin') {
        flash('فقط المدير يمكنه تعديل حسابات الفريق.', 'err');
        redirect('admin/users');
    }
    if ($act === 'ban') {
        DB::q("UPDATE users SET status = 'banned' WHERE id = ?", [$u['id']]);
        DB::q('DELETE FROM api_tokens WHERE user_id = ?', [$u['id']]);
        foreach (DB::all("SELECT DISTINCT target_type, target_id FROM comments WHERE user_id = ?", [$u['id']]) as $x) {
            DB::q("UPDATE comments SET status = 'hidden' WHERE user_id = ?", [$u['id']]);
            recount($x['target_type'], (int)$x['target_id']);
        }
    } elseif ($act === 'unban') {
        DB::q("UPDATE users SET status = 'active' WHERE id = ?", [$u['id']]);
    } elseif ($act === 'role' && $me['role'] === 'admin' && in_array($_POST['role'] ?? '', ['admin', 'editor', 'moderator', 'user'], true)) {
        DB::q('UPDATE users SET role = ? WHERE id = ?', [$_POST['role'], $u['id']]);
    } elseif ($act === 'verify' && $me['role'] === 'admin') {
        DB::q('UPDATE users SET verified = 1 - verified WHERE id = ?', [$u['id']]);
    } elseif ($act === 'delete' && $me['role'] === 'admin') {
        delete_user_account((int)$u['id']);
    } elseif ($act === 'reset' && $me['role'] === 'admin') {
        $err = send_password_reset($u['email']);
        audit("مستخدم #{$u['id']} (@{$u['username']}): إرسال رابط كلمة المرور");
        flash($err === '' ? 'أُرسل رابط تعيين كلمة المرور إلى ' . $u['email'] : 'تعذّر إرسال البريد: ' . $err, $err === '' ? 'ok' : 'err');
        redirect('admin/users');
    }
    audit("مستخدم #{$u['id']} (@{$u['username']}): $act" . ($act === 'role' ? ' → ' . ($_POST['role'] ?? '') : ''));
    flash('تم.');
    redirect('admin/users');
});

/* ---------- banned words ---------- */

$router->get('/admin/words', function () {
    staff(MOD_ROLES);
    admin_view('admin/words', ['title' => 'الكلمات المحظورة', 'rows' => DB::all('SELECT * FROM banned_words ORDER BY word')]);
});

$router->post('/admin/words', function () {
    staff(MOD_ROLES);
    if (($_POST['act'] ?? '') === 'delete') DB::q('DELETE FROM banned_words WHERE id = ?', [(int)$_POST['id']]);
    else foreach (preg_split('~[\n,،]+~u', (string)($_POST['words'] ?? '')) as $w) {
        $w = mb_substr(trim($w), 0, 80);
        if ($w !== '') DB::q('INSERT IGNORE INTO banned_words (word) VALUES (?)', [$w]);
    }
    flash('تم.');
    redirect('admin/words');
});

/* ---------- pages & settings (admin only) ---------- */

$router->get('/admin/pages', function () {
    staff(ADMIN_ONLY);
    $slug = (string)($_GET['p'] ?? 'privacy');
    admin_view('admin/pages', ['title' => 'الصفحات', 'pages' => DB::all('SELECT slug, title FROM pages ORDER BY slug'), 'cur' => DB::one('SELECT * FROM pages WHERE slug = ?', [$slug])]);
});

$router->post('/admin/pages', function () {
    staff(ADMIN_ONLY);
    $slug = (string)($_POST['slug'] ?? '');
    DB::q('UPDATE pages SET title = ?, body = ? WHERE slug = ?', [post_str('title', 120), trim((string)($_POST['body'] ?? '')), $slug]);
    audit("تعديل صفحة: $slug");
    flash('تم حفظ الصفحة.');
    redirect('admin/pages?p=' . urlencode($slug));
});

const SETTING_KEYS = ['site_name', 'site_tagline', 'contact_email', 'comments_moderation', 'report_autohide_threshold', 'max_video_mb', 'registration_open', 'app_store_url', 'play_store_url', 'apk_url'];

$router->get('/admin/settings', function () {
    staff(ADMIN_ONLY);
    $vals = [];
    foreach (SETTING_KEYS as $k) $vals[$k] = setting($k, '');
    $sa = fcm_account();
    foreach (MAIL_KEYS as $k) $vals[$k] = setting($k, '');
    $vals['smtp_pass_set'] = setting('smtp_pass', '') !== '';
    foreach (R2_KEYS as $k) $vals[$k] = setting($k, '');
    $vals['r2_enabled'] = setting('r2_enabled', '0');
    $vals['r2_secret_set'] = setting('r2_secret', '') !== '';
    $vals['vid_local'] = (int)DB::val("SELECT COUNT(*) FROM videos WHERE source = 'upload' AND file LIKE 'uploads/%'");
    $vals['vid_r2'] = (int)DB::val("SELECT COUNT(*) FROM videos WHERE source = 'upload' AND file LIKE 'r2:%'");
    admin_view('admin/settings', ['title' => 'الإعدادات', 's' => $vals, 'fcm' => $sa ? ['project_id' => $sa['project_id'], 'email' => $sa['client_email']] : null, 'limits' => ['upload_max_filesize' => ini_get('upload_max_filesize'), 'post_max_size' => ini_get('post_max_size')]]);
});

$router->post('/admin/settings', function () {
    staff(ADMIN_ONLY);
    foreach (SETTING_KEYS as $k) {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($k === 'registration_open') $v = isset($_POST[$k]) ? '1' : '0';
        if (in_array($k, ['app_store_url', 'play_store_url', 'apk_url'], true)) $v = safe_https_url($v);
        if ($k === 'contact_email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) continue;
        set_setting($k, mb_substr($v, 0, 500));
    }
    $sa = trim((string)($_POST['fcm_service_account'] ?? ''));
    if ($sa !== '') {
        $j = json_decode($sa, true);
        if (!is_array($j) || ($j['type'] ?? '') !== 'service_account' || empty($j['private_key']) || empty($j['project_id'])) {
            flash('ملف حساب الخدمة غير صالح. الصق محتوى ملف JSON كما نزل من Firebase.', 'err');
            redirect('admin/settings');
        }
        set_setting('fcm_service_account', json_encode($j));
        set_setting('fcm_token_cache', '');
    }
    if (!empty($_POST['fcm_remove'])) {
        set_setting('fcm_service_account', '');
        set_setting('fcm_token_cache', '');
    }
    audit('تعديل الإعدادات');
    flash('تم حفظ الإعدادات.');
    redirect('admin/settings');
});

const MAIL_KEYS = ['smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'mail_from', 'mail_from_name'];

$router->post('/admin/settings/mail', function () {
    $me = staff(ADMIN_ONLY);
    foreach (MAIL_KEYS as $k) set_setting($k, mb_substr(trim((string)($_POST[$k] ?? '')), 0, 190));
    if (!in_array(setting('smtp_secure', 'ssl'), ['ssl', 'tls', 'none'], true)) set_setting('smtp_secure', 'ssl');
    $pass = (string)($_POST['smtp_pass'] ?? '');
    if ($pass !== '') set_setting('smtp_pass', $pass);
    if (!empty($_POST['smtp_clear'])) { foreach (MAIL_KEYS as $k) set_setting($k, ''); set_setting('smtp_pass', ''); }
    audit('تعديل إعدادات البريد');
    if (!empty($_POST['test'])) {
        $err = send_mail($me['email'], 'رسالة تجريبية — ' . site_name(), 'إعدادات البريد تعمل. ستصل رسائل استعادة كلمة المرور بهذا الشكل.', mail_html('البريد يعمل ✓', 'إعدادات البريد في لوحة التحكم صحيحة، وستصل رسائل استعادة كلمة المرور للمستخدمين بهذا الشكل.'));
        flash($err === '' ? 'حُفظت الإعدادات وأُرسلت رسالة تجريبية إلى ' . $me['email'] : 'حُفظت الإعدادات لكن فشل الإرسال: ' . $err, $err === '' ? 'ok' : 'err');
    } else {
        flash('تم حفظ إعدادات البريد.');
    }
    redirect('admin/settings#mail');
});

const R2_KEYS = ['r2_account_id', 'r2_access_key', 'r2_bucket', 'r2_public_url'];

$router->post('/admin/settings/storage', function () {
    staff(ADMIN_ONLY);
    $acc = strtolower(trim((string)($_POST['r2_account_id'] ?? '')));
    $bucket = trim((string)($_POST['r2_bucket'] ?? ''));
    $pub = trim((string)($_POST['r2_public_url'] ?? ''));
    if (!empty($_POST['r2_clear'])) {
        foreach (R2_KEYS as $k) set_setting($k, '');
        set_setting('r2_secret', '');
        set_setting('r2_enabled', '0');
        audit('فصل تخزين R2');
        flash('تم فصل R2. الفيديوهات الجديدة تنحفظ على الاستضافة.');
        redirect('admin/settings#storage');
    }
    if ($acc !== '' && !preg_match('~^[a-f0-9]{32}$~', $acc)) { flash('Account ID يتكون من 32 حرفاً ورقماً (تلقاه بصفحة R2 بكلاودفلير).', 'err'); redirect('admin/settings#storage'); }
    if ($bucket !== '' && !preg_match('~^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$~', $bucket)) { flash('اسم الـ Bucket حروف إنكليزية صغيرة وأرقام وشرطة فقط.', 'err'); redirect('admin/settings#storage'); }
    if ($pub !== '') {
        $pub = rtrim(safe_https_url($pub), '/');
        if ($pub === '' || parse_url($pub, PHP_URL_PATH) && parse_url($pub, PHP_URL_PATH) !== '/') { flash('الرابط العام لازم يكون مثل https://media.clubiraqi.online بدون مسار.', 'err'); redirect('admin/settings#storage'); }
    }
    $akIn = trim((string)($_POST['r2_access_key'] ?? ''));
    $secIn = trim((string)($_POST['r2_secret'] ?? ''));
    if ($akIn !== '' && !preg_match('~^[a-f0-9]{32}$~i', $akIn)) { flash('الـ Access Key ID لازم يكون 32 حرف ورقم. انسخه من خانة «Access Key ID» بصفحة التوكن، مو من «Token value».', 'err'); redirect('admin/settings#storage'); }
    if ($secIn !== '' && !preg_match('~^[a-f0-9]{64}$~i', $secIn)) { flash('الـ Secret Access Key لازم يكون 64 حرف ورقم. انسخه من خانة «Secret Access Key» بصفحة التوكن.', 'err'); redirect('admin/settings#storage'); }
    set_setting('r2_account_id', $acc);
    set_setting('r2_access_key', mb_substr(trim((string)($_POST['r2_access_key'] ?? '')), 0, 128));
    set_setting('r2_bucket', $bucket);
    set_setting('r2_public_url', $pub);
    $sec = trim((string)($_POST['r2_secret'] ?? ''));
    if ($sec !== '') set_setting('r2_secret', mb_substr($sec, 0, 200));
    $conf = r2_conf(false);
    $want = isset($_POST['r2_enabled']);
    if ($want && !$conf) { set_setting('r2_enabled', '0'); flash('أكمل كل الحقول (Account ID و Access Key و Secret و Bucket) قبل التفعيل.', 'err'); redirect('admin/settings#storage'); }
    if ($conf) {
        $err = r2_selftest($conf);
        if ($err !== '') { set_setting('r2_enabled', '0'); audit('فشل فحص R2'); flash('حُفظت البيانات لكن الفحص فشل، فبقي R2 متوقفاً: ' . $err, 'err'); redirect('admin/settings#storage'); }
    }
    set_setting('r2_enabled', $want ? '1' : '0');
    audit('تعديل إعدادات تخزين R2');
    flash($want ? '✓ R2 يشتغل. الفيديوهات الجديدة ترتفع عليه تلقائياً.' : 'حُفظت الإعدادات (R2 غير مفعّل).');
    redirect('admin/settings#storage');
});

$router->get('/admin/logs', function () {
    staff(ADMIN_ONLY);
    admin_view('admin/logs', ['title' => 'سجل التدقيق', 'rows' => DB::all('SELECT l.*, u.name FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 300')]);
});

/* ---------- push notifications ---------- */

$router->get('/admin/notifications', function () {
    staff(CONTENT_ROLES);
    ensure_push_schema();
    admin_view('admin/notifications', [
        'title' => 'الإشعارات',
        'configured' => fcm_account() !== null,
        'devices' => DB::all('SELECT platform, COUNT(*) n FROM device_tokens GROUP BY platform'),
        'history' => DB::all('SELECT p.*, u.name FROM push_notifications p LEFT JOIN users u ON u.id = p.sent_by ORDER BY p.id DESC LIMIT 50'),
        'videos' => DB::all('SELECT id, title, format FROM videos WHERE ' . PUB . ' ORDER BY published_at DESC LIMIT 30'),
        'articles' => DB::all('SELECT id, title FROM articles WHERE ' . PUB . ' ORDER BY published_at DESC LIMIT 30'),
        'programs' => DB::all("SELECT id, title FROM programs WHERE status = 'published' ORDER BY id DESC LIMIT 30"),
    ]);
});

$router->post('/admin/notifications', function () {
    staff(CONTENT_ROLES);
    $title = post_str('title', 120);
    $body = post_str('body', 300);
    $link = (string)($_POST['link'] ?? '');
    if (!preg_match('~^(/video/\d+|/shorts\?start=\d+|/article/\d+|/program/\d+|/)?$~', $link)) $link = '';
    if ($title === '' || $body === '') {
        flash('العنوان والنص مطلوبان.', 'err');
        redirect('admin/notifications');
    }
    if (!rate_limit('push:' . current_user()['id'], 10, 3600)) {
        flash('أرسلت إشعارات كثيرة خلال ساعة. انتظر قليلاً.', 'err');
        redirect('admin/notifications');
    }
    [$ok, $out] = push_send($title, $body, $link ?: null);
    flash($out, $ok ? 'ok' : 'err');
    redirect('admin/notifications');
});
