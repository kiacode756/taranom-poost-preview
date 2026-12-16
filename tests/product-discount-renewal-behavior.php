<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/controllers/AdminController.php';
$method = new ReflectionMethod(AdminController::class, 'resolveSaleExpiry');
$method->setAccessible(true);
$resolve = static fn(int $id, ?int $oldPrice, ?string $oldExpiry, ?int $newPrice, bool $renew=false): array =>
    $method->invoke(null, $id, $oldPrice, $oldExpiry, $newPrice, $renew);
$now = time();
$future = date('Y-m-d H:i:s', $now + 3600);
$tests = [];
$tests['new discounted product starts a 24-hour timer'] = (function() use ($resolve,$now) {
    [$expiry,$restarted]=$resolve(0,null,null,80000,false);
    $ts=$expiry ? strtotime($expiry) : false;
    return $restarted && $ts !== false && abs($ts-($now+86400)) < 3;
})();
$tests['changing the sale price starts a fresh 24-hour timer'] = (function() use ($resolve,$now,$future) {
    [$expiry,$restarted]=$resolve(10,80000,$future,75000,false);
    $ts=$expiry ? strtotime($expiry) : false;
    return $restarted && $ts !== false && abs($ts-($now+86400)) < 3;
})();
$tests['editing unrelated fields preserves the exact existing expiry'] = (function() use ($resolve,$future) {
    [$expiry,$restarted]=$resolve(10,80000,$future,80000,false);
    return !$restarted && $expiry === $future;
})();
$tests['editing unrelated fields does not start a timer when legacy expiry is NULL'] = (function() use ($resolve) {
    [$expiry,$restarted]=$resolve(10,80000,null,80000,false);
    return !$restarted && $expiry === null;
})();
$tests['explicit renewal starts a fresh 24-hour timer even when price is unchanged'] = (function() use ($resolve,$now,$future) {
    [$expiry,$restarted]=$resolve(10,80000,$future,80000,true);
    $ts=$expiry ? strtotime($expiry) : false;
    return $restarted && $ts !== false && abs($ts-($now+86400)) < 3;
})();
$tests['removing the sale price clears its expiry without claiming renewal'] = (function() use ($resolve,$future) {
    [$expiry,$restarted]=$resolve(10,80000,$future,null,false);
    return !$restarted && $expiry === null;
})();
$failed=0;
foreach ($tests as $name=>$ok) {
    echo ($ok?'PASS':'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$ok) $failed++;
}
echo count($tests) . " checks, {$failed} failures." . PHP_EOL;
exit($failed ? 1 : 0);
