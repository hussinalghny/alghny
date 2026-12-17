<?php
declare(strict_types=1);
/*
 * REST API — used by the iOS/Android app and by the website's interactive buttons.
 * Auth: "Authorization: Bearer <token>" (app) or the session cookie + X-CSRF-Token header (website).
 */

/** @var Router $router */

function api_user(): array
{
    $u = current_user();
    if (!$u) json_error('auth_required', 401);
    if ($u['via'] === 'session' && $_SERVER['REQUEST_METHOD'] !== 'GET' && !csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        json_error('csrf', 419);
    }
    return $u;
}

function api_cors(): void
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token, Accept-Language');
    header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
}

if (str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', rtrim(parse_url(CONFIG['app_url'], PHP_URL_PATH) ?: '', '/') . '/api/')) {
    api_cors();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

maybe_migrate();

function paged(array $items, int $page, int $per): array
{
    return ['ok' => true, 'items' => $items, 'page' => $page, 'has_more' => count($items) === $per];
}

/* ---------- config & pages ---------- */

$router->get('/api/config', function () {
    json_out(['ok' => true, 'site' => [
        'name' => site_name(),
        'tagline' => setting('site_tagline', ''),
        'contact_email' => setting('contact_email', ''),
        'registration_open' => setting('registration_open', '1') === '1',
        'pages' => array_map(fn($s) => ['slug' => $s, 'url' => base_url('page/' . $s)], ['about', 'terms', 'privacy', 'guidelines', 'support']),
        'report_reasons' => array_map(fn($k, $v) => ['key' => $k, 'label' => $v], array_keys(report_reasons()), report_reasons()),
        'governorates' => governorates(),
    ]]);
});

$router->get('/api/pages/{slug}', function ($slug) {
    $p = page_out($slug);
    if (!$p) json_error('not_found', 404);
    json_out(['ok' => true, 'page' => $p]);
});

/* ---------- auth ---------- */

$router->post('/api/auth/register', function () {
    if (setting('registration_open', '1') !== '1') json_error('التسجيل مغلق حالياً.', 403);
    if (!rate_limit('reg:' . client_ip(), 20, 3600)) json_error('محاولات كثيرة. حاول بعد قليل.', 429);
    [$u, $err] = create_account(input());
    if ($err) json_error('validation', 422, ['fields' => $err]);
    $device = (string)in('device', 'app');
    if ($device === 'web') {
        login_session($u);
        json_out(['ok' => true, 'user' => user_private($u)]);
    }
    json_out(['ok' => true, 'token' => issue_token((int)$u['id'], $device), 'user' => user_private($u)], 201);
});

$router->post('/api/auth/login', function () {
    [$u, $error, $code] = authenticate((string)in('login', in('email', '')), (string)(input()['password'] ?? ''));
    if (!$u) json_error($error, $code);
    $device = (string)in('device', 'app');
    if ($device === 'web') {
        login_session($u);
        json_out(['ok' => true, 'user' => user_private($u)]);
    }
    json_out(['ok' => true, 'token' => issue_token((int)$u['id'], $device), 'user' => user_private($u)]);
});

$router->post('/api/auth/logout', function () {
    $u = current_user();
    if ($u && $u['via'] === 'token') DB::q('DELETE FROM api_tokens WHERE id = ?', [$u['token_id']]);
    if ($u && $u['via'] === 'session') {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    json_out(['ok' => true]);
});

$router->post('/api/auth/forgot', function () {
    if (!rate_limit('forgot:' . client_ip(), 5, 3600)) json_error('محاولات كثيرة.', 429);
    send_password_reset((string)in('email', ''));
    json_out(['ok' => true, 'message' => 'إذا كان البريد مسجّلاً ستصلك رسالة لاستعادة كلمة المرور.']);
});

/* ---------- me ---------- */

$router->get('/api/me', function () {
    $u = api_user();
    json_out(['ok' => true, 'user' => user_private($u)]);
});

$router->post('/api/me', function () {
    $u = api_user();
    $data = [];
    $err = [];
    if (($n = in('name')) !== null) {
        $n = mb_substr((string)$n, 0, 80);
        if (mb_strlen($n) < 2) $err['name'] = 'الاسم قصير.';
        elseif (contains_banned($n)) $err['name'] = 'الاسم يحتوي كلمات غير مسموحة.';
        else $data['name'] = $n;
    }
    if (($b = in('bio')) !== null) {
        $b = mb_substr((string)$b, 0, 300);
        if (contains_banned($b)) $err['bio'] = 'النبذة تحتوي كلمات غير مسموحة.';
        else $data['bio'] = $b === '' ? null : $b;
    }
    if (($g = in('governorate')) !== null) {
        $data['governorate'] = in_array($g, governorates(), true) ? $g : null;
    }
    if (($un = in('username')) !== null && strtolower((string)$un) !== $u['username']) {
        $un = strtolower((string)$un);
        if (!valid_username($un)) $err['username'] = 'اسم مستخدم غير صالح.';
        elseif (DB::val('SELECT id FROM users WHERE username = ? AND id <> ?', [$un, $u['id']])) $err['username'] = 'اسم المستخدم مستخدم مسبقاً.';
        else $data['username'] = $un;
    }
    if (!empty($_FILES['avatar']['name'])) {
        try {
            $path = store_image($_FILES['avatar'], 'avatars', 512);
            delete_media($u['avatar']);
            $data['avatar'] = $path;
        } catch (RuntimeException $e) {
            $err['avatar'] = $e->getMessage();
        }
    }
    if (in('remove_avatar') && $u['avatar']) {
        delete_media($u['avatar']);
        $data['avatar'] = null;
    }
    if ($err) json_error('validation', 422, ['fields' => $err]);
    if ($data) DB::update('users', $data, 'id = ?', [$u['id']]);
    json_out(['ok' => true, 'user' => user_private(DB::one('SELECT * FROM users WHERE id = ?', [$u['id']]))]);
});

$router->post('/api/me/password', function () {
    $u = api_user();
    $cur = (string)(input()['current_password'] ?? '');
    $new = (string)(input()['new_password'] ?? '');
    if (!rate_limit('pwchk:' . $u['id'], 8, 900)) json_error('محاولات كثيرة. حاول بعد 15 دقيقة.', 429);
    if (!password_verify($cur, $u['password_hash'])) json_error('كلمة المرور الحالية غير صحيحة.', 422);
    if ($pp = password_problem($new, $u['username'], $u['email'])) json_error($pp, 422);
    DB::q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password($new), $u['id']]);
    revoke_all_sessions((int)$u['id'], isset($u['token_id']) ? (int)$u['token_id'] : null);
    json_out(['ok' => true]);
});

