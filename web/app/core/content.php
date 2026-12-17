<?php
declare(strict_types=1);
/* Content queries and JSON serializers shared by the API and the website. */

function user_public(?array $u): ?array
{
    if (!$u) return null;
    return [
        'id' => (int)$u['id'],
        'name' => $u['name'],
        'username' => $u['username'],
        'avatar' => media_url($u['avatar'] ?? null),
        'verified' => (bool)($u['verified'] ?? false),
        'role' => in_array($u['role'] ?? 'user', staff_roles(), true) ? 'staff' : 'user',
    ];
}

function user_private(array $u): array
{
    return user_public($u) + [
        'email' => $u['email'],
        'bio' => $u['bio'],
        'governorate' => $u['governorate'],
        'is_staff' => in_array($u['role'], staff_roles(), true),
        'created_at' => $u['created_at'],
    ];
}

function viewer_flags(string $type, array $ids): array
{
    $u = current_user();
    $out = ['liked' => [], 'saved' => []];
    if (!$u || !$ids) return $out;
    $ph = implode(',', array_fill(0, count($ids), '?'));
    foreach (['likes' => 'liked', 'bookmarks' => 'saved'] as $tbl => $key) {
        $rows = DB::all("SELECT target_id FROM `$tbl` WHERE user_id = ? AND target_type = ? AND target_id IN ($ph)", array_merge([$u['id'], $type], $ids));
        $out[$key] = array_flip(array_map('intval', array_column($rows, 'target_id')));
    }
    return $out;
}

const VIDEO_COLS = 'v.id, v.title, v.slug, v.description, v.format, v.source, v.file, v.url, v.thumbnail, v.duration, v.program_id, v.episode, v.category_id, v.status, v.featured, v.comments_enabled, v.views, v.likes_count, v.comments_count, v.published_at, v.created_at, p.title AS program_title, p.slug AS program_slug, c.name AS category_name';

function video_query(string $where = '1', string $order = 'v.published_at DESC, v.id DESC', int $limit = 20, int $offset = 0, array $params = []): array
{
    $pub = str_replace('status', 'v.status', str_replace('published_at', 'v.published_at', PUB));
    return DB::all('SELECT ' . VIDEO_COLS . " FROM videos v LEFT JOIN programs p ON p.id = v.program_id LEFT JOIN categories c ON c.id = v.category_id WHERE $pub AND ($where) ORDER BY $order LIMIT $limit OFFSET $offset", $params);
}

function video_out(array $v, array $flags = []): array
{
    $id = (int)$v['id'];
    return [
        'id' => $id,
        'type' => 'video',
        'title' => $v['title'],
        'slug' => $v['slug'],
        'description' => $v['description'],
        'format' => $v['format'],
        'video_url' => $v['source'] === 'url' ? $v['url'] : media_url($v['file']),
        'thumbnail' => media_url($v['thumbnail']),
        'duration' => (int)$v['duration'],
        'program' => $v['program_id'] ? ['id' => (int)$v['program_id'], 'title' => $v['program_title'], 'slug' => $v['program_slug']] : null,
        'episode' => $v['episode'] !== null ? (int)$v['episode'] : null,
        'category' => $v['category_name'],
        'views' => (int)$v['views'],
        'likes' => (int)$v['likes_count'],
        'comments' => (int)$v['comments_count'],
        'comments_enabled' => (bool)$v['comments_enabled'],
        'liked' => isset($flags['liked'][$id]),
        'saved' => isset($flags['saved'][$id]),
        'published_at' => $v['published_at'],
        'share_url' => base_url('v/' . $v['slug']),
    ];
}

function videos_out(array $rows): array
{
    $flags = viewer_flags('video', array_map(fn($r) => (int)$r['id'], $rows));
    return array_map(fn($r) => video_out($r, $flags), $rows);
}

const ARTICLE_COLS = 'a.id, a.title, a.slug, a.excerpt, a.body, a.cover, a.category_id, a.featured, a.comments_enabled, a.views, a.likes_count, a.comments_count, a.published_at, c.name AS category_name, u.name AS author_name';

function article_query(string $where = '1', string $order = 'a.published_at DESC, a.id DESC', int $limit = 20, int $offset = 0, array $params = []): array
{
    $pub = str_replace('status', 'a.status', str_replace('published_at', 'a.published_at', PUB));
    return DB::all('SELECT ' . ARTICLE_COLS . " FROM articles a LEFT JOIN categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id WHERE $pub AND ($where) ORDER BY $order LIMIT $limit OFFSET $offset", $params);
}

function reading_minutes(string $body): int
{
    return max(1, (int)ceil(count(preg_split('~\s+~u', strip_tags($body))) / 200));
}

