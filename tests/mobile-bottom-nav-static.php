<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$layout = file_get_contents($root . '/app/views/layout.php');
$css = file_get_contents($root . '/assets/css/app.css');
$js = file_get_contents($root . '/assets/js/app.js');

$navStart = strpos($layout, '<nav class="mobile-bottom-nav"');
$navEnd = $navStart === false ? false : strpos($layout, '</nav>', $navStart);
$nav = ($navStart !== false && $navEnd !== false)
    ? substr($layout, $navStart, $navEnd - $navStart)
    : '';

preg_match_all('/class="mobile-bottom-nav-item"/', $nav, $items);

$checks = [
    'mobile bottom navigation contains exactly four items' => count($items[0]) === 4,
    'mobile bottom navigation keeps home, categories, cart and account' =>
        str_contains($nav, 'data-mobile-nav-link="home"')
        && str_contains($nav, 'data-mobile-category-open')
        && str_contains($nav, 'data-mobile-nav-link="cart"')
        && str_contains($nav, 'data-mobile-nav-link="account"'),
    'redundant mobile bottom search button is removed' =>
        !str_contains($nav, 'data-mobile-search-open')
        && !str_contains($js, 'data-mobile-search-open')
        && !str_contains($js, 'const searchButton'),
    'mobile bottom navigation uses four equal grid columns' =>
        str_contains($css, 'grid-template-columns:repeat(4,minmax(0,1fr));'),
    'header search form remains available' =>
        str_contains($layout, '<form class="search"')
        && str_contains($layout, 'name="q"')
        && str_contains($layout, 'action="'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' mobile bottom navigation checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
