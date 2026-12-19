<?php
declare(strict_types=1);

/*
 * Import a video from a YouTube / Instagram link: yt-dlp fetches the title, description, thumbnail
 * and the video itself in a background shell job; the admin then picks the program and saves.
 *
 * Tools live in storage/bin (never web-served): yt-dlp (standalone), ffmpeg (to merge 1080p) and
 * deno (JS runtime yt-dlp needs for YouTube). They are fetched from GitHub by "تجهيز الأداة".
 * Jobs live in storage/imports/<id>/ and are cleaned after a day.
 */

const IMPORT_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'instagram.com', 'www.instagram.com'];

function imp_root(): string { return ROOT . '/storage/imports'; }
function imp_bin(): string { return ROOT . '/storage/bin'; }

function imp_cookies_file(): string { return imp_root() . '/cookies.txt'; }

/** Saves a Netscape cookies.txt (exported from a browser) used for YouTube / Instagram. */
function imp_save_cookies(string $txt): bool
{
    $txt = str_replace("\r", '', trim($txt));
    if ($txt === '' || strlen($txt) > 500000 || !preg_match('~(youtube\.com|instagram\.com|google\.com)\t~', $txt)) return false;
    imp_mkdir(imp_root());
    file_put_contents(imp_cookies_file(), $txt . "\n");
    @chmod(imp_cookies_file(), 0600);
    return true;
}

/** Last ERROR line yt-dlp printed, shortened for the admin. */
function imp_last_error(string $text): string
{
    if (!preg_match_all('~ERROR:\s*(.+)~', $text, $m)) return '';
    $e = trim(end($m[1]));
    $e = preg_replace('~^\[[^\]]+\]\s*[\w-]+:\s*~', '', $e);
    return mb_substr($e, 0, 220);
}

function imp_can_exec(): bool
{
    $off = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    return function_exists('exec') && !in_array('exec', $off, true);
}

function imp_tools(): array
{
    $b = imp_bin();
    foreach (['yt-dlp', 'ffmpeg', 'deno'] as $f) if (is_file("$b/$f") && !is_executable("$b/$f")) @chmod("$b/$f", 0755);
    clearstatcache();
    return [
        'exec' => imp_can_exec(),
        'runner' => imp_runner_alive(),
        'can_run' => imp_can_exec() || imp_runner_alive(),
        'cron' => imp_cron_command(),
        'ytdlp' => is_file("$b/yt-dlp") && is_executable("$b/yt-dlp"),
        'ffmpeg' => is_file("$b/ffmpeg") && is_executable("$b/ffmpeg"),
        'deno' => is_file("$b/deno") && is_executable("$b/deno"),
        'cookies' => is_file(imp_cookies_file()),
        'setup_running' => is_file(imp_root() . '/setup.running') && filemtime(imp_root() . '/setup.running') > time() - 900,
        'setup_log' => is_file(imp_root() . '/setup.log') ? mb_substr((string)file_get_contents(imp_root() . '/setup.log'), -600) : '',
    ];
}

function imp_valid_url(string $u): ?string
{
    $u = trim($u);
    if (!preg_match('~^https://~i', $u) || !filter_var($u, FILTER_VALIDATE_URL) || strlen($u) > 500) return null;
    $host = strtolower((string)parse_url($u, PHP_URL_HOST));
    return in_array($host, IMPORT_HOSTS, true) ? $u : null;
}

function imp_platform(string $u): string
{
    return str_contains(strtolower((string)parse_url($u, PHP_URL_HOST)), 'instagram') ? 'instagram' : 'youtube';
}

/** Cron runner (app/cli/import-runner.sh) ran during the last 3 minutes. */
function imp_runner_alive(): bool
{
    $f = imp_root() . '/runner.beat';
    return is_file($f) && (int)file_get_contents($f) > time() - 180;
}

/** Starts a shell script detached from the request: directly when PHP may run programs, else via the cron runner. */
function imp_spawn(string $scriptFile): void
{
    if (imp_can_exec()) {
        exec('nohup sh ' . escapeshellarg($scriptFile) . ' > /dev/null 2>&1 &');
        return;
    }
    touch($scriptFile . '.queued');
}

function imp_cron_command(): string
{
    return 'sh ' . ROOT . '/app/cli/import-runner.sh';
}

