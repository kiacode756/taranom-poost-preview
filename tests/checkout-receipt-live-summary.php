<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/CheckoutController.php');
$view = file_get_contents($root . '/app/views/checkout.php');
$cartView = file_get_contents($root . '/app/views/cart.php');
$js = file_get_contents($root . '/assets/js/app.js');
$layout = file_get_contents($root . '/app/views/layout.php');
$checks = [
    'checkout page reads live post fee from settings' => str_contains($controller, "setting('post_fee_toman'") ,
    'checkout page reads live tipax fee from settings' => str_contains($controller, "setting('tipax_fee_toman'") ,
    'checkout page reads free-shipping threshold' => str_contains($controller, "setting('free_over_toman'") ,
    'checkout view exposes server values for receipt calculation' => str_contains($view, 'data-checkout-summary') && str_contains($view, 'data-post-fee=') && str_contains($view, 'data-tipax-fee=') && str_contains($view, 'data-free-over='),
    'checkout receipt contains current shipping method and fee fields' => str_contains($view, 'id="checkout-shipping-method"') && str_contains($view, 'id="checkout-shipping-fee"'),
    'checkout receipt contains final payable amount field' => str_contains($view, 'id="checkout-grand-total"'),
    'checkout no longer shows the static shipping placeholder' => !str_contains($view, 'طبق روش انتخابی') && !str_contains($view, 'مبلغ نهایی پس از انتخاب ارسال محاسبه می‌شود.'),
    'JavaScript listens for shipping method changes' => str_contains($js, "input[name=\"shipping_method\"]") && str_contains($js, "addEventListener('change', updateCheckoutReceipt)"),
    'JavaScript calculates discounted subtotal and shipping total' => str_contains($js, 'discountedSubtotal + shippingFee') && str_contains($js, 'freeShipping'),
    'cart quantity update action is explicit' => str_contains($cartView, 'اعمال تغییر تعداد و محاسبه مجدد') && str_contains($cartView, 'این دکمه را بزنید'),
    'asset cache version is updated' => str_contains($layout, 'app.js?v=1.0.49') && str_contains($layout, 'app.css?v=1.0.49'),
];
$failed = 0;
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS' : 'FAIL') . " - {$name}\n";
    if (!$ok) $failed++;
}
if ($failed) {
    fwrite(STDERR, "{$failed} checkout receipt check(s) failed.\n");
    exit(1);
}
echo "Checkout receipt and cart guidance checks passed.\n";