/** Account deletion — required by Apple (5.1.1(v)) and Google Play. */
$deleteAccount = function () {
    $u = api_user();
    $pass = (string)(input()['password'] ?? '');
    if (!rate_limit('pwchk:' . $u['id'], 8, 900)) json_error('محاولات كثيرة. حاول بعد 15 دقيقة.', 429);
    if (!password_verify($pass, $u['password_hash'])) json_error('كلمة المرور غير صحيحة.', 422);
    if ($u['role'] === 'admin' && (int)DB::val("SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
        json_error('لا يمكن حذف آخر حساب مدير.', 422);
    }
    delete_user_account((int)$u['id']);
    if ($u['via'] === 'session') {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    json_out(['ok' => true, 'message' => 'تم حذف حسابك وجميع بياناتك نهائياً.']);
};
$router->delete('/api/me', $deleteAccount);
$router->post('/api/me/delete', $deleteAccount);

$router->get('/api/me/saved', function () {
    $u = api_user();
    $page = page_num();
    $per = 20;
    $rows = DB::all('SELECT target_type, target_id FROM bookmarks WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$u['id']]);
    $vid = array_map('intval', array_column(array_filter($rows, fn($r) => $r['target_type'] === 'video'), 'target_id'));
    $aid = array_map('intval', array_column(array_filter($rows, fn($r) => $r['target_type'] === 'article'), 'target_id'));
    $vmap = $amap = [];
    if ($vid) foreach (videos_out(video_query('v.id IN (' . implode(',', $vid) . ')', 'v.id', 100)) as $v) $vmap[$v['id']] = $v;
    if ($aid) foreach (articles_out(article_query('a.id IN (' . implode(',', $aid) . ')', 'a.id', 100)) as $a) $amap[$a['id']] = $a;
    $items = [];
    foreach ($rows as $r) {
        $m = $r['target_type'] === 'video' ? $vmap : $amap;
        if (isset($m[(int)$r['target_id']])) $items[] = $m[(int)$r['target_id']];
    }
    json_out(paged($items, $page, $per));
});

$router->get('/api/me/blocked', function () {
    $u = api_user();
    $rows = DB::all('SELECT u.* FROM blocked_users b JOIN users u ON u.id = b.blocked_id WHERE b.user_id = ? ORDER BY b.created_at DESC', [$u['id']]);
    json_out(['ok' => true, 'items' => array_map('user_public', $rows)]);
});

/* ---------- content ---------- */

$router->get('/api/home', function () {
    $featured = video_query('v.featured = 1', 'v.published_at DESC', 5);
    if (!$featured) $featured = video_query("v.format = 'long'", 'v.published_at DESC', 1);
    json_out([
        'ok' => true,
        'featured' => videos_out($featured),
        'shorts' => videos_out(video_query("v.format = 'short'", 'v.published_at DESC', 12)),
        'latest_videos' => videos_out(video_query("v.format = 'long'", 'v.published_at DESC', 12)),
        'programs' => array_map('program_out', programs_query('1', [], 12)),
        'articles' => articles_out(article_query('1', 'a.featured DESC, a.published_at DESC', 8)),
        'trending' => videos_out(video_query('v.published_at > DATE_SUB(NOW(), INTERVAL 30 DAY)', 'v.views DESC', 10)),
    ]);
});

$router->get('/api/videos', function () {
    $page = page_num();
    $per = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
    $where = ['1'];
    $p = [];
    if (in_array($_GET['format'] ?? '', ['short', 'long'], true)) {
        $where[] = 'v.format = ?';
        $p[] = $_GET['format'];
    }
    if (!empty($_GET['program'])) {
        $where[] = 'v.program_id = ?';
        $p[] = (int)$_GET['program'];
    }
    if (!empty($_GET['category'])) {
        $where[] = 'v.category_id = ?';
        $p[] = (int)$_GET['category'];
    }
    $order = !empty($_GET['program']) ? 'v.episode ASC, v.published_at ASC' : 'v.published_at DESC, v.id DESC';
    $rows = video_query(implode(' AND ', $where), $order, $per, ($page - 1) * $per, $p);
    json_out(paged(videos_out($rows), $page, $per));
});

$router->get('/api/videos/{id}', function ($id) {
    $rows = video_query(ctype_digit($id) ? 'v.id = ?' : 'v.slug = ?', 'v.id', 1, 0, [$id]);
    if (!$rows) json_error('not_found', 404);
    $v = $rows[0];
    DB::q('UPDATE videos SET views = views + 1 WHERE id = ?', [$v['id']]);
    $v['views']++;
    $related = $v['program_id']
        ? video_query('v.program_id = ? AND v.id <> ?', 'v.episode ASC, v.published_at ASC', 12, 0, [$v['program_id'], $v['id']])
        : video_query('v.id <> ? AND v.format = ?', 'v.published_at DESC', 8, 0, [$v['id'], $v['format']]);
    json_out(['ok' => true, 'video' => videos_out([$v])[0], 'related' => videos_out($related)]);
});

$router->get('/api/programs', function () {
    json_out(['ok' => true, 'items' => array_map('program_out', programs_query('1', [], 100))]);
});

$router->get('/api/programs/{id}', function ($id) {
    $rows = programs_query(ctype_digit($id) ? 'p.id = ?' : 'p.slug = ?', [$id], 1);
    if (!$rows) json_error('not_found', 404);
    $eps = video_query('v.program_id = ?', 'v.episode ASC, v.published_at ASC', 200, 0, [$rows[0]['id']]);
    json_out(['ok' => true, 'program' => program_out($rows[0]), 'episodes' => videos_out($eps)]);
});

$router->get('/api/articles', function () {
    $page = page_num();
    $per = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
    $where = '1';
    $p = [];
    if (!empty($_GET['category'])) {
        $where = 'a.category_id = ?';
        $p[] = (int)$_GET['category'];
    }
    json_out(paged(articles_out(article_query($where, 'a.published_at DESC, a.id DESC', $per, ($page - 1) * $per, $p)), $page, $per));
});

$router->get('/api/articles/{id}', function ($id) {
    $rows = article_query(ctype_digit($id) ? 'a.id = ?' : 'a.slug = ?', 'a.id', 1, 0, [$id]);
    if (!$rows) json_error('not_found', 404);
    DB::q('UPDATE articles SET views = views + 1 WHERE id = ?', [$rows[0]['id']]);
    $rows[0]['views']++;
    $more = article_query('a.id <> ?', 'a.published_at DESC', 4, 0, [$rows[0]['id']]);
    json_out(['ok' => true, 'article' => articles_out($rows, true)[0], 'more' => articles_out($more)]);
});

$router->get('/api/categories', function () {
    json_out(['ok' => true, 'items' => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], DB::all('SELECT id, name FROM categories ORDER BY sort, id'))]);
});

$router->get('/api/search', function () {
    $q = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) json_out(['ok' => true, 'videos' => [], 'articles' => [], 'programs' => []]);
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    json_out([
        'ok' => true,
        'videos' => videos_out(video_query('(v.title LIKE ? OR v.description LIKE ?)', 'v.published_at DESC', 20, 0, [$like, $like])),
        'articles' => articles_out(article_query('(a.title LIKE ? OR a.body LIKE ?)', 'a.published_at DESC', 20, 0, [$like, $like])),
        'programs' => array_map('program_out', programs_query('(p.title LIKE ? OR p.description LIKE ?)', [$like, $like], 10)),
    ]);
});