function imp_mkdir(string $d): void
{
    if (!is_dir($d)) mkdir($d, 0700, true);
}

function imp_setup_start(): void
{
    $r = imp_root();
    $b = imp_bin();
    imp_mkdir($r);
    imp_mkdir($b);
    $q = fn($s) => escapeshellarg($s);
    $sh = "set -u\ncd " . $q($b) . "\nexec > " . $q("$r/setup.log") . " 2>&1\ntouch " . $q("$r/setup.running") . "\n"
        . "echo '→ yt-dlp'\n"
        . "curl -fsSL --retry 2 -o yt-dlp.new https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp_linux && chmod 755 yt-dlp.new && mv -f yt-dlp.new yt-dlp && echo '✓ yt-dlp' || echo '✗ yt-dlp'\n"
        . "echo '→ ffmpeg'\n"
        . "curl -fsSL --retry 2 -o ff.tar.xz https://github.com/yt-dlp/FFmpeg-Builds/releases/download/latest/ffmpeg-master-latest-linux64-gpl.tar.xz && tar -xJf ff.tar.xz --wildcards '*/bin/ffmpeg' --strip-components=2 && chmod 755 ffmpeg && echo '✓ ffmpeg' || echo '✗ ffmpeg'\n"
        . "rm -f ff.tar.xz\n"
        . "echo '→ deno'\n"
        . "curl -fsSL --retry 2 -o deno.zip https://github.com/denoland/deno/releases/latest/download/deno-x86_64-unknown-linux-gnu.zip && (unzip -o -q deno.zip || python3 -c \"import zipfile;zipfile.ZipFile('deno.zip').extractall('.')\") && chmod 755 deno && echo '✓ deno' || echo '✗ deno'\n"
        . "rm -f deno.zip\n"
        . "./yt-dlp --version && echo '✓ جاهز'\n"
        . "rm -f " . $q("$r/setup.running") . "\n";
    file_put_contents("$r/setup.sh", $sh);
    touch("$r/setup.running");
    @file_put_contents("$r/setup.log", "…\n");
    imp_spawn("$r/setup.sh");
}

function imp_job_dir(string $id): ?string
{
    if (!preg_match('~^[a-f0-9]{16}$~', $id)) return null;
    $d = imp_root() . '/' . $id;
    return is_dir($d) ? $d : null;
}

function imp_cleanup(): void
{
    foreach (glob(imp_root() . '/*', GLOB_ONLYDIR) ?: [] as $d) {
        if (filemtime($d) > time() - 86400) continue;
        $res = is_file("$d/result.json") ? json_decode((string)file_get_contents("$d/result.json"), true) : null;
        if (is_array($res) && empty($res['saved'])) {
            if (!empty($res['file'])) delete_media($res['file']);
            if (!empty($res['thumb'])) delete_media($res['thumb']);
        }
        foreach (glob("$d/*") ?: [] as $f) @unlink($f);
        @rmdir($d);
    }
}

function imp_start(string $url, int $uid): string
{
    imp_cleanup();
    $id = bin2hex(random_bytes(8));
    $d = imp_root() . '/' . $id;
    imp_mkdir($d);
    $b = imp_bin();
    $t = imp_tools();
    file_put_contents("$d/job.json", json_encode(['url' => $url, 'user' => $uid, 'created' => time(), 'platform' => imp_platform($url)]));
    $q = fn($s) => escapeshellarg($s);
    $maxMb = max(10, (int)setting('max_video_mb', '500'));
    $fmt = $t['ffmpeg']
        ? 'bv*[vcodec^=avc1][height<=1080]+ba[ext=m4a]/b[ext=mp4][vcodec^=avc1]/bv*[height<=1080]+ba/b[ext=mp4]/b'
        : 'b[ext=mp4][vcodec^=avc1]/b[ext=mp4]/b';
    $common = '--no-playlist --no-warnings --no-cache-dir --socket-timeout 30';
    if (is_file(imp_cookies_file())) $common .= ' --cookies ' . $q("$d/cookies.txt");
    if (is_file(imp_cookies_file())) copy(imp_cookies_file(), "$d/cookies.txt");
    $sh = "export PATH=" . $q($b) . ":\$PATH HOME=" . $q($d) . "\ncd " . $q($d) . "\n"
        . $q("$b/yt-dlp") . " $common -J " . $q($url) . " > meta.json 2> meta.err; echo \$? > meta.code\n"
        . $q("$b/yt-dlp") . " $common -f " . $q($fmt) . ($t['ffmpeg'] ? ' --ffmpeg-location ' . $q("$b/ffmpeg") . ' --merge-output-format mp4' : '')
        . " --max-filesize {$maxMb}M --no-mtime --newline -o 'video.%(ext)s' " . $q($url) . " > dl.log 2>&1; echo \$? > dl.code\n";
    file_put_contents("$d/run.sh", $sh);
    imp_spawn("$d/run.sh");
    return $id;
}

