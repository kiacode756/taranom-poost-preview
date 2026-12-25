<?php
$root = dirname(__DIR__);
$home = file_get_contents($root . '/app/views/home.php');
$js = file_get_contents($root . '/assets/js/app.js');
$css = file_get_contents($root . '/assets/css/app.css');
$layout = file_get_contents($root . '/app/views/layout.php');
$checks = [
    'slide counter markup removed' => !str_contains($home, 'hero-slider-count') && !str_contains($home, 'data-hero-current'),
    'slide counter JavaScript removed' => !str_contains($js, 'data-hero-current') && !str_contains($js, 'currentLabel'),
    'previous and next controls retained' => str_contains($home, 'data-hero-prev') && str_contains($home, 'data-hero-next'),
    'dot navigation markup removed' => !str_contains($home, 'hero-slider-dots') && !str_contains($home, 'data-hero-dot'),
    'dot navigation JavaScript removed' => !str_contains($js, 'data-hero-dot') && !str_contains($js, 'const dots'),
    'dot navigation forcibly hidden for cached markup' => preg_match('/\.hero-slider-dots\s*\{[^}]*display\s*:\s*none\s*!important/s', $css) === 1,
    'CTA raised on desktop' => preg_match('/\.hero-slide-cta\s*\{[^}]*top\s*:\s*-16px/s', $css) === 1,
    'CTA raised on mobile' => str_contains($css, '.hero-slide-cta{top:-9px}'),
    'arrow controls remain subtle' => preg_match('/\.hero-slider-arrow\s*\{[^}]*opacity\s*:\s*\.24/s', $css) === 1,
    'mobile controls remain visible' => str_contains($css, '@media (hover:none)'),
    'mobile arrows use a pale translucent style by default' => str_contains($css, 'v1.0.71 — mobile hero readability and lighter carousel arrows') && str_contains($css, 'opacity: .48 !important;') && str_contains($css, 'background: rgba(255, 255, 255, .56) !important;'),
    'mobile arrows gain contrast only on hover, focus, or press' => str_contains($css, '.hero-slider-arrow:focus-visible') && str_contains($css, 'opacity: .96 !important;') && str_contains($css, 'background: rgba(255, 255, 255, .90) !important;'),
    'mobile hero card and CTA copy area receive a refined frame' => str_contains($css, 'box-shadow: 0 7px 20px rgba(43, 57, 39, .07) !important;') && str_contains($css, 'linear-gradient(180deg, #fbfcf8 0%, #f0f3eb 100%) !important;'),
    'storefront stylesheet cache key is bumped without changing JavaScript assets' => str_contains($layout, 'app.css?v=1.0.75-balanced-desktop-brand-layout') && str_contains($layout, 'app.js?v=1.0.56-mobile-banner-template'),
];
$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' checks, ' . $failed . ' failures' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
