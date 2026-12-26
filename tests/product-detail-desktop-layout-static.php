<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$css = file_get_contents($root . '/assets/css/app.css');
$view = file_get_contents($root . '/app/views/product.php');

$checks = [
    'desktop product page uses two equal tracks with zero minimum width' =>
        str_contains($css, 'grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);')
        && str_contains($css, '.product-layout > div')
        && str_contains($css, 'min-width: 0;'),
    'product layout and both columns are constrained to their parent width' =>
        str_contains($css, '.product-layout {')
        && str_contains($css, 'max-width: 100%;')
        && str_contains($css, '.product-layout > div'),
    'main product image cannot expand the grid track beyond its column' =>
        str_contains($css, '.gallery-main img')
        && str_contains($css, 'max-width: 100%;')
        && str_contains($css, 'object-fit: contain;'),
    'product information and long product titles can wrap inside their column' =>
        str_contains($css, '.product-info {')
        && str_contains($css, 'overflow-wrap: anywhere;')
        && str_contains($css, '.product-info h1'),
    'product gallery markup keeps the image and information as separate grid children' =>
        str_contains($view, '<div class="product-layout">')
        && str_contains($view, 'class="gallery-main"')
        && str_contains($view, 'class="product-info"'),
    'desktop gallery thumbnails render as fixed-size responsive tiles' =>
        str_contains($css, 'v1.0.79 — restore desktop product gallery thumbnail sizing')
        && str_contains($css, 'flex: 0 0 76px;')
        && str_contains($css, 'width: 76px;')
        && str_contains($css, 'height: 76px;')
        && str_contains($css, '.product-gallery-thumb img')
        && str_contains($css, 'object-fit: cover;'),
    'desktop thumbnail rail wraps within the gallery column instead of expanding it' =>
        str_contains($css, 'flex-wrap: wrap;')
        && str_contains($css, 'max-width: 100%;')
        && str_contains($css, 'overflow: visible;'),
    'mobile product detail layout remains single-column' =>
        str_contains($css, '.product-layout {')
        && str_contains($css, 'flex-direction: column;')
        && str_contains($css, 'grid-template-columns:1fr;'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' desktop product layout checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
