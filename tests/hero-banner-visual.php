<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$css = file_get_contents($root.'/assets/css/app.css');
$home = file_get_contents($root.'/app/views/home.php');
$admin = file_get_contents($root.'/app/views/admin/slides.php');
$publicLayout = file_get_contents($root.'/app/views/layout.php');
$adminLayout = file_get_contents($root.'/app/views/admin/layout.php');
$checks = [
    'v1.0.28 override removes the opaque copy container' => str_contains($css, 'v1.0.28 — keep the banner artwork unobstructed') && str_contains($css, 'border:0;border-radius:0;background:transparent;backdrop-filter:none'),
    'CTA-only slides have no large text panel' => str_contains($css, '.hero-slide-copy:not(.has-copy-text)') && str_contains($css, 'transform:translateX(-50%)'),
    'slides with actual heading copy retain a compact glass panel' => str_contains($css, '.hero-slide-copy.has-copy-text') && str_contains($css, 'width:min(370px,calc(100% - 40px))'),
    'CTA is a small translucent pill rather than a solid block' => str_contains($css, 'min-height:38px') && str_contains($css, 'border-radius:999px') && str_contains($css, 'background:rgba(43,64,47,.68)'),
    'CTA hover remains subtle and does not enlarge the control' => str_contains($css, '.hero-slide:hover .hero-slide-cta') && str_contains($css, 'translateY(-1px)'),
    'home markup conditionally marks slides that contain text' => str_contains($home, 'has-copy-text') && str_contains($home, '$slideTitle!==\'\' || $slideSubtitle!==\'\''),
    'button label and icon remain visible' => str_contains($home, 'hero-slide-cta') && str_contains($home, '$slideButton') && str_contains($home, "uiIcon('arrow-left')"),
    'mobile CTA and text panel remain responsive' => str_contains($css, '@media(max-width:760px)') && str_contains($css, '.hero-slide-copy.has-copy-text') && str_contains($css, '.hero-slide-cta{min-height:35px'),
    'admin banner preview remains wide 16:5' => str_contains($css, '.slide-preview-frame{aspect-ratio:16/5'),
    'admin guidance keeps the 16:5 recommendation' => str_contains($admin, 'نسبت پیشنهادی ۱۶:۵'),
    'public CSS cache is bumped while JavaScript and admin assets remain unchanged' => str_contains($publicLayout, 'app.css?v=1.0.75-balanced-desktop-brand-layout') && str_contains($publicLayout, 'app.js?v=1.0.56-mobile-banner-template') && str_contains($adminLayout, 'app.css?v=1.0.75-balanced-desktop-brand-layout-admin') && str_contains($adminLayout, 'app.js?v=1.0.33'),
    'mobile arrow controls are faded and brighten on interaction' => str_contains($css, 'opacity: .48 !important;') && str_contains($css, 'opacity: .96 !important;') && str_contains($css, 'rgba(255, 255, 255, .56)'),
];
$failed=0;
foreach($checks as $name=>$ok){ echo ($ok?'[PASS] ':'[FAIL] ').$name.PHP_EOL; if(!$ok)$failed++; }
echo count($checks).' checks; '.$failed.' failures.'.PHP_EOL;
exit($failed?1:0);
