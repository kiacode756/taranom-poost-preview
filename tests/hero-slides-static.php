<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$files = [
    'index.php' => file_get_contents($root.'/index.php'),
    'controller' => file_get_contents($root.'/app/controllers/AdminController.php'),
    'store' => file_get_contents($root.'/app/controllers/StoreController.php'),
    'admin_layout' => file_get_contents($root.'/app/views/admin/layout.php'),
    'admin_slides' => file_get_contents($root.'/app/views/admin/slides.php'),
    'home' => file_get_contents($root.'/app/views/home.php'),
    'js' => file_get_contents($root.'/assets/js/app.js'),
    'css' => file_get_contents($root.'/assets/css/app.css'),
];
$checks = [
    'GET admin slide manager route' => str_contains($files['index.php'], "\$path==='/admin/slides'") && str_contains($files['index.php'], 'AdminController::slides()'),
    'POST save/delete/toggle routes' => str_contains($files['index.php'], "\$path==='/admin/slides/save'") && str_contains($files['index.php'], "\$path==='/admin/slides/delete'") && str_contains($files['index.php'], "\$path==='/admin/slides/toggle'"),
    'Admin navigation entry' => str_contains($files['admin_layout'], 'اسلایدهای صفحه اصلی'),
    'Multipart slide form with CSRF' => str_contains($files['admin_slides'], 'enctype="multipart/form-data"') && str_contains($files['admin_slides'], 'csrfField()'),
    'Slide image preview' => str_contains($files['admin_slides'], 'data-slide-image-preview') && str_contains($files['js'], 'data-slide-image-preview'),
    'Upload through safe image handler' => str_contains($files['controller'], "safeUpload(\$uploaded, 'slides')"),
    'Slide link allow-list' => str_contains($files['controller'], "str_starts_with(\$link, '/')") && str_contains($files['controller'], "=== 'https'"),
    'Slide data uses existing settings storage' => str_contains($files['controller'], "setting('home_slides', '[]')") && str_contains($files['controller'], "setSetting('home_slides'"),
    'Public home receives active slides' => str_contains($files['store'], "setting('home_slides', '[]')") && str_contains($files['store'], "'heroSlides'=>\$heroSlides"),
    'Fallback default hero' => str_contains($files['home'], 'if (!empty($heroSlides))') && str_contains($files['home'], 'hero-art'),
    'Carousel arrows retained while dot navigation is removed' => str_contains($files['home'], 'data-hero-prev') && str_contains($files['home'], 'data-hero-next') && !str_contains($files['home'], 'data-hero-dot') && !str_contains($files['js'], 'data-hero-dot'),
    'Autoplay and pause support' => str_contains($files['js'], '6500') && str_contains($files['js'], "mouseenter") && str_contains($files['js'], 'prefers-reduced-motion'),
    'Responsive slider styling' => str_contains($files['css'], '.hero-slider') && str_contains($files['css'], '@media(max-width:760px)'),
];
$failed = 0;
foreach ($checks as $name => $ok) {
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$ok) $failed++;
}
echo count($checks).' checks; '.$failed.' failures.'.PHP_EOL;
exit($failed ? 1 : 0);
