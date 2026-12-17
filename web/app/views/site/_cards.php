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

function app_badges(): string
{
    $ios = setting('app_store_url', '');
    $and = setting('play_store_url', '');
    if (!$ios && !$and) return '';
    return '<section class="apps"><h2>حمّل التطبيق</h2><div>' . ($ios ? '<a class="btn" href="' . e($ios) . '"> App Store</a>' : '') . ($and ? '<a class="btn" href="' . e($and) . '">▶ Google Play</a>' : '') . '</div></section>';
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