/* ---------- interactions ---------- */

function target_from_input(): array
{
    $type = (string)in('type', '');
    $id = (int)in('id', 0);
    if (!in_array($type, ['video', 'article'], true) || $id <= 0) json_error('invalid_target', 422);
    $t = target_exists($type, $id);
    if (!$t) json_error('not_found', 404);
    return [$type, $id, $t];
}

$router->post('/api/like', function () {
    $u = api_user();
    [$type, $id] = target_from_input();
    if (!rate_limit('like:' . $u['id'], 120, 60)) json_error('rate_limited', 429);
    $exists = DB::val('SELECT 1 FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?', [$u['id'], $type, $id]);
    if ($exists) DB::q('DELETE FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?', [$u['id'], $type, $id]);
    else DB::q('INSERT IGNORE INTO likes (user_id, target_type, target_id) VALUES (?,?,?)', [$u['id'], $type, $id]);
    recount($type, $id);
    $count = (int)DB::val('SELECT likes_count FROM ' . ($type === 'video' ? 'videos' : 'articles') . ' WHERE id = ?', [$id]);
    json_out(['ok' => true, 'liked' => !$exists, 'likes' => $count]);
});

$router->post('/api/save', function () {
    $u = api_user();
    [$type, $id] = target_from_input();
    $exists = DB::val('SELECT 1 FROM bookmarks WHERE user_id = ? AND target_type = ? AND target_id = ?', [$u['id'], $type, $id]);
    if ($exists) DB::q('DELETE FROM bookmarks WHERE user_id = ? AND target_type = ? AND target_id = ?', [$u['id'], $type, $id]);
    else DB::q('INSERT IGNORE INTO bookmarks (user_id, target_type, target_id) VALUES (?,?,?)', [$u['id'], $type, $id]);
    json_out(['ok' => true, 'saved' => !$exists]);
});

