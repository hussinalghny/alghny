<?php
declare(strict_types=1);
/* Public website (server-rendered for SEO). */

/** @var Router $router */

$router->get('/', function () {
    $featured = video_query('v.featured = 1', 'v.published_at DESC', 1) ?: video_query("v.format = 'long'", 'v.published_at DESC', 1);
    view('site/home', [
        'title' => site_name(),
        'featured' => $featured ? videos_out($featured)[0] : null,
        'shorts' => videos_out(video_query("v.format = 'short'", 'v.published_at DESC', 10)),
        'latest' => videos_out(video_query("v.format = 'long'" . ($featured ? ' AND v.id <> ' . (int)$featured[0]['id'] : ''), 'v.published_at DESC', 8)),
        'programs' => array_map('program_out', programs_query('1', [], 8)),
        'articles' => articles_out(article_query('1', 'a.featured DESC, a.published_at DESC', 6)),
    ]);
});

$router->get('/videos', function () {
    $page = page_num();
    $per = 24;
    $cat = (int)($_GET['cat'] ?? 0);
    $rows = video_query("v.format = 'long'" . ($cat ? ' AND v.category_id = ' . $cat : ''), 'v.published_at DESC', $per, ($page - 1) * $per);
    view('site/videos', ['title' => 'الفيديوهات', 'items' => videos_out($rows), 'page' => $page, 'more' => count($rows) === $per, 'cat' => $cat, 'cats' => DB::all('SELECT id, name FROM categories ORDER BY sort, id')]);
});

$router->get('/shorts', function () {
    view('site/shorts', ['title' => 'فيديوهات قصيرة', 'items' => videos_out(video_query("v.format = 'short'", 'v.published_at DESC', 60))]);
});

$router->get('/v/{slug}', function ($slug) {
    $rows = video_query('v.slug = ?', 'v.id', 1, 0, [$slug]);
    if (!$rows) {
        http_response_code(404);
        view('site/404', ['title' => 'غير موجود']);
        return;
    }
    DB::q('UPDATE videos SET views = views + 1 WHERE id = ?', [$rows[0]['id']]);
    $v = videos_out($rows)[0];
    $related = $rows[0]['program_id']
        ? video_query('v.program_id = ? AND v.id <> ?', 'v.episode ASC', 12, 0, [$rows[0]['program_id'], $v['id']])
        : video_query('v.id <> ?', 'v.published_at DESC', 8, 0, [$v['id']]);
    view('site/video', ['title' => $v['title'], 'desc' => mb_substr((string)$v['description'], 0, 160), 'og_image' => $v['thumbnail'], 'canonical' => $v['share_url'], 'v' => $v, 'related' => videos_out($related)]);
});

$router->get('/programs', function () {
    view('site/programs', ['title' => 'البرامج', 'items' => array_map('program_out', programs_query('1', [], 100))]);
});

$router->get('/p/{slug}', function ($slug) {
    $rows = programs_query('p.slug = ?', [$slug], 1);
    if (!$rows) {
        http_response_code(404);
        view('site/404', ['title' => 'غير موجود']);
        return;
    }
    $p = program_out($rows[0]);
    view('site/program', ['title' => $p['title'], 'desc' => mb_substr((string)$p['description'], 0, 160), 'og_image' => $p['cover'], 'canonical' => $p['share_url'], 'p' => $p, 'episodes' => videos_out(video_query('v.program_id = ?', 'v.episode ASC, v.published_at ASC', 200, 0, [$rows[0]['id']]))]);
});

$router->get('/articles', function () {
    $page = page_num();
    $per = 18;
    $rows = article_query('1', 'a.published_at DESC', $per, ($page - 1) * $per);
    view('site/articles', ['title' => 'المقالات', 'items' => articles_out($rows), 'page' => $page, 'more' => count($rows) === $per]);
});