/** Saves a remote image through GD like store_image(). Returns the stored path or null. */
function imp_fetch_image(string $url): ?string
{
    if (!preg_match('~^https://~i', $url)) return null;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => 30, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
    $bin = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($bin) || $code !== 200 || strlen($bin) > 15 * 1024 * 1024) return null;
    $tmp = tempnam(sys_get_temp_dir(), 'thm');
    file_put_contents($tmp, $bin);
    try {
        return store_image(['error' => UPLOAD_ERR_OK, 'size' => strlen($bin), 'tmp_name' => $tmp], 'images', 1600);
    } catch (Throwable) {
        return null;
    } finally {
        @unlink($tmp);
    }
}

function imp_oembed(string $url): array
{
    $ch = curl_init('https://www.youtube.com/oembed?format=json&url=' . rawurlencode($url));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $j = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    return is_array($j) ? $j : [];
}

/** Turns the finished job into result.json (thumbnail stored, video moved into uploads). */
function imp_finalize(string $d): array
{
    $job = json_decode((string)file_get_contents("$d/job.json"), true) ?: [];
    $meta = json_decode((string)@file_get_contents("$d/meta.json"), true);
    $res = ['title' => '', 'description' => '', 'duration' => 0, 'format' => 'long', 'thumb' => null, 'file' => null, 'notes' => [], 'url' => $job['url'] ?? ''];
    $url = $job['url'] ?? '';
    if (is_array($meta)) {
        $title = trim((string)($meta['title'] ?? ''));
        $desc = trim((string)($meta['description'] ?? ''));
        if (($job['platform'] ?? '') === 'instagram' && ($title === '' || preg_match('~^(Video|Post) by ~i', $title))) {
            $first = trim((string)strtok($desc, "\n"));
            if ($first !== '') $title = $first;
        }
        $res['title'] = mb_substr($title, 0, 200);
        $res['description'] = mb_substr($desc, 0, 5000);
        $res['duration'] = (int)round((float)($meta['duration'] ?? 0));
        $w = (int)($meta['width'] ?? 0);
        $h = (int)($meta['height'] ?? 0);
        if (($h > $w && $w > 0) || preg_match('~/(shorts|reel|reels)/~i', $url)) $res['format'] = 'short';
        $thumbs = $meta['thumbnails'] ?? [];
        $tu = (string)($meta['thumbnail'] ?? '');
        if (is_array($thumbs)) {
            usort($thumbs, fn($a, $b) => ((int)($b['preference'] ?? 0) <=> (int)($a['preference'] ?? 0)) ?: (((int)($b['width'] ?? 0)) <=> ((int)($a['width'] ?? 0))));
            foreach ($thumbs as $t) if (!empty($t['url']) && preg_match('~\.jpe?g(\?|$)~i', $t['url'])) { $tu = $t['url']; break; }
        }
        if ($tu !== '') $res['thumb'] = imp_fetch_image($tu);
    } else {
        $err = trim((string)@file_get_contents("$d/meta.err"));
        $res['notes'][] = 'ما انسحبت البيانات من الرابط' . (preg_match('~Sign in|bot|login|cookies~i', $err) ? ': المنصة تطلب تسجيل دخول (أضف ملف الكوكيز بصفحة الاستيراد).' : '.');
        if (($e = imp_last_error($err)) !== '') $res['error'] = $e;
        if (($job['platform'] ?? '') === 'youtube') {
            $o = imp_oembed($url);
            if (!empty($o['title'])) {
                $res['title'] = mb_substr((string)$o['title'], 0, 200);
                if (!empty($o['thumbnail_url'])) $res['thumb'] = imp_fetch_image(str_replace('hqdefault', 'maxresdefault', (string)$o['thumbnail_url'])) ?? imp_fetch_image((string)$o['thumbnail_url']);
                $res['notes'][] = 'جبت العنوان والصورة من يوتيوب، والوصف أضفه بنفسك.';
                if (preg_match('~/shorts/~i', $url)) $res['format'] = 'short';
            }
        }
    }
    $vid = null;
    foreach (['mp4', 'mov', 'm4v', 'webm', 'mkv'] as $ext) if (is_file("$d/video.$ext")) { $vid = "$d/video.$ext"; break; }
    if ($vid && in_array(pathinfo($vid, PATHINFO_EXTENSION), ['mp4', 'mov', 'm4v', 'webm'], true)) {
        $ext = pathinfo($vid, PATHINFO_EXTENSION);
        $name = date('Ym') . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
        $abs = ROOT . '/uploads/videos/' . $name;
        if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0755, true);
        if (rename($vid, $abs)) {
            if ($ext !== 'webm') mp4_faststart($abs);
            $res['file'] = 'uploads/videos/' . $name;
        }
    } else {
        $log = (string)@file_get_contents("$d/dl.log");
        $res['notes'][] = str_contains($log, 'File is larger than max-filesize')
            ? 'الفيديو أكبر من الحد المسموح بالإعدادات، ارفع الملف بنفسك.'
            : (preg_match('~Sign in|bot|login|cookies~i', $log) ? 'ما انحمل الفيديو لأن المنصة تطلب تسجيل دخول. أضف ملف الكوكيز بصفحة الاستيراد وجرّب مرة ثانية.' : 'ما انحمل ملف الفيديو، ارفعه بنفسك من الحقل «ملف الفيديو».');
        if (empty($res['error']) && ($e = imp_last_error($log)) !== '') $res['error'] = $e;
        if ($vid) @unlink($vid);
    }
    foreach (glob("$d/video.*") ?: [] as $f) @unlink($f);
    file_put_contents("$d/result.json", json_encode($res, JSON_UNESCAPED_UNICODE));
    return $res;
}

