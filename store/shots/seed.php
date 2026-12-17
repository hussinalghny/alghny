<?php
// Builds a demo database for App Store screenshots (CI only). Usage: php seed.php <web_dir> <app_url>
$web = rtrim($argv[1], '/');
$url = rtrim($argv[2], '/');
$db = ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'clubiraqi_shots', 'user' => getenv('SHOTS_DB_USER') ?: 'root', 'pass' => getenv('SHOTS_DB_PASS') !== false ? getenv('SHOTS_DB_PASS') : 'root'];
$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS {$db['name']}; CREATE DATABASE {$db['name']} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; USE {$db['name']}");
$pdo->exec("SET time_zone = '+03:00'");
$sql = preg_replace('~^--.*$~m', '', file_get_contents("$web/install/schema.sql"));
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $s) $pdo->exec($s);

$d = (require "$web/install/defaults.php")('Club Iraqi', 'info@clubiraqi.online');
$st = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
foreach ($d['settings'] as $k => $v) $st->execute([$k, $v]);
$st = $pdo->prepare('INSERT INTO pages (slug, title, body) VALUES (?,?,?)');
foreach ($d['pages'] as $slug => [$t, $b]) $st->execute([$slug, $t, $b]);
$st = $pdo->prepare('INSERT INTO categories (name, slug, sort) VALUES (?,?,?)');
foreach ($d['categories'] as $i => $c) $st->execute([$c, 'cat-' . ($i + 1), $i]);

$users = [['فريق التحرير', 'editor', 'admin'], ['زينب علي', 'zainab', 'user'], ['مصطفى كريم', 'mustafa', 'user'], ['نور حسين', 'noor', 'user'], ['حيدر جاسم', 'haider', 'user']];
$st = $pdo->prepare("INSERT INTO users (name, username, email, password_hash, role, terms_accepted_at) VALUES (?,?,?,?,?,NOW())");
foreach ($users as [$n, $u, $r]) $st->execute([$n, $u, "$u@example.com", password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT), $r]);

$m = 'uploads/shots/';
$programs = [
    ['جولة في بغداد', 'نتجوّل في أحياء بغداد القديمة ونلتقي بأهلها، من الكاظمية إلى الأعظمية والكرادة.', 'p1', 'فريق المنصة'],
    ['حكايات دجلة', 'سلسلة وثائقية عن المدن التي تعيش على ضفاف دجلة، من الموصل إلى البصرة.', 'p2', 'فريق المنصة'],
    ['مطبخ عراقي', 'أكلات البيت العراقي خطوة بخطوة، من الدولمة إلى الكبة والمسكوف.', 'p3', 'فريق المنصة'],
    ['حوار المساء', 'لقاءات مع شباب عراقيين يصنعون فرقاً في مجالاتهم.', 'p4', 'فريق المنصة'],
];
$st = $pdo->prepare("INSERT INTO programs (title, slug, description, cover, host_name, category_id, status, sort) VALUES (?,?,?,?,?,?, 'published', ?)");
foreach ($programs as $i => [$t, $desc, $c, $h]) $st->execute([$t, "prog-$i", $desc, "$m$c.jpg", $h, 2, $i]);

