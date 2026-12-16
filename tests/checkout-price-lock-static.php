<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$checkout = file_get_contents($root . '/app/controllers/CheckoutController.php');
$payment = file_get_contents($root . '/app/controllers/PaymentController.php');
$submit = substr($checkout, strpos($checkout, 'public static function submit(): void'));
$lineTotalNeedle = <<<'TXT'
'line_total']=$unitPrice*(int)$item['quantity']
TXT;
$sortNeedle = <<<'TXT'
usort($items, static fn(array $a,array $b): int => (int)$a['product']['id'] <=> (int)$b['product']['id'])
TXT;
$manualReviewNeedle = <<<'TXT'
flagManualReview($payment,'verification_error'
TXT;
$checks = [
    'checkout locks products before price calculation' => strpos($checkout, 'FOR UPDATE') < strpos($checkout, '$unitPrice=productPrice($row)'),
    'checkout reloads price and sale expiry from the locked product row' => str_contains($checkout, 'price_toman,sale_price_toman,sale_expires_at'),
    'checkout recalculates unit price under lock' => str_contains($checkout, '$unitPrice=productPrice($row)'),
    'checkout rebuilds line totals from the locked price' => str_contains($checkout, $lineTotalNeedle),
    'checkout recalculates subtotal after product locks' => strpos($submit, '$subtotal=cartSubtotal($items)') > strpos($submit, '$unitPrice=productPrice($row)'),
    'product locks use deterministic ID order' => str_contains($checkout, $sortNeedle),
    'only explicit unpaid Verify code releases stock automatically' => str_contains($payment, 'if ($verifyErrorCode===-51)') && strpos($payment, 'finalizeFailedPayment') > strpos($payment, 'if ($verifyErrorCode===-51)'),
    'amount mismatch and other errors enter manual review' => str_contains($payment, 'Any other Verify rejection') && str_contains($payment, $manualReviewNeedle),
];
$failed = 0;
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . " - {$name}\n";
    if (!$ok) $failed++;
}
if ($failed) {
    fwrite(STDERR, "{$failed} checkout/payment hardening check(s) failed.\n");
    exit(1);
}
echo "Checkout and payment hardening checks passed.\n";
