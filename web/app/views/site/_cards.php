<?php
function avatar_html(array $u, int $size = 40): string
{
    $src = media_url($u['avatar'] ?? null);
    $ini = mb_substr(trim((string)($u['name'] ?? '?')), 0, 1);
    return $src
        ? '<span class="av" style="width:' . $size . 'px;height:' . $size . 'px"><img src="' . e($src) . '" alt="" loading="lazy"></span>'
        : '<span class="av" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .42) . 'px">' . e($ini) . '</span>';
}

function vcard(array $v): string
{
    $thumb = $v['thumbnail'] ? '<img src="' . e($v['thumbnail']) . '" alt="" loading="lazy">' : '';
    $dur = $v['duration'] ? '<span class="dur">' . e(fmt_duration($v['duration'])) . '</span>' : '';
    $meta = $v['program'] ? e($v['program']['title']) . ($v['episode'] ? ' · الحلقة ' . (int)$v['episode'] : '') : e($v['category'] ?? '');
    return '<a class="vc" href="' . e(base_url('v/' . $v['slug'])) . '"><span class="th' . ($thumb ? '' : ' ph') . '">' . $thumb . $dur . '</span><b>' . e($v['title']) . '</b><span class="mt">' . $meta . ($meta ? ' · ' : '') . fmt_num($v['views']) . ' مشاهدة</span></a>';
}

function scard(array $v): string
{
    $thumb = $v['thumbnail'] ? '<img src="' . e($v['thumbnail']) . '" alt="" loading="lazy">' : '';
    return '<a class="sc" href="' . e(base_url('v/' . $v['slug'])) . '"><span class="th' . ($thumb ? '' : ' ph') . '">' . $thumb . '<b>' . e($v['title']) . '</b></span></a>';
}

function acard(array $a, bool $big = false): string
{
    $img = $a['cover'] ? '<img src="' . e($a['cover']) . '" alt="" loading="lazy">' : '';
    return '<a class="ac' . ($big ? ' big' : '') . '" href="' . e(base_url('a/' . $a['slug'])) . '"><span class="th' . ($img ? '' : ' ph') . '">' . $img . '</span><span class="tx"><span class="mt">' . e($a['category'] ?? '') . '</span><b>' . e($a['title']) . '</b><span class="ex">' . e($a['excerpt']) . '</span><span class="mt">' . e(time_ago($a['published_at'])) . ' · ' . (int)$a['reading_minutes'] . ' د قراءة</span></span></a>';
}

function pcard(array $p): string
{
    $img = $p['cover'] ? '<img src="' . e($p['cover']) . '" alt="" loading="lazy">' : '<span class="pt">' . e($p['title']) . '</span>';
    return '<a class="pc" href="' . e(base_url('p/' . $p['slug'])) . '"><span class="th' . ($p['cover'] ? '' : ' ph') . '">' . $img . '</span><b>' . e($p['title']) . '</b><span class="mt">' . (int)$p['episodes'] . ' حلقة' . ($p['host'] ? ' · ' . e($p['host']) : '') . '</span></a>';
}

function empty_state(string $msg): string
{
    return '<div class="empty">' . e($msg) . '</div>';
}

const APP_STORE_DEFAULT = 'https://apps.apple.com/app/id6848821407';
const PLAY_STORE_DEFAULT = 'https://play.google.com/store/apps/details?id=iq.clubiraqi.app';
const APK_FALLBACK = 'https://github.com/hussinalghny/alghny/releases/latest/download/ClubIraqi.apk';

function app_store_url(): string
{
    return setting('app_store_url', '') ?: APP_STORE_DEFAULT;
}

function app_store_id(): ?string
{
    return preg_match('~/id(\d+)~', app_store_url(), $m) ? $m[1] : null;
}

function store_buttons(string $cls = ''): string
{
    $ios = app_store_url();
    $and = setting('play_store_url', '') ?: PLAY_STORE_DEFAULT;
    $apk = setting('apk_url', '') ?: (is_file(ROOT . '/downloads/ClubIraqi.apk') ? base_url('downloads/ClubIraqi.apk') : APK_FALLBACK);
    $apple = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.4 12.6c0-2.6 2.1-3.8 2.2-3.9-1.2-1.8-3.1-2-3.7-2-1.6-.2-3.1.9-3.9.9-.8 0-2-.9-3.4-.9-1.7 0-3.3 1-4.2 2.6-1.8 3.1-.5 7.7 1.3 10.2.8 1.2 1.8 2.6 3.1 2.6 1.3-.1 1.7-.8 3.3-.8 1.5 0 1.9.8 3.3.8 1.4 0 2.2-1.2 3-2.5.9-1.4 1.3-2.8 1.3-2.8s-2.5-1-2.3-4.2zM13.9 4.9c.7-.9 1.2-2 1-3.2-1 .1-2.3.7-3 1.6-.7.8-1.2 2-1.1 3.1 1.2.1 2.3-.6 3.1-1.5z"/></svg>';
    $play = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 2.5v19l10.2-9.5zM15.6 13.3l2.6 2.4-11.8 6.5zM15.6 10.7 6.4 1.8l11.8 6.5zM19.6 9.1l2.6 1.4c.8.5.8 1.6 0 2.1l-2.6 1.4-2.9-2.5z"/></svg>';
    $h = '<div class="stores ' . e($cls) . '">';
    $h .= '<a class="store" href="' . e($ios) . '" target="_blank" rel="noopener">' . $apple . '<span><small>حمّله من</small>App Store</span></a>';
    $h .= '<a class="store" href="' . e($and) . '" target="_blank" rel="noopener">' . $play . '<span><small>متوفر على</small>Google Play</span></a>';
    $droid = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.6 9.48l1.84-3.18a.38.38 0 0 0-.66-.38l-1.86 3.22a11.4 11.4 0 0 0-9.84 0L5.22 5.92a.38.38 0 0 0-.66.38L6.4 9.48A10.8 10.8 0 0 0 1 18h22a10.8 10.8 0 0 0-5.4-8.52zM7 15.25a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5zm10 0a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5z"/></svg>';
    $h .= '<a class="store apk" href="' . e($apk) . '" rel="noopener" download>' . $droid . '<span><small>تحميل مباشر</small><i class="lg">Android </i>APK</span></a>';
    return $h . '</div>';
}

function app_badges(): string
{
    return '<section class="apps"><div><h2>حمّل تطبيق Club Iraqi</h2><p>فيديوهات وبرامج ومقالات عراقية، وإشعارات بكل جديد.</p></div>' . store_buttons() . '</section>';
}

function pager(int $page, bool $more, string $path): string
{
    $sep = str_contains($path, '?') ? '&' : '?';
    $h = '<nav class="pager">';
    if ($page > 1) $h .= '<a class="btn ghost" href="' . e(base_url($path . $sep . 'page=' . ($page - 1))) . '">→ السابق</a>';
    if ($more) $h .= '<a class="btn ghost" href="' . e(base_url($path . $sep . 'page=' . ($page + 1))) . '">التالي ←</a>';
    return $h . '</nav>';
}

function icon(string $n): string
{
    $p = [
        'heart' => 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z',
        'comment' => 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z',
        'bookmark' => 'M19 21l-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z',
        'share' => 'M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8 M16 6l-4-4-4 4 M12 2v13',
        'flag' => 'M4 22V4 M4 4h13l-2 4 2 4H4',
        'more' => 'M5 12h.01 M12 12h.01 M19 12h.01',
        'play' => 'M7 4v16l13-8z',
    ][$n] ?? '';
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $p . '"/></svg>';
}