$long = [
    ['ليالي دجلة: حكايات النهر من الموصل إلى البصرة', 2, 1, 'v1', 1460, 1],
    ['سوق الصفافير: صوت النحاس في قلب بغداد', 1, 1, 'v2', 1080, 0],
    ['شارع الرشيد بين الأمس واليوم', 1, 2, 'v3', 1260, 0],
    ['الدولمة العراقية كما تطبخها أمي', 3, 1, 'v4', 840, 0],
    ['حوار مع مصممة عراقية شابة', 4, 1, 'v5', 1720, 0],
    ['شارع المتنبي صباح الجمعة', 1, 3, 'v6', 1140, 0],
];
$shorts = [
    ['الأهوار عند الفجر', 's1', 'مشهد هادئ من أهوار الجبايش قبل شروق الشمس.'],
    ['أكلة السمك المسكوف', 's2', 'كيف يُشوى المسكوف على الحطب بالطريقة البغدادية.'],
    ['مقام عراقي في مقهى قديم', 's3', 'دقيقة من المقام العراقي في مقهى الشابندر.'],
    ['شاي العصر على دجلة', 's4', 'استكان شاي وغروب على ضفة النهر.'],
    ['كتب المتنبي', 's5', 'جولة سريعة بين بسطات الكتب.'],
    ['نخيل البصرة', 's6', 'بساتين النخيل في أبي الخصيب.'],
];
$st = $pdo->prepare("INSERT INTO videos (title, slug, description, format, source, file, thumbnail, duration, program_id, episode, category_id, status, featured, views, likes_count, comments_count, author_id, published_at)
 VALUES (?,?,?,?,?,?,?,?,?,?,?, 'published', ?,?,?,?,1, DATE_SUB(NOW(), INTERVAL ? HOUR))");
$h = 1;
foreach ($long as $i => [$t, $p, $ep, $img, $dur, $feat]) {
    $st->execute([$t, "long-$i", 'حلقة جديدة من برامج Club Iraqi.', 'long', 'upload', "{$m}s1.webm", "$m$img.jpg", $dur, $p, $ep, 2, $feat, 8000 + $i * 1300, 900 + $i * 70, 40 + $i * 9, $h += 5]);
}
foreach ($shorts as $i => [$t, $img, $desc]) {
    $st->execute([$t, "short-$i", $desc, 'short', 'upload', "$m$img.webm", "$m$img.jpg", 30, $i < 2 ? 2 : null, null, 2, 0, 20000 + $i * 3100, 12400 - $i * 1300, 318 - $i * 40, $h += 2]);
}

$articles = [
    ['لماذا نحب المقاهي القديمة في بغداد؟', 'a1', 'علي حسن', "في كل حيّ بغدادي مقهى يعرفه الجميع. هناك تُقرأ الصحف بصوت عالٍ، وتُلعب الدومينو، وتُحكى أخبار المدينة قبل أن تصل إلى الشاشات.\n\nالمقهى عندنا ليس مكاناً لشرب الشاي فقط، بل ذاكرة مشتركة يتوارثها الآباء والأبناء.\n\n## مقهى الشابندر\nعلى زاوية شارع المتنبي يقف مقهى الشابندر منذ أكثر من مئة عام، وما زال يجمع الأدباء والطلاب كل جمعة."],
    ['خمسة أماكن تستحق الزيارة في البصرة', 'a2', 'سارة محمد', "البصرة مدينة الماء والنخيل. في هذا المقال نأخذك إلى خمسة أماكن تستحق الزيارة.\n\n## كورنيش شط العرب\nأجمل وقت لزيارته عند الغروب."],
    ['كيف تبدأ مشروعك الصغير في العراق؟', 'a3', 'حيدر جاسم', "خطوات عملية لمن يريد أن يبدأ مشروعاً صغيراً.\n\n## ابدأ بفكرة بسيطة\nلا تنتظر الفكرة المثالية."],
    ['المقام العراقي: فنّ يحفظ ذاكرة المدن', 'a4', 'نور حسين', "المقام العراقي واحد من أقدم الفنون الغنائية في المنطقة."],
    ['دليلك لقراءة كتاب في الشهر', 'a5', 'مصطفى كريم', "عادة القراءة تبدأ بصفحات قليلة كل يوم."],
];
$st = $pdo->prepare("INSERT INTO articles (title, slug, excerpt, body, cover, author_name, category_id, status, featured, views, likes_count, comments_count, author_id, published_at)
 VALUES (?,?,?,?,?,?,?, 'published', ?,?,?,?,1, DATE_SUB(NOW(), INTERVAL ? HOUR))");
foreach ($articles as $i => [$t, $img, $by, $body]) {
    $st->execute([$t, "article-$i", mb_substr(strtok($body, "\n"), 0, 140), $body, "$m$img.jpg", $by, 3, $i === 0 ? 1 : 0, 5000 + $i * 900, 842 - $i * 120, 57 - $i * 8, 3 + $i * 6]);
}

$c = $pdo->prepare("INSERT INTO comments (user_id, target_type, target_id, body, created_at) VALUES (?,?,?,?, DATE_SUB(NOW(), INTERVAL ? MINUTE))");
foreach ([[2, 'منظر الأهوار الصبح يجنن 😍', 5], [3, 'ننتظر الحلقة الجاية من البرنامج', 12], [4, 'أحلى شي بالمنصة المقاطع القصيرة', 30], [5, 'تصوير وإخراج رائع، عاشت إيدكم', 55]] as [$u, $b, $min]) {
    $c->execute([$u, 'video', 7, $b, $min]);
    $c->execute([$u, 'video', 1, $b, $min]);
    $c->execute([$u, 'article', 1, $b, $min]);
}

@mkdir("$web/$m", 0775, true);
foreach (glob(__DIR__ . '/media/*') as $f) copy($f, "$web/$m" . basename($f));

$cfg = "<?php\nreturn " . var_export(['app_url' => $url, 'app_key' => bin2hex(random_bytes(32)), 'debug' => false, 'db' => $db], true) . ";\n";
file_put_contents("$web/config/config.php", $cfg);
@mkdir("$web/storage", 0775, true);
file_put_contents("$web/storage/installed.lock", date('c'));
file_put_contents("$web/storage/version.txt", 'shots');
echo "seeded\n";
