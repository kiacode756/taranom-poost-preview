<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$home = file_get_contents($root . '/app/views/home.php');
$css = file_get_contents($root . '/assets/css/app.css');
$js = file_get_contents($root . '/assets/js/app.js');
$front = file_get_contents($root . '/app/views/layout.php');
$admin = file_get_contents($root . '/app/views/admin/layout.php');
$version = trim(file_get_contents($root . '/VERSION'));
$checks = [
    'deal count determines a dedicated responsive layout class' => str_contains($home, '$dealCount = count($deals)') && str_contains($home, "'deals-count-one'") && str_contains($home, "'deals-count-many'"),
    'one deal uses a centered narrower section' => str_contains($css, '.deals-count-one{width:100%;max-width:900px;margin:38px auto}') && str_contains($css, '.deals-count-one .deals-grid{grid-template-columns:minmax(0,390px);justify-content:center}'),
    'two deals display in one centered row' => str_contains($css, '.deals-count-2 .deals-grid{grid-template-columns:repeat(2,minmax(0,390px));justify-content:center}'),
    'three deals display in a three-column row' => str_contains($css, '.deals-count-3 .deals-grid{grid-template-columns:repeat(3,minmax(0,1fr))'),
    'four deals display in a four-column row on wide screens' => str_contains($css, '.deals-count-4 .deals-grid{grid-template-columns:repeat(4,minmax(0,1fr))') && str_contains($css, '.deals-count-3 .deals-grid,'),
    'five or more deals use a horizontal snap carousel' => str_contains($home, "'deals-count-' . \$dealCount") && str_contains($home, 'deals-grid-carousel') && str_contains($css, '.deals-grid-carousel{display:flex;direction:rtl;') && str_contains($css, 'scroll-snap-type:x mandatory'),
    'carousel has previous and next controls' => str_contains($home, 'data-deals-prev') && str_contains($home, 'data-deals-next') && str_contains($js, "cards[activeIndex].scrollIntoView"),
    'carousel respects reduced-motion preference' => str_contains($js, "prefers-reduced-motion: reduce") && str_contains($js, "behavior: reducedMotion ? 'auto' : 'smooth'"),
    'mobile 2–4 deal layouts remain swipeable without overflow' => str_contains($css, '.deals-count-2 .deals-grid,') && str_contains($css, 'flex:0 0 min(88vw,360px)') && str_contains($css, '@media(max-width:650px)'),
    'deal countdown and card behavior remain connected' => str_contains($home, 'data-deals-section') && str_contains($home, 'data-deals-track') && str_contains($js, 'data-sale-countdown'),
    'carousel card widths fit three desktop cards without side peeks' => str_contains($css, 'flex:0 0 calc((100% - 26px)/3)') && str_contains($css, 'flex-basis:calc((100% - 13px)/2)'),
    'carousel snaps to exact card boundaries' => str_contains($css, 'scroll-padding-inline:0') && str_contains($css, 'scroll-snap-stop:always') && str_contains($js, 'firstVisibleIndex >= 0) scrollToCard(firstVisibleIndex)'),
    'front stylesheet and script cache versions bumped' => str_contains($front, 'app.css?v=1.0.49') && str_contains($front, 'app.js?v=1.0.49'),
    'admin asset cache versions remain independently versioned' => str_contains($admin, 'app.css?v=1.0.33') && str_contains($admin, 'app.js?v=1.0.33'),
    'release version is 1.0.49' => $version === '1.0.49',
];
$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) $failed++;
}
exit($failed ? 1 : 0);