$router->get('/a/{slug}', function ($slug) {
    $rows = article_query('a.slug = ?', 'a.id', 1, 0, [$slug]);
    if (!$rows) {
        http_response_code(404);
        view('site/404', ['title' => 'غير موجود']);
        return;
    }
    DB::q('UPDATE articles SET views = views + 1 WHERE id = ?', [$rows[0]['id']]);
    $a = articles_out($rows, true)[0];
    view('site/article', ['title' => $a['title'], 'desc' => $a['excerpt'], 'og_image' => $a['cover'], 'canonical' => $a['share_url'], 'og_type' => 'article', 'a' => $a, 'more' => articles_out(article_query('a.id <> ?', 'a.published_at DESC', 3, 0, [$a['id']]))]);
});

$router->get('/search', function () {
    $q = trim((string)($_GET['q'] ?? ''));
    $res = ['videos' => [], 'articles' => [], 'programs' => []];
    if (mb_strlen($q) >= 2) {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $res = [
            'videos' => videos_out(video_query('(v.title LIKE ? OR v.description LIKE ?)', 'v.published_at DESC', 24, 0, [$like, $like])),
            'articles' => articles_out(article_query('(a.title LIKE ? OR a.body LIKE ?)', 'a.published_at DESC', 24, 0, [$like, $like])),
            'programs' => array_map('program_out', programs_query('(p.title LIKE ? OR p.description LIKE ?)', [$like, $like], 12)),
        ];
    }
    view('site/search', ['title' => 'بحث', 'q' => $q, 'res' => $res, 'noindex' => true]);
});

$router->get('/page/{slug}', function ($slug) {
    $p = page_out($slug);
    if (!$p) {
        http_response_code(404);
        view('site/404', ['title' => 'غير موجود']);
        return;
    }
    view('site/page', ['title' => $p['title'], 'p' => $p]);
});

$router->get('/u/{username}', function ($username) {
    $u = DB::one("SELECT * FROM users WHERE username = ? AND status = 'active'", [$username]);
    if (!$u) {
        http_response_code(404);
        view('site/404', ['title' => 'غير موجود']);
        return;
    }
    $me = current_user();
    $blocked = $me ? (bool)DB::val('SELECT 1 FROM blocked_users WHERE user_id = ? AND blocked_id = ?', [$me['id'], $u['id']]) : false;
    view('site/user', ['title' => $u['name'], 'u' => $u, 'blocked' => $blocked, 'noindex' => true]);
});

/* ---------- auth pages ---------- */

$router->get('/login', function () {
    if (current_user()) redirect('account');
    view('site/auth', ['title' => 'تسجيل الدخول', 'mode' => 'login', 'noindex' => true]);
});

$router->post('/login', function () {
    require_csrf();
    [$u, $error] = authenticate((string)($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''));
    if (!$u) {
        view('site/auth', ['title' => 'تسجيل الدخول', 'mode' => 'login', 'error' => $error, 'old' => $_POST, 'noindex' => true]);
        return;
    }
    login_session($u);
    if (in_array($u['role'], staff_roles(), true)) audit_as((int)$u['id'], 'تسجيل دخول إلى لوحة التحكم');
    $next = (string)($_GET['next'] ?? '');
    redirect(preg_match('~^[a-z0-9/_\-]*$~i', $next) && $next !== '' ? $next : (in_array($u['role'], staff_roles(), true) ? 'admin' : ''));
});

$router->get('/register', function () {
    if (current_user()) redirect('account');
    view('site/auth', ['title' => 'إنشاء حساب', 'mode' => 'register', 'noindex' => true]);
});

$router->post('/register', function () {
    require_csrf();
    if (setting('registration_open', '1') !== '1') {
        view('site/auth', ['title' => 'إنشاء حساب', 'mode' => 'register', 'error' => 'التسجيل مغلق حالياً.', 'noindex' => true]);
        return;
    }
    if (!rate_limit('reg:' . client_ip(), 20, 3600)) {
        view('site/auth', ['title' => 'إنشاء حساب', 'mode' => 'register', 'error' => 'محاولات كثيرة. حاول لاحقاً.', 'old' => $_POST, 'noindex' => true]);
        return;
    }
    [$u, $err] = create_account($_POST);
    if ($err) {
        view('site/auth', ['title' => 'إنشاء حساب', 'mode' => 'register', 'fields' => $err, 'old' => $_POST, 'noindex' => true]);
        return;
    }
    login_session($u);
    flash('أهلاً بك في ' . site_name() . '!');
    redirect('');
});

