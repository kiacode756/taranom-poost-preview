<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$card = file_get_contents($root . '/app/views/partials/product-card.php');
$css = file_get_contents($root . '/assets/css/app.css');
$checks = [
    'out of stock product receives a visible badge on its image card' => str_contains($card, "(int)(\$product['stock']??0)<1") && str_contains($card, 'product-stock-badge') && str_contains($card, 'ناموجود'),
    'out of stock badge is visibly styled and not dependent on hover' => str_contains($css, '.product-stock-badge{position:absolute') && str_contains($css, 'background:#a83f36'),
    'add button remains unavailable when stock is zero' => str_contains($card, "if((int)\$product['stock']>0)"),
];
$failed = 0;
foreach ($checks as $label => $ok) { echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL; if (!$ok) $failed++; }
echo count($checks) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