function article_out(array $a, array $flags = [], bool $full = false): array
{
    $id = (int)$a['id'];
    $o = [
        'id' => $id,
        'type' => 'article',
        'title' => $a['title'],
        'slug' => $a['slug'],
        'excerpt' => $a['excerpt'] ?: mb_substr(trim(preg_replace('~\s+~u', ' ', preg_replace('~[#*\[\]()]~u', '', $a['body']))), 0, 160),
        'cover' => media_url($a['cover']),
        'category' => $a['category_name'],
        'author' => $a['author_name'],
        'reading_minutes' => reading_minutes($a['body']),
        'views' => (int)$a['views'],
        'likes' => (int)$a['likes_count'],
        'comments' => (int)$a['comments_count'],
        'comments_enabled' => (bool)$a['comments_enabled'],
        'liked' => isset($flags['liked'][$id]),
        'saved' => isset($flags['saved'][$id]),
        'published_at' => $a['published_at'],
        'share_url' => base_url('a/' . $a['slug']),
    ];
    if ($full) {
        $o['body'] = $a['body'];
        $o['body_html'] = md_lite($a['body']);
    }
    return $o;
}

function articles_out(array $rows, bool $full = false): array
{
    $flags = viewer_flags('article', array_map(fn($r) => (int)$r['id'], $rows));
    return array_map(fn($r) => article_out($r, $flags, $full), $rows);
}

function program_out(array $p): array
{
    return [
        'id' => (int)$p['id'],
        'type' => 'program',
        'title' => $p['title'],
        'slug' => $p['slug'],
        'description' => $p['description'],
        'cover' => media_url($p['cover']),
        'host' => $p['host_name'],
        'category' => $p['category_name'] ?? null,
        'episodes' => (int)($p['episodes'] ?? 0),
        'share_url' => base_url('p/' . $p['slug']),
    ];
}

function programs_query(string $where = '1', array $params = [], int $limit = 50): array
{
    $vpub = str_replace('status', 'v.status', str_replace('published_at', 'v.published_at', PUB));
    return DB::all("SELECT p.*, c.name AS category_name,
        (SELECT COUNT(*) FROM videos v WHERE v.program_id = p.id AND $vpub) AS episodes
        FROM programs p LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published' AND ($where) ORDER BY p.sort ASC, p.id DESC LIMIT $limit", $params);
}

/** Comments visible to the viewer (hides users the viewer blocked). */
function comments_for(string $type, int $id, int $limit, int $beforeId = 0): array
{
    $u = current_user();
    $params = [$type, $id];
    $where = "c.target_type = ? AND c.target_id = ? AND c.status = 'visible' AND u.status = 'active'";
    if ($beforeId > 0) {
        $where .= ' AND c.id < ?';
        $params[] = $beforeId;
    }
    if ($u) {
        $where .= ' AND c.user_id NOT IN (SELECT blocked_id FROM blocked_users WHERE user_id = ?) AND c.user_id NOT IN (SELECT user_id FROM blocked_users WHERE blocked_id = ?)';
        $params[] = $u['id'];
        $params[] = $u['id'];
    }
    $rows = DB::all("SELECT c.id, c.body, c.created_at, c.user_id, u.name, u.username, u.avatar, u.verified, u.role
        FROM comments c JOIN users u ON u.id = c.user_id WHERE $where ORDER BY c.id DESC LIMIT $limit", $params);
    return array_map(fn($r) => [
        'id' => (int)$r['id'],
        'body' => $r['body'],
        'created_at' => $r['created_at'],
        'mine' => $u && (int)$u['id'] === (int)$r['user_id'],
        'user' => user_public(['id' => $r['user_id'], 'name' => $r['name'], 'username' => $r['username'], 'avatar' => $r['avatar'], 'verified' => $r['verified'], 'role' => $r['role']]),
    ], $rows);
}

function target_exists(string $type, int $id): ?array
{
    if ($type === 'video') {
        return DB::one('SELECT id, comments_enabled FROM videos WHERE id = ? AND ' . PUB, [$id]);
    }
    if ($type === 'article') {
        return DB::one('SELECT id, comments_enabled FROM articles WHERE id = ? AND ' . PUB, [$id]);
    }
    return null;
}

/** Permanently delete a user and recount the content they interacted with. */
function delete_user_account(int $uid): void
{
    $u = DB::one('SELECT avatar FROM users WHERE id = ?', [$uid]);
    $touched = DB::all("SELECT DISTINCT target_type, target_id FROM likes WHERE user_id = ? UNION SELECT DISTINCT target_type, target_id FROM comments WHERE user_id = ?", [$uid, $uid]);
    DB::q('UPDATE reports SET reporter_id = NULL WHERE reporter_id = ?', [$uid]);
    DB::q('DELETE FROM users WHERE id = ?', [$uid]);
    foreach ($touched as $t) recount($t['target_type'], (int)$t['target_id']);
    if ($u) delete_media($u['avatar']);
}

function page_out(string $slug): ?array
{
    $p = DB::one('SELECT slug, title, body, updated_at FROM pages WHERE slug = ?', [$slug]);
    if (!$p) return null;
    return ['slug' => $p['slug'], 'title' => $p['title'], 'body' => $p['body'], 'body_html' => md_lite($p['body']), 'updated_at' => $p['updated_at'], 'url' => base_url('page/' . $p['slug'])];
}