$router->post('/logout', function () {
    require_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('');
});

$router->get('/forgot', function () {
    view('site/auth', ['title' => 'استعادة كلمة المرور', 'mode' => 'forgot', 'noindex' => true]);
});

$router->post('/forgot', function () {
    require_csrf();
    if (rate_limit('forgot:' . client_ip(), 5, 3600)) send_password_reset((string)($_POST['email'] ?? ''));
    view('site/auth', ['title' => 'استعادة كلمة المرور', 'mode' => 'forgot', 'notice' => 'إذا كان البريد مسجّلاً ستصلك رسالة خلال دقائق.', 'noindex' => true]);
});

function valid_reset(string $tok): ?array
{
    if ($tok === '') return null;
    return DB::one('SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > NOW()', [hash('sha256', $tok)]);
}

$router->get('/reset', function () {
    header('Referrer-Policy: no-referrer');
    $tok = (string)($_GET['token'] ?? '');
    view('site/auth', ['title' => 'كلمة مرور جديدة', 'mode' => 'reset', 'token' => $tok, 'expired' => !valid_reset($tok), 'noindex' => true]);
});

$router->post('/reset', function () {
    require_csrf();
    $tok = (string)($_POST['token'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $r = valid_reset($tok);
    if (!$r) {
        view('site/auth', ['title' => 'كلمة مرور جديدة', 'mode' => 'reset', 'token' => $tok, 'expired' => true, 'noindex' => true]);
        return;
    }
    $ru = DB::one('SELECT username, email FROM users WHERE id = ?', [$r['user_id']]);
    if ($pp = password_problem($pass, $ru['username'] ?? '', $ru['email'] ?? '')) {
        view('site/auth', ['title' => 'كلمة مرور جديدة', 'mode' => 'reset', 'token' => $tok, 'error' => $pp, 'noindex' => true]);
        return;
    }
    DB::q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password($pass), $r['user_id']]);
    // Invalidate this link and every other pending link for the account.
    DB::q('UPDATE password_resets SET used = 1 WHERE user_id = ?', [$r['user_id']]);
    revoke_all_sessions((int)$r['user_id']);
    flash('تم تغيير كلمة المرور. سجّل الدخول.');
    redirect('login');
});

/* ---------- account ---------- */

$router->get('/account', function () {
    $u = current_user();
    if (!$u) redirect('login?next=account');
    $saved = DB::all('SELECT target_type, target_id FROM bookmarks WHERE user_id = ? ORDER BY created_at DESC LIMIT 60', [$u['id']]);
    $vid = array_map('intval', array_column(array_filter($saved, fn($r) => $r['target_type'] === 'video'), 'target_id'));
    $aid = array_map('intval', array_column(array_filter($saved, fn($r) => $r['target_type'] === 'article'), 'target_id'));
    view('site/account', [
        'title' => 'حسابي',
        'u' => $u,
        'tab' => (string)($_GET['tab'] ?? 'profile'),
        'savedVideos' => $vid ? videos_out(video_query('v.id IN (' . implode(',', $vid) . ')', 'v.id DESC', 60)) : [],
        'savedArticles' => $aid ? articles_out(article_query('a.id IN (' . implode(',', $aid) . ')', 'a.id DESC', 60)) : [],
        'blocked' => DB::all('SELECT u.id, u.name, u.username, u.avatar FROM blocked_users b JOIN users u ON u.id = b.blocked_id WHERE b.user_id = ?', [$u['id']]),
        'noindex' => true,
    ]);
});

