<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$helpers = file_get_contents($root . '/app/helpers.php');
$adminController = file_get_contents($root . '/app/controllers/AdminController.php');
$storeController = file_get_contents($root . '/app/controllers/StoreController.php');
$adminView = file_get_contents($root . '/app/views/admin/categories.php');
$home = file_get_contents($root . '/app/views/home.php');
$index = file_get_contents($root . '/index.php');
$css = file_get_contents($root . '/assets/css/app.css');
$publicLayout = file_get_contents($root . '/app/views/layout.php');
$adminLayout = file_get_contents($root . '/app/views/admin/layout.php');

$checks = [
    'brand banner map is stored in the existing settings table without a schema migration' =>
        str_contains($helpers, "setting('brand_banner_images', '{}')")
        && str_contains($helpers, "setSetting('brand_banner_images'")
        && str_contains($helpers, 'function brandBannerImageMap(): array'),
    'brand banner paths are restricted to generated files inside uploads/brands' =>
        str_contains($helpers, '/uploads/brands/')
        && str_contains($helpers, '[a-f0-9]{36}')
        && str_contains($helpers, 'function removeBrandBannerImageFile'),
    'admin banner upload requires POST and admin role and uses the safe image uploader' =>
        str_contains($adminController, 'public static function saveBrandBanner(): void')
        && str_contains($adminController, 'requirePost();' . "\n        requireAdmin();")
        && str_contains($adminController, "safeUpload(\$_FILES['banner_image'] ?? [], 'brands')"),
    'banner replacement and removal are supported with old-file cleanup' =>
        str_contains($adminController, "remove_banner_image")
        && str_contains($adminController, 'storeBrandBannerImageMap($images)')
        && str_contains($adminController, 'removeBrandBannerImageFile($oldPath)'),
    'brand delete also removes its banner mapping and uploaded image' =>
        str_contains($adminController, "logAdminAudit('brand.deleted', 'brand', \$id)")
        && str_contains($adminController, 'unset($images[$id])')
        && str_contains($adminController, 'removeBrandBannerImageFile($oldPath)'),
    'brand banner upload route is registered under the admin router' =>
        str_contains($index, "\$path==='/admin/brands/banner/save'")
        && str_contains($index, 'AdminController::saveBrandBanner()'),
    'admin brand cards offer upload, preview, replace and remove actions' =>
        str_contains($adminView, 'enctype="multipart/form-data"')
        && str_contains($adminView, 'name="banner_image"')
        && str_contains($adminView, 'brand-admin-banner-preview')
        && str_contains($adminView, 'name="remove_banner_image"')
        && str_contains($adminView, 'csrfField()'),
    'homepage loads each brand banner path from its map' =>
        str_contains($storeController, '$brandBannerImages = brandBannerImageMap();')
        && str_contains($storeController, "['banner_image_path']"),
    'uploaded banner is shown only when present and the current product image card stays as fallback' =>
        str_contains($home, 'has-brand-banner')
        && str_contains($home, '$brandBannerPath !==')
        && str_contains($home, "brandItem['image_path']")
        && str_contains($home, 'brand-card-image-wrap'),
    'banner image keeps natural proportions across device widths' =>
        str_contains($css, '.brand-card-banner')
        && str_contains($css, 'width:100%')
        && str_contains($css, 'height:auto')
        && str_contains($css, 'object-fit:contain')
        && str_contains($css, '@media(max-width:760px)'),
    'admin banner preview is responsive and preserves image proportions' =>
        str_contains($css, '.brand-admin-banner-preview')
        && str_contains($css, 'aspect-ratio:16/5')
        && str_contains($css, 'object-fit:contain'),
    'desktop brand cards use a balanced two-column layout with a capped banner height' =>
        str_contains($css, '@media (min-width: 1024px)')
        && str_contains($css, 'grid-template-columns: minmax(0, 1.45fr) minmax(280px, 1fr);')
        && str_contains($css, 'max-height: 220px;')
        && str_contains($css, '.brand-card-banner { max-height:220px; }')
        && str_contains($css, '.brand-card-banner { max-height:185px; }'),
    'tablet brand banners stay centered and compact' =>
        str_contains($css, '@media (min-width: 761px) and (max-width: 1023px)')
        && str_contains($css, 'width: min(100%, 700px);'),
    'public and admin stylesheets receive cache-busting versions' =>
        str_contains($publicLayout, 'app.css?v=1.0.75-balanced-desktop-brand-layout')
        && str_contains($adminLayout, 'app.css?v=1.0.75-balanced-desktop-brand-layout-admin'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' brand banner checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
