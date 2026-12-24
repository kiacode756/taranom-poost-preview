<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (isPost()) requirePost();

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$appPath = (string)(parse_url((string)config('app_url',''), PHP_URL_PATH) ?? '');
if ($appPath !== '' && $appPath !== '/' && str_starts_with($uriPath, $appPath)) $uriPath = substr($uriPath, strlen($appPath));
$path = '/' . trim(rawurldecode($uriPath), '/');
if ($path === '//') $path = '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    // Protect every admin route centrally; only the dedicated login endpoint is public.
    $isAdminRoute = $path === '/admin' || str_starts_with($path, '/admin/');
    $isAdminLoginRequest = $path === '/admin/login' && in_array($method, ['GET', 'POST'], true);
    if ($isAdminRoute) {
        // Admin pages and the login form must never be served from a shared/browser cache.
        header('Cache-Control: private, no-store, max-age=0, must-revalidate');
        header('Pragma: no-cache');
        if (!$isAdminLoginRequest) {
            requireAdmin();
            logAdminAudit('route.access', 'route', $path);
        }
    }

    if ($method==='GET' && ($path==='/' || $path==='')) StoreController::home();
    elseif ($method==='GET' && $path==='/shop') StoreController::shop();
    elseif ($method==='GET' && preg_match('~^/product/([\pL\pN\-_]+)$~u',$path,$m)) StoreController::product($m[1]);
    elseif ($method==='GET' && preg_match('~^/category/([\pL\pN\-_]+)$~u',$path,$m)) { $_GET['category']=$m[1]; StoreController::shop(); }
    elseif ($method==='GET' && $path==='/cart') StoreController::cart();
    elseif ($method==='POST' && $path==='/cart/add') StoreController::addToCart();
    elseif ($method==='POST' && $path==='/cart/update') StoreController::updateCart();
    elseif ($method==='POST' && $path==='/cart/remove') StoreController::removeFromCart();
    elseif ($method==='POST' && $path==='/cart/coupon') StoreController::applyCoupon();
    elseif ($method==='GET' && $path==='/checkout') CheckoutController::page();
    elseif ($method==='POST' && $path==='/checkout') CheckoutController::submit();
    elseif ($method==='GET' && $path==='/login') AuthController::loginPage();
    elseif ($method==='POST' && $path==='/auth/register') AuthController::registerCustomer();
    elseif ($method==='POST' && $path==='/auth/login') AuthController::loginCustomer();
    elseif ($method==='POST' && $path==='/auth/password/forgot') AuthController::requestPasswordReset();
    elseif ($method==='POST' && $path==='/auth/password/reset') AuthController::resetCustomerPassword();
    elseif ($method==='POST' && $path==='/account/password') AuthController::changeCustomerPassword();
    elseif ($method==='POST' && $path==='/logout') AuthController::logout();
    elseif ($method==='GET' && $path==='/account') StoreController::account();
    elseif ($method==='GET' && $path==='/wishlist') StoreController::wishlist();
    elseif ($method==='POST' && $path==='/wishlist/toggle') StoreController::toggleWishlist();
    elseif ($method==='POST' && $path==='/wishlist/remove') StoreController::removeFromWishlist();
    elseif ($method==='POST' && $path==='/reviews/add') StoreController::addReview();
    elseif ($method==='GET' && $path==='/tracking') StoreController::tracking();
    elseif ($method==='POST' && $path==='/tracking') StoreController::tracking();
    elseif ($method==='GET' && $path==='/payment/callback') PaymentController::callback();
    elseif ($method==='GET' && $path==='/dev/payment-test') LocalPaymentTestController::page();
    elseif ($method==='POST' && $path==='/dev/payment-test/finish') LocalPaymentTestController::finish();
    elseif ($method==='GET' && $path==='/contact') StoreController::contactPage();
    elseif ($method==='POST' && $path==='/contact') StoreController::contactSubmit();
    elseif ($method==='GET' && in_array($path,['/about','/faq','/terms','/privacy'],true)) StoreController::staticPage(trim($path,'/'));
    elseif ($method==='GET' && $path==='/admin/login') AuthController::adminLoginPage();
    elseif ($method==='POST' && $path==='/admin/login') AuthController::adminLogin();
    elseif ($method==='GET' && $path==='/admin') AdminController::dashboard();
    elseif ($method==='GET' && $path==='/admin/products') AdminController::products();
    elseif ($method==='GET' && $path==='/admin/products/create') AdminController::productForm();
    elseif ($method==='GET' && $path==='/admin/products/edit') AdminController::productForm();
    elseif ($method==='POST' && $path==='/admin/products/save') AdminController::saveProduct();
    elseif ($method==='POST' && $path==='/admin/products/delete') AdminController::deleteProduct();
    elseif ($method==='GET' && $path==='/admin/categories') AdminController::categories();
    elseif ($method==='POST' && $path==='/admin/categories/save') AdminController::saveCategory();
    elseif ($method==='POST' && $path==='/admin/categories/delete') AdminController::deleteCategory();
    elseif ($method==='POST' && $path==='/admin/brands/save') AdminController::saveBrand();
    elseif ($method==='POST' && $path==='/admin/brands/banner/save') AdminController::saveBrandBanner();
    elseif ($method==='POST' && $path==='/admin/brands/delete') AdminController::deleteBrand();
    elseif ($method==='GET' && $path==='/admin/orders') AdminController::orders();
    elseif ($method==='GET' && $path==='/admin/orders/view') AdminController::orderView();
    elseif ($method==='POST' && $path==='/admin/orders/update') AdminController::updateOrder();
    elseif ($method==='POST' && $path==='/admin/orders/verify-payment') PaymentController::retryVerificationFromAdmin();
    elseif ($method==='GET' && $path==='/admin/customers') AdminController::customers();
    elseif ($method==='GET' && $path==='/admin/coupons') AdminController::coupons();
    elseif ($method==='POST' && $path==='/admin/coupons/save') AdminController::saveCoupon();
    elseif ($method==='POST' && $path==='/admin/coupons/toggle') AdminController::toggleCoupon();
    elseif ($method==='GET' && $path==='/admin/reviews') AdminController::reviews();
    elseif ($method==='POST' && $path==='/admin/reviews/update') AdminController::updateReview();
    elseif ($method==='GET' && $path==='/admin/team') AdminController::team();
    elseif ($method==='POST' && $path==='/admin/team/create') AdminController::createAdmin();
    elseif ($method==='GET' && $path==='/admin/messages') AdminController::messages();
    elseif ($method==='POST' && $path==='/admin/messages/update') AdminController::updateMessage();
    elseif ($method==='GET' && $path==='/admin/slides') AdminController::slides();
    elseif ($method==='POST' && $path==='/admin/slides/save') AdminController::saveSlide();
    elseif ($method==='POST' && $path==='/admin/slides/delete') AdminController::deleteSlide();
    elseif ($method==='POST' && $path==='/admin/slides/toggle') AdminController::toggleSlide();
    elseif ($method==='GET' && $path==='/admin/settings') AdminController::settings();
    elseif ($method==='POST' && $path==='/admin/settings') AdminController::saveSettings();
    else { http_response_code(404); render('not-found',['title'=>'صفحه پیدا نشد']); }
} catch (Throwable $e) {
    logApp('Unhandled request error: '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
    http_response_code(500);
    if (config('debug',false) && config('environment')!=='production') {
        echo '<pre>'.e($e->getMessage())."\n".e($e->getFile()).':'.e((string)$e->getLine()).'</pre>';
    } else {
        render('error',['title'=>'خطای داخلی','message'=>'در پردازش درخواست مشکلی پیش آمد. لطفاً دوباره تلاش کنید.']);
    }
}