$router->get('/api/comments', function () {
    $type = (string)($_GET['type'] ?? '');
    $id = (int)($_GET['id'] ?? 0);
    if (!in_array($type, ['video', 'article'], true) || !target_exists($type, $id)) json_error('not_found', 404);
    $per = 30;
    $items = comments_for($type, $id, $per, (int)($_GET['before'] ?? 0));
    json_out(['ok' => true, 'items' => $items, 'has_more' => count($items) === $per, 'next_before' => $items ? end($items)['id'] : null]);
});

$router->post('/api/comments', function () {
    $u = api_user();
    [$type, $id, $t] = target_from_input();
    if (!$t['comments_enabled']) json_error('التعليقات مغلقة على هذا المحتوى.', 403);
    if (!rate_limit('cmt:' . $u['id'], 6, 60) || !rate_limit('cmt-h:' . $u['id'], 60, 3600)) json_error('أنت تعلّق بسرعة كبيرة. انتظر قليلاً.', 429);
    $body = trim(preg_replace('~[\x{200B}-\x{200F}\x{202A}-\x{202E}]~u', '', (string)in('body', '')));
    $body = preg_replace("~\n{3,}~", "\n\n", $body);
    if (mb_strlen($body) < 1) json_error('اكتب تعليقاً.', 422);
    if (mb_strlen($body) > 1000) json_error('التعليق طويل (الحد 1000 حرف).', 422);
    if (contains_banned($body)) json_error('تعليقك يحتوي كلمات تخالف إرشادات المجتمع ولم يُنشر.', 422, ['code' => 'filtered']);
    if (preg_match_all('~https?://~i', $body) > 1) json_error('لا يُسمح بأكثر من رابط واحد في التعليق.', 422);
    $dup = DB::val('SELECT id FROM comments WHERE user_id = ? AND body = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)', [$u['id'], $body]);
    if ($dup) json_error('نشرت هذا التعليق قبل قليل.', 422);
    $status = (setting('comments_moderation', 'auto') === 'manual' && !in_array($u['role'], staff_roles(), true)) ? 'pending' : 'visible';
    $cid = DB::insert('comments', ['user_id' => $u['id'], 'target_type' => $type, 'target_id' => $id, 'body' => $body, 'status' => $status]);
    recount($type, $id);
    $item = ['id' => $cid, 'body' => $body, 'created_at' => now(), 'mine' => true, 'status' => $status, 'user' => user_public($u)];
    json_out(['ok' => true, 'comment' => $item, 'pending' => $status === 'pending', 'message' => $status === 'pending' ? 'سيظهر تعليقك بعد مراجعته.' : null], 201);
});