/** Progress for the import page. */
function imp_status(string $id): array
{
    $d = imp_job_dir($id);
    if (!$d) return ['state' => 'missing'];
    if (is_file("$d/result.json")) return ['state' => 'done'] + (json_decode((string)file_get_contents("$d/result.json"), true) ?: []);
    if (is_file("$d/dl.code")) {
        $lock = fopen("$d/job.lock", 'c');
        if ($lock && flock($lock, LOCK_EX | LOCK_NB)) {
            if (!is_file("$d/result.json")) imp_finalize($d);
            flock($lock, LOCK_UN);
            return ['state' => 'done'] + (json_decode((string)file_get_contents("$d/result.json"), true) ?: []);
        }
        return ['state' => 'processing', 'pct' => 100, 'step' => 'تجهيز الفيديو…'];
    }
    if (!is_file("$d/meta.code")) return ['state' => 'running', 'pct' => 0, 'step' => 'قراءة الرابط…'];
    $meta = json_decode((string)@file_get_contents("$d/meta.json"), true);
    $pct = 0;
    $log = (string)@file_get_contents("$d/dl.log", false, null, max(0, (int)@filesize("$d/dl.log") - 4000));
    if (preg_match_all('~\[download\]\s+([\d.]+)%~', $log, $m)) $pct = (float)end($m[1]);
    $parts = substr_count($log, '[download] Destination:');
    $step = $parts > 1 ? 'تحميل الصوت…' : 'تحميل الفيديو…';
    if (str_contains($log, '[Merger]')) $step = 'دمج الصوت والصورة…';
    return ['state' => 'running', 'pct' => round($pct, 1), 'step' => $step, 'title' => is_array($meta) ? (string)($meta['title'] ?? '') : ''];
}

/** Result of a finished job for the video form, or null. */
function imp_result(string $id): ?array
{
    $d = imp_job_dir($id);
    if (!$d || !is_file("$d/result.json")) return null;
    $r = json_decode((string)file_get_contents("$d/result.json"), true);
    return is_array($r) ? $r : null;
}

function imp_mark_saved(string $id): void
{
    $d = imp_job_dir($id);
    if (!$d || !is_file("$d/result.json")) return;
    $r = json_decode((string)file_get_contents("$d/result.json"), true) ?: [];
    $r['saved'] = true;
    file_put_contents("$d/result.json", json_encode($r, JSON_UNESCAPED_UNICODE));
}