$router->post('/account', function () {
    require_csrf();
    $u = current_user();
    if (!$u) redirect('login');
    $act = $_POST['act'] ?? '';
    if ($act === 'profile') {
        $data = ['bio' => mb_substr(trim((string)($_POST['bio'] ?? '')), 0, 300) ?: null, 'governorate' => in_array($_POST['governorate'] ?? '', governorates(), true) ? $_POST['governorate'] : null];
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80);
        if (mb_strlen($name) >= 2 && !contains_banned($name)) $data['name'] = $name;
        if ($data['bio'] && contains_banned($data['bio'])) {
            flash('النبذة تحتوي كلمات غير مسموحة.', 'err');
            redirect('account');
        }
        try {
            if (!empty($_FILES['avatar']['name'])) {
                $data['avatar'] = store_image($_FILES['avatar'], 'avatars', 512);
                delete_media($u['avatar']);
            }
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'err');
            redirect('account');
        }
        DB::update('users', $data, 'id = ?', [$u['id']]);
        flash('تم حفظ التغييرات.');
        redirect('account');
    }
    if ($act === 'password') {
        $pp = password_problem((string)($_POST['new'] ?? ''), $u['username'], $u['email']);
        if (!rate_limit('pwchk:' . $u['id'], 8, 900)) flash('محاولات كثيرة. حاول بعد 15 دقيقة.', 'err');
        elseif (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) flash('كلمة المرور الحالية غير صحيحة.', 'err');
        elseif ($pp) flash($pp, 'err');
        else {
            DB::q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password((string)$_POST['new']), $u['id']]);
            revoke_all_sessions((int)$u['id']);
            flash('تم تغيير كلمة المرور.');
        }
        redirect('account?tab=security');
    }
    if ($act === 'unblock') {
        DB::q('DELETE FROM blocked_users WHERE user_id = ? AND blocked_id = ?', [$u['id'], (int)($_POST['id'] ?? 0)]);
        flash('تم إلغاء الحظر.');
        redirect('account?tab=blocked');
    }
    if ($act === 'delete') {
        if (!rate_limit('pwchk:' . $u['id'], 8, 900) || !password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            flash('كلمة المرور غير صحيحة.', 'err');
            redirect('account?tab=delete');
        }
        if ($u['role'] === 'admin' && (int)DB::val("SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
            flash('لا يمكن حذف آخر حساب مدير.', 'err');
            redirect('account?tab=delete');
        }
        delete_user_account((int)$u['id']);
        $_SESSION = [];
        session_regenerate_id(true);
        flash('تم حذف حسابك وجميع بياناتك نهائياً.');
        redirect('');
    }
    redirect('account');
});

/* ---------- SEO ---------- */

$router->get('/robots.txt', function () {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\nDisallow: /account\nDisallow: /install\nSitemap: " . base_url('sitemap.xml') . "\n";
});

$router->get('/sitemap.xml', function () {
    header('Content-Type: application/xml; charset=utf-8');
    $urls = [[base_url(''), null], [base_url('videos'), null], [base_url('programs'), null], [base_url('articles'), null]];
    foreach (DB::all('SELECT slug, published_at FROM videos WHERE ' . PUB . ' ORDER BY id DESC LIMIT 5000') as $r) $urls[] = [base_url('v/' . $r['slug']), $r['published_at']];
    foreach (DB::all('SELECT slug, published_at FROM articles WHERE ' . PUB . ' ORDER BY id DESC LIMIT 5000') as $r) $urls[] = [base_url('a/' . $r['slug']), $r['published_at']];
    foreach (DB::all("SELECT slug FROM programs WHERE status = 'published'") as $r) $urls[] = [base_url('p/' . $r['slug']), null];
    foreach (DB::all('SELECT slug FROM pages') as $r) $urls[] = [base_url('page/' . $r['slug']), null];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as [$u, $d]) echo '<url><loc>' . e(preg_replace_callback('~[^\x00-\x7F]+~u', fn($m) => rawurlencode($m[0]), $u)) . '</loc>' . ($d ? '<lastmod>' . date('c', strtotime($d)) . '</lastmod>' : '') . '</url>';
    echo '</urlset>';
});

$router->get('/manifest.webmanifest', function () {
    header('Content-Type: application/manifest+json');
    echo json_encode(['name' => site_name(), 'short_name' => site_name(), 'start_url' => base_url(''), 'display' => 'standalone', 'background_color' => '#000000', 'theme_color' => '#000000', 'dir' => 'rtl', 'lang' => 'ar',
        'icons' => [['src' => base_url('assets/img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => base_url('assets/img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png']]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});
