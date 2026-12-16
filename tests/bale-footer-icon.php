<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$layout = file_get_contents($root . '/app/views/layout.php');
$css = file_get_contents($root . '/assets/css/app.css');
$checks = [
    'Bale uses an inline outline SVG' => str_contains($layout, 'footer-contact-icon--bale') && str_contains($layout, '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"'),
    'Bale SVG contains the chat-bubble silhouette' => str_contains($layout, 'M6.1 3.7C4.4 2.6'),
    'Bale SVG contains a check mark' => str_contains($layout, 'm7.8 12.1 2.8 2.7 5.8-5.6'),
    'Bale uses the shared 1.9 outline stroke' => str_contains($layout, 'stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"'),
    'Bale keeps accessible text label' => str_contains($layout, 'پیام‌رسان بله'),
    'Bale remains conditionally linked' => str_contains($layout, '$footerBaleUrl'),
    'Bale inherits the shared footer icon container' => str_contains($css, '.footer-contact-icon{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;border-radius:13px;background:var(--sage);color:var(--green);'),
    'Bale no longer uses a separate image style' => !str_contains($css, '.footer-contact-icon--bale img'),
    'Old bitmap logo is no longer referenced' => !str_contains($layout, 'assets/img/bale-icon.png'),
    'Public CSS cache version bumped' => str_contains($layout, 'app.css?v=1.0.49'),
];
$failed = 0;
foreach ($checks as $label => $ok) {
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$ok) $failed++;
}
exit($failed ? 1 : 0);