$deleteComment = function ($id) {
    $u = api_user();
    $c = DB::one('SELECT * FROM comments WHERE id = ?', [(int)$id]);
    if (!$c) json_error('not_found', 404);
    if ((int)$c['user_id'] !== (int)$u['id'] && !has_role($u, ['admin', 'moderator'])) json_error('forbidden', 403);
    DB::q('DELETE FROM comments WHERE id = ?', [$c['id']]);
    recount($c['target_type'], (int)$c['target_id']);
    json_out(['ok' => true]);
};
$router->delete('/api/comments/{id}', $deleteComment);
$router->post('/api/comments/{id}/delete', $deleteComment);

$router->post('/api/report', function () {
    $u = api_user();
    if (!rate_limit('rep:' . $u['id'], 30, 3600)) json_error('rate_limited', 429);
    $type = (string)in('type', '');
    $id = (int)in('id', 0);
    $reason = (string)in('reason', '');
    if (!in_array($type, ['comment', 'user', 'video', 'article'], true) || $id <= 0) json_error('invalid_target', 422);
    if (!isset(report_reasons()[$reason])) json_error('اختر سبب الإبلاغ.', 422);
    $exists = match ($type) {
        'comment' => DB::val('SELECT id FROM comments WHERE id = ?', [$id]),
        'user' => DB::val('SELECT id FROM users WHERE id = ?', [$id]),
        'video' => DB::val('SELECT id FROM videos WHERE id = ?', [$id]),
        'article' => DB::val('SELECT id FROM articles WHERE id = ?', [$id]),
    };
    if (!$exists) json_error('not_found', 404);
    $already = DB::val("SELECT id FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ? AND status = 'open'", [$u['id'], $type, $id]);
    if (!$already) {
        DB::insert('reports', ['reporter_id' => $u['id'], 'target_type' => $type, 'target_id' => $id, 'reason' => $reason, 'details' => mb_substr((string)in('details', ''), 0, 500) ?: null]);
    }
    // Auto-hide a comment once enough distinct users report it, until a moderator reviews it.
    if ($type === 'comment') {
        $n = (int)DB::val("SELECT COUNT(DISTINCT reporter_id) FROM reports WHERE target_type = 'comment' AND target_id = ? AND status = 'open'", [$id]);
        if ($n >= (int)setting('report_autohide_threshold', '3')) {
            $c = DB::one('SELECT target_type, target_id FROM comments WHERE id = ?', [$id]);
            DB::q("UPDATE comments SET status = 'hidden' WHERE id = ?", [$id]);
            if ($c) recount($c['target_type'], (int)$c['target_id']);
        }
    }
    json_out(['ok' => true, 'message' => 'شكراً لك. سيراجع فريق الإشراف البلاغ خلال 24 ساعة.']);
});

