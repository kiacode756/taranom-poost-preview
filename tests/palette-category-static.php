<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$checks = [
    'front layout exposes store palette' => str_contains(file_get_contents($root.'/app/views/layout.php'), 'data-store-palette='),
    'admin layout exposes store palette' => str_contains(file_get_contents($root.'/app/views/admin/layout.php'), 'data-store-palette='),
    'green blue burgundy are stored options' => str_contains(file_get_contents($root.'/app/controllers/AdminController.php'), "['green','blue','burgundy']"),
    'blue palette css exists' => str_contains(file_get_contents($root.'/assets/css/app.css'), ':root[data-store-palette="blue"]'),
    'burgundy palette css exists' => str_contains(file_get_contents($root.'/assets/css/app.css'), ':root[data-store-palette="burgundy"]'),
    'blue palette is reflected in dark admin mode' => str_contains(file_get_contents($root.'/assets/css/app.css'), 'html[data-admin-theme="dark"][data-store-palette="blue"]'),
    'burgundy palette is reflected in dark admin mode' => str_contains(file_get_contents($root.'/assets/css/app.css'), 'html[data-admin-theme="dark"][data-store-palette="burgundy"]'),
    'navigation uses nested category tree' => str_contains(file_get_contents($root.'/app/views/layout.php'), 'buildCategoryTree($navCategoryRows)'),
    'category parent migration exists' => is_file($root.'/database/migrations/1.0.15-category-hierarchy.sql'),
    'category parent selection exists in admin' => str_contains(file_get_contents($root.'/app/views/admin/categories.php'), 'name="parent_id"'),
    'dropdown chevron icon exists' => str_contains(file_get_contents($root.'/app/helpers.php'), "'chevron-down' =>"),
    'new categories append to their parent sort order' => str_contains(file_get_contents($root.'/app/controllers/AdminController.php'), 'MAX(sort_order),0)+1 FROM categories WHERE parent_id <=> ?'),
];
$failed=[];
foreach($checks as $label=>$ok){echo ($ok?'[PASS] ':'[FAIL] ').$label."\n"; if(!$ok)$failed[]=$label;}
if($failed){exit(1);} echo "Palette and nested category static tests passed.\n";
