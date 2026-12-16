<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/services/CustomerCartService.php';
function assertCartSame(mixed $expected, mixed $actual, string $label): void {
    if ($expected !== $actual) { fwrite(STDERR, "FAIL - {$label}\nExpected: ".json_encode($expected)."\nActual: ".json_encode($actual)."\n"); exit(1); }
    echo "PASS - {$label}\n";
}
assertCartSame([1=>5,2=>20,3=>1], CustomerCartService::mergeCarts([1=>2,2=>15], [1=>3,2=>10,3=>1]), 'guest items merge with saved cart and each quantity caps at 20');
assertCartSame([3=>2], CustomerCartService::mergeCarts(['x'=>5,3=>0], [3=>2,-1=>4]), 'invalid IDs and non-positive quantities are discarded');
$many = [];
for ($i=1; $i<=150; $i++) $many[$i] = 1;
assertCartSame(100, count(CustomerCartService::mergeCarts($many, [])), 'persisted cart merge is capped at 100 product rows');
