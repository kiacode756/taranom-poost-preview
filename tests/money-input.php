<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/helpers.php';
$cases = [
    '1250000' => 1250000,
    '1,250,000' => 1250000,
    '۱٬۲۵۰٬۰۰۰' => 1250000,
    '1 250 000' => 1250000,
    '۱,۲۵۰,۰۰۰' => 1250000,
    '٠,٩٩٠,٠٠٠' => 990000,
    '000' => 0,
    '' => null,
    '1.5' => null,
    '12abc' => null,
    '1,2,3' => null,
    str_repeat('9', 16) => null,
];
foreach ($cases as $input => $expected) {
    $actual = parseMoneyInput((string)$input);
    if ($actual !== $expected) {
        fwrite(STDERR, 'FAIL: ' . json_encode($input, JSON_UNESCAPED_UNICODE) . ' expected ' . var_export($expected, true) . ' got ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
}
$icon = uiIcon('shopping-bag');
if (!str_contains($icon, '<svg') || !str_contains($icon, 'viewBox="0 0 24 24"') || uiIcon('not-an-icon') !== '') {
    fwrite(STDERR, "FAIL: SVG icon helper output is invalid." . PHP_EOL);
    exit(1);
}
$formatted = formatIntegerInput('1250000');
if ($formatted !== '1,250,000') {
    fwrite(STDERR, 'FAIL: formatIntegerInput expected 1,250,000 got ' . $formatted . PHP_EOL);
    exit(1);
}

$percentCases = [
    '10' => '10.00',
    '10.5' => '10.50',
    '10.50' => '10.50',
    '۱۰٫۵' => '10.50',
    '10,5' => '10.50',
    '100' => '100.00',
    '0.01' => '0.01',
    '0' => null,
    '100.01' => null,
    '10.555' => null,
    '-5' => null,
];
foreach ($percentCases as $input => $expected) {
    $actual = parsePercentInput((string)$input);
    if ($actual !== $expected) {
        fwrite(STDERR, 'FAIL: percentage ' . json_encode($input, JSON_UNESCAPED_UNICODE) . ' expected ' . var_export($expected, true) . ' got ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
}
$decimalDiscount = calculateCouponDiscount(['discount_type' => 'percent', 'discount_value' => '10.50'], 125000);
if ($decimalDiscount !== 13125) {
    fwrite(STDERR, 'FAIL: 10.5 percent of 125000 should be 13125, got ' . $decimalDiscount . PHP_EOL);
    exit(1);
}
$fixedDiscount = calculateCouponDiscount(['discount_type' => 'fixed', 'discount_value' => '150000.00'], 125000);
if ($fixedDiscount !== 125000) {
    fwrite(STDERR, 'FAIL: fixed coupon discount must be capped at the cart subtotal.' . PHP_EOL);
    exit(1);
}
$brandSvg = brandMarkSvg('test-brand-mark');
if (!str_contains($brandSvg, '<svg') || !str_contains($brandSvg, 'test-brand-mark') || !str_contains($brandSvg, 'currentColor')) {
    fwrite(STDERR, "FAIL: inline brand SVG output is invalid." . PHP_EOL);
    exit(1);
}

echo "Money, percent, brand SVG and icon tests passed (" . count($cases) . " amount cases, " . count($percentCases) . " percentage cases)." . PHP_EOL;