$router->post('/api/block', function () {
    $u = api_user();
    $bid = (int)in('user_id', 0);
    if ($bid <= 0 || $bid === (int)$u['id']) json_error('invalid_user', 422);
    if (!DB::val('SELECT id FROM users WHERE id = ?', [$bid])) json_error('not_found', 404);
    $exists = DB::val('SELECT 1 FROM blocked_users WHERE user_id = ? AND blocked_id = ?', [$u['id'], $bid]);
    $want = in('blocked');
    $block = $want === null ? !$exists : filter_var($want, FILTER_VALIDATE_BOOLEAN);
    if ($block && !$exists) DB::q('INSERT IGNORE INTO blocked_users (user_id, blocked_id) VALUES (?,?)', [$u['id'], $bid]);
    if (!$block && $exists) DB::q('DELETE FROM blocked_users WHERE user_id = ? AND blocked_id = ?', [$u['id'], $bid]);
    json_out(['ok' => true, 'blocked' => $block, 'message' => $block ? 'تم الحظر. لن ترى تعليقات هذا المستخدم ولن يرى تعليقاتك.' : 'تم إلغاء الحظر.']);
});

$router->get('/api/users/{username}', function ($username) {
    $u = DB::one("SELECT * FROM users WHERE username = ? AND status = 'active'", [$username]);
    if (!$u) json_error('not_found', 404);
    $me = current_user();
    $blocked = $me ? (bool)DB::val('SELECT 1 FROM blocked_users WHERE user_id = ? AND blocked_id = ?', [$me['id'], $u['id']]) : false;
    json_out(['ok' => true, 'user' => user_public($u) + ['bio' => $u['bio'], 'governorate' => $u['governorate'], 'blocked' => $blocked]]);
});

/* ---------- push devices ---------- */

$router->post('/api/devices', function () {
    ensure_push_schema();
    $token = (string)in('token', '');
    $platform = in_array(in('platform'), ['ios', 'android'], true) ? in('platform') : null;
    if (strlen($token) < 20 || strlen($token) > 255 || !$platform) json_error('invalid_device', 422);
    if (!rate_limit('dev:' . client_ip(), 60, 3600)) json_error('rate_limited', 429);
    $u = current_user();
    DB::q('INSERT INTO device_tokens (user_id, token, platform, lang) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform), lang = VALUES(lang), updated_at = NOW()',
        [$u['id'] ?? null, $token, $platform, mb_substr((string)in('lang', 'ar'), 0, 5)]);
    json_out(['ok' => true]);
});

$router->post('/api/devices/remove', function () {
    ensure_push_schema();
    DB::q('DELETE FROM device_tokens WHERE token = ?', [(string)in('token', '')]);
    json_out(['ok' => true]);
});
