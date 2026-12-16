<?php
$root = dirname(__DIR__);
$layout = file_get_contents($root . '/app/views/layout.php');
$js = file_get_contents($root . '/assets/js/app.js');
$css = file_get_contents($root . '/assets/css/app.css');
$checks = [
    'Recursive category rendering' => str_contains($layout, '$renderNavCategoryNode'),
    'Accessible expand controls' => str_contains($layout, 'aria-controls=') && str_contains($layout, 'aria-expanded="false"'),
    'Visible submenu hint' => str_contains($layout, 'nav-tree-toggle-label') && str_contains($layout, 'زیرمنو'),
    'Product count indicator' => str_contains($layout, 'nav-product-count') && str_contains($layout, 'productCount'),
    'Initially collapsed child lists' => str_contains($layout, 'nav-tree-children') && str_contains($layout, ' hidden>'),
    'Delegated expand/collapse handler' => str_contains($js, "closest('[data-category-toggle]')") && str_contains($js, 'panel.hidden = !opening'),
    'Keyboard Escape closes menu' => str_contains($js, "event.key !== 'Escape'") && str_contains($js, "openMenu.removeAttribute('open')"),
    'Visible submenu styling' => str_contains($css, '.nav-tree-item.has-children>.nav-tree-row') && str_contains($css, '.nav-tree-toggle'),
    'Nested levels styled separately' => str_contains($css, '.nav-tree-level-1') && str_contains($css, '.nav-tree-level-2'),
    'Palette-aware submenu styling' => str_contains($css, '[data-store-palette="blue"] .nav-tree-toggle') && str_contains($css, '[data-store-palette="burgundy"] .nav-tree-toggle'),
    'Mobile single-column menu' => str_contains($css, '.nav-tree-grid{grid-template-columns:1fr;gap:8px}'),
];
$failed = [];
foreach ($checks as $name => $ok) {
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$ok) $failed[] = $name;
}
echo sprintf("\n%d/%d checks passed.\n", count($checks) - count($failed), count($checks));
exit($failed ? 1 : 0);
