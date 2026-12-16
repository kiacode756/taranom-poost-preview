<?php
declare(strict_types=1);
require __DIR__ . '/../app/helpers.php';

$checks = 0;
function checkSame(string $label, mixed $actual, mixed $expected): void {
    global $checks;
    $checks++;
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "PASS: {$label}\n";
}

checkSame('Iranian mobile becomes callable tel URL', contactPhoneHref('09123456789'), 'tel:09123456789');
checkSame('Iran country code normalizes to local dial string', contactPhoneHref('+989123456789'), 'tel:09123456789');
checkSame('masked phone is not emitted as an invalid tel link', contactPhoneHref('****0913'), '');
checkSame('short phone is not clickable', contactPhoneHref('0913'), '');
checkSame('Instagram username becomes canonical profile URL', instagramProfileUrl('taranom_poost'), 'https://www.instagram.com/taranom_poost/');
checkSame('Instagram @username becomes canonical profile URL', instagramProfileUrl('@taranom_poost'), 'https://www.instagram.com/taranom_poost/');
checkSame('Instagram profile URL is normalized', instagramProfileUrl('https://www.instagram.com/taranom_poost/'), 'https://www.instagram.com/taranom_poost/');
checkSame('non-Instagram host is rejected', instagramProfileUrl('https://evil.example/taranom_poost'), '');
checkSame('Bale username becomes ble.ir profile URL', baleProfileUrl('taranom_poost'), 'https://ble.ir/taranom_poost');
checkSame('Bale invite path is retained', baleProfileUrl('join/AbC123'), 'https://ble.ir/join/AbC123');
checkSame('Bale @username is retained', baleProfileUrl('@taranom_poost'), 'https://ble.ir/@taranom_poost');
checkSame('non-Bale host is rejected', baleProfileUrl('https://evil.example/taranom_poost'), '');
checkSame('Bale path traversal is rejected', baleProfileUrl('../admin'), '');
checkSame('Instagram label is readable', instagramDisplayLabel('taranom_poost'), '@taranom_poost');
echo "{$checks} footer contact checks passed.\n";
