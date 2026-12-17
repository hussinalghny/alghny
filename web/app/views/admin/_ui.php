<?php
function st_badge(string $s): string
{
    $l = status_labels() + ['visible' => 'ظاهر', 'pending' => 'بانتظار المراجعة', 'hidden' => 'مخفي', 'open' => 'مفتوح', 'resolved' => 'تمت المعالجة', 'dismissed' => 'متجاهل', 'active' => 'نشط', 'banned' => 'موقوف'];
    return '<span class="st st-' . e($s) . '">' . e($l[$s] ?? $s) . '</span>';
}
function del_btn(string $action, string $label = 'حذف', string $confirm = 'تأكيد الحذف؟'): string
{
    return '<form method="post" action="' . e(base_url($action)) . '" onsubmit="return confirm(\'' . e($confirm) . '\')" class="inl">' . csrf_field() . '<button class="ab">' . e($label) . '</button></form>';
}
function act_btn(string $action, array $fields, string $label, bool $primary = false, ?string $confirm = null): string
{
    $h = '<form method="post" action="' . e(base_url($action)) . '" class="inl"' . ($confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button class="ab' . ($primary ? ' k' : '') . '">' . e($label) . '</button></form>';
}
function dt_local(?string $v): string
{
    return $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
}
