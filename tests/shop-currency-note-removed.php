<?php
$root = dirname(__DIR__);
$shop = file_get_contents($root . '/app/views/shop.php');
$checks = [
    'the currency notice is removed from the shop and brand results toolbar' => !str_contains($shop, 'قیمت‌ها به تومان هستند.') && !str_contains($shop, 'قیمت ها به تومان می باشد'),
    'the product count remains visible in the shop toolbar' => str_contains($shop, '<?=number_format($total)?> محصول'),
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
exit($failed ? 1 : 0);
