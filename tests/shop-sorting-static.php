<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$store = file_get_contents($root . '/app/controllers/StoreController.php');
$shop = file_get_contents($root . '/app/views/shop.php');
$checks = [
    'sort input is allow-listed' => str_contains($store, "['newest', 'popular', 'price_asc', 'price_desc']"),
    'price sorting uses the active discounted price and stable tie-breakers' => str_contains($store, '$effectivePrice') && str_contains($store, "'price_asc' => ".'$effectivePrice' . " . ' ASC, p.created_at DESC, p.id DESC'") && str_contains($store, "'price_desc' => ".'$effectivePrice' . " . ' DESC, p.created_at DESC, p.id DESC'"),
    'featured sort is deterministic and label remains selected products' => str_contains($store, "'popular' => 'p.is_featured DESC, p.created_at DESC, p.id DESC'") && str_contains($shop, 'منتخب‌ها'),
    'newest sort includes product id as deterministic tie-breaker' => str_contains($store, "default => 'p.created_at DESC, p.id DESC'"),
];
$failed = 0;
foreach ($checks as $label => $ok) { echo ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL; if (!$ok) $failed++; }
echo count($checks) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
