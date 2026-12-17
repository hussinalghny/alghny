<?php require_once __DIR__ . '/_cards.php'; ?>
<div class="ph-hd"><h1>البرامج</h1></div>
<?= $items ? '<div class="grid g4">' . implode('', array_map('pcard', $items)) . '</div>' : empty_state('لا توجد برامج بعد.') ?>
