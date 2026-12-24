<?php
declare(strict_types=1);

final class StoreController {
    /** Normalize Persian/Arabic variants so store searches are not sensitive to keyboard form. */
    private static function normalizeSearchText(string $value): string {
        $value = strtr(trim($value), [
            'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه',
            'ـ' => '', "\u{200C}" => ' ', "\u{200F}" => '', "\u{200E}" => '',
        ]);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return trim($value);
    }

    /** Apply the same Persian/Arabic normalization to a SQL text column. */
    private static function normalizedSearchColumn(string $column): string {
        // $column is always an internal, hard-coded SQL identifier (never user input).
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column, 'ي', 'ی'), 'ى', 'ی'), 'ك', 'ک'), 'ة', 'ه'), 'ـ', ''), '‌', ' ')";
    }

    public static function home(): void {
        $pdo = db();
        // Homepage brand showcase: include only active brands that currently have active products.
        // The count is derived from products, so empty brand records never appear on the storefront.
        $brands = $pdo->query("SELECT b.id,b.name,b.slug,COUNT(DISTINCT p.id) AS product_count,
                (SELECT brand_product.image_path
                 FROM products brand_product
                 WHERE brand_product.brand_id=b.id
                   AND brand_product.is_active=1
                   AND brand_product.image_path IS NOT NULL
                   AND brand_product.image_path<>''
                 ORDER BY brand_product.is_featured DESC,brand_product.created_at DESC,brand_product.id DESC
                 LIMIT 1) AS image_path
            FROM brands b
            INNER JOIN products p ON p.brand_id=b.id AND p.is_active=1
            WHERE b.is_active=1
            GROUP BY b.id,b.name,b.slug
            HAVING COUNT(DISTINCT p.id)>0
            ORDER BY b.name ASC")->fetchAll();
        $brandBannerImages = brandBannerImageMap();
        foreach ($brands as &$brandRow) {
            $brandRow['banner_image_path'] = $brandBannerImages[(int)$brandRow['id']] ?? '';
        }
        unset($brandRow);

        $deals = $pdo->query("SELECT p.*, c.name AS category_name, b.name AS brand_name, UNIX_TIMESTAMP(p.sale_expires_at) AS sale_expires_at_ts
            FROM products p
            LEFT JOIN categories c ON c.id=p.category_id
            LEFT JOIN brands b ON b.id=p.brand_id
            WHERE p.is_active=1 AND p.stock>0
              AND p.sale_price_toman>0 AND p.sale_price_toman<p.price_toman
              AND p.sale_expires_at>NOW()
            ORDER BY p.sale_expires_at ASC, p.created_at DESC
            LIMIT 8")->fetchAll();
        $featured = $pdo->query('SELECT p.*, c.name AS category_name, b.name AS brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.is_active=1 AND p.is_featured=1 ORDER BY p.created_at DESC LIMIT 8')->fetchAll();
        $latest = $pdo->query('SELECT p.*, c.name AS category_name, b.name AS brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.is_active=1 ORDER BY p.created_at DESC LIMIT 8')->fetchAll();
        $heroSlides = [];
        $slidesRaw = json_decode((string)setting('home_slides', '[]'), true);
        if (is_array($slidesRaw)) {
            $heroSlides = array_values(array_filter($slidesRaw, static fn($slide) => is_array($slide) && !empty($slide['is_active']) && (!empty($slide['image_path']) || !empty($slide['mobile_image_path']))));
            usort($heroSlides, static function(array $a, array $b): int {
                return ((int)($a['sort_order'] ?? 0) <=> (int)($b['sort_order'] ?? 0)) ?: strcmp((string)($a['id'] ?? ''), (string)($b['id'] ?? ''));
            });
        }
        render('home', ['title'=>'فروشگاه محصولات مراقبت از پوست', 'brands'=>$brands, 'deals'=>$deals, 'featured'=>$featured, 'latest'=>$latest, 'heroSlides'=>$heroSlides]);
    }

    public static function shop(): void {
        $pdo = db();
        $where = ['p.is_active=1']; $params = [];
        $q = self::normalizeSearchText((string)($_GET['q'] ?? ''));
        // Bound search input length to keep queries predictable.
        if (function_exists('mb_substr')) $q = mb_substr($q, 0, 120, 'UTF-8');
        else $q = preg_replace('/^(.{0,120}).*$/us', '$1', $q) ?? $q;
        $category = trim((string)($_GET['category'] ?? ''));
        $allCategoryRows = $pdo->query('SELECT id,name,slug,parent_id,sort_order FROM categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
        $brand = trim((string)($_GET['brand'] ?? ''));
        $country = trim((string)($_GET['country'] ?? ''));
        if (!in_array($country, ['iran', 'korea', 'other'], true)) $country = '';
        $countryNames = ['iran'=>'ایران', 'korea'=>'کره جنوبی', 'other'=>'سایر کشورها'];
        $selectedCountryName = $countryNames[$country] ?? '';
        $skin = trim((string)($_GET['skin'] ?? ''));
        $sort = (string)($_GET['sort'] ?? 'newest');
        if (!in_array($sort, ['newest', 'popular', 'price_asc', 'price_desc'], true)) $sort = 'newest';
        if ($q !== '') {
            // Search product text, brand name, category name and brand slug. This makes a brand-only
            // query (for example, «کی سکرت») return every active product assigned to that brand.
            $searchColumns = [
                self::normalizedSearchColumn('p.name'),
                self::normalizedSearchColumn('p.short_description'),
                self::normalizedSearchColumn('p.description'),
                self::normalizedSearchColumn('b.name'),
                self::normalizedSearchColumn('c.name'),
            ];
            $like = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $slugQuery = strtolower(slugify($q));
            $slugLike = '%' . strtr($slugQuery, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = '(' . implode(' OR ', array_map(static fn(string $column): string => $column . " LIKE ? ESCAPE '!'", $searchColumns)) . " OR LOWER(b.slug) LIKE ? ESCAPE '!')";
            $params = array_merge($params, array_fill(0, count($searchColumns), $like), [$slugLike]);
        }
        if ($category !== '') {
            $selectedCategoryId = 0;
            foreach ($allCategoryRows as $categoryRow) {
                if ((string)$categoryRow['slug'] === $category) { $selectedCategoryId = (int)$categoryRow['id']; break; }
            }
            if ($selectedCategoryId > 0) {
                $categoryIds = categoryDescendantIds($allCategoryRows, $selectedCategoryId);
                $where[] = 'p.category_id IN (' . implode(',', array_fill(0, count($categoryIds), '?')) . ')';
                $params = array_merge($params, $categoryIds);
            } else {
                $where[] = '1=0';
            }
        }
        if ($country !== '') { $where[] = 'p.origin_country=?'; $params[] = $country; }
        if ($brand !== '') { $where[] = 'b.slug=?'; $params[] = $brand; }
        if ($skin !== '') { $where[] = 'p.skin_types LIKE ?'; $params[] = '%'.$skin.'%'; }
        $effectivePrice = '(CASE WHEN p.sale_price_toman>0 AND p.sale_price_toman<p.price_toman AND p.sale_expires_at>NOW() THEN p.sale_price_toman ELSE p.price_toman END)';
        $order = match($sort) {
            'price_asc' => $effectivePrice . ' ASC, p.created_at DESC, p.id DESC',
            'price_desc' => $effectivePrice . ' DESC, p.created_at DESC, p.id DESC',
            'popular' => 'p.is_featured DESC, p.created_at DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };
        $from = ' FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE '.implode(' AND ', $where);
        $countStmt = $pdo->prepare('SELECT COUNT(*)'.$from); $countStmt->execute($params); $total = (int)$countStmt->fetchColumn();
        $perPage = 24; $page = max(1, (int)($_GET['page'] ?? 1)); $pages = max(1, (int)ceil($total / $perPage)); $page = min($page, $pages); $offset = ($page - 1) * $perPage;
        $sql = 'SELECT p.*, c.name AS category_name, b.name AS brand_name'.$from.' ORDER BY '.$order.' LIMIT '.$perPage.' OFFSET '.$offset;
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $products = $stmt->fetchAll();
        // For a country landing page, limit the category chooser to categories represented by
        // that country's active products, while retaining their ancestor categories in the tree.
        $visibleCategoryRows = $allCategoryRows;
        if ($country !== '') {
            $countryCategoryStmt = $pdo->prepare('SELECT DISTINCT category_id FROM products WHERE is_active=1 AND origin_country=? AND category_id IS NOT NULL');
            $countryCategoryStmt->execute([$country]);
            $keepCategoryIds = [];
            $categoryMap = [];
            foreach ($allCategoryRows as $row) $categoryMap[(int)$row['id']] = $row;
            foreach ($countryCategoryStmt->fetchAll(PDO::FETCH_COLUMN) as $categoryId) {
                $currentId = (int)$categoryId;
                while ($currentId > 0 && isset($categoryMap[$currentId]) && !isset($keepCategoryIds[$currentId])) {
                    $keepCategoryIds[$currentId] = true;
                    $currentId = (int)($categoryMap[$currentId]['parent_id'] ?? 0);
                }
            }
            $visibleCategoryRows = array_values(array_filter($allCategoryRows, static fn(array $row): bool => isset($keepCategoryIds[(int)$row['id']])));
        }
        $categories = flattenCategoryTree(buildCategoryTree($visibleCategoryRows));

        $brandSql = "SELECT b.name,b.slug,COUNT(DISTINCT p.id) AS product_count
            FROM brands b
            INNER JOIN products p ON p.brand_id=b.id AND p.is_active=1
            WHERE b.is_active=1";
        $brandParams = [];
        if ($country !== '') { $brandSql .= ' AND p.origin_country=?'; $brandParams[] = $country; }
        $brandSql .= ' GROUP BY b.id,b.name,b.slug HAVING COUNT(DISTINCT p.id)>0 ORDER BY b.name ASC';
        $brandStmt = $pdo->prepare($brandSql);
        $brandStmt->execute($brandParams);
        $brands = $brandStmt->fetchAll();
        $selectedBrandName = '';
        foreach ($brands as $availableBrand) {
            if ((string)$availableBrand['slug'] === $brand) { $selectedBrandName = (string)$availableBrand['name']; break; }
        }
        $shopTitle = $selectedCountryName !== '' ? 'محصولات ساخت '.$selectedCountryName : ($selectedBrandName !== '' ? 'محصولات برند '.$selectedBrandName : 'فروشگاه');
        render('shop', ['title'=>$shopTitle, 'products'=>$products, 'categories'=>$categories, 'brands'=>$brands, 'selectedBrandName'=>$selectedBrandName, 'selectedCountryName'=>$selectedCountryName, 'filters'=>compact('q','category','brand','country','skin','sort'), 'page'=>$page, 'pages'=>$pages, 'total'=>$total]);
    }

    public static function product(string $slug): void {
        $stmt = db()->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name, b.slug AS brand_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.slug=? AND p.is_active=1 LIMIT 1');
        $stmt->execute([$slug]); $product = $stmt->fetch();
        if (!$product) { http_response_code(404); render('not-found',['title'=>'محصول پیدا نشد']); return; }
        $img = db()->prepare('SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order,id'); $img->execute([$product['id']]); $images = $img->fetchAll();
        $reviews = db()->prepare("SELECT r.*, u.name AS customer_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.status='approved' ORDER BY r.created_at DESC LIMIT 20");
        $reviews->execute([$product['id']]);
        $related = db()->prepare('SELECT * FROM products WHERE is_active=1 AND category_id <=> ? AND id<>? ORDER BY is_featured DESC, created_at DESC LIMIT 4');
        $related->execute([$product['category_id'], $product['id']]);
        $isFavorite = false;
        if (currentUser()) { $f=db()->prepare('SELECT id FROM wishlists WHERE user_id=? AND product_id=?'); $f->execute([currentUser()['id'],$product['id']]); $isFavorite=(bool)$f->fetchColumn(); }
        render('product',['title'=>$product['name'],'product'=>$product,'images'=>$images,'reviews'=>$reviews->fetchAll(),'related'=>$related->fetchAll(),'isFavorite'=>$isFavorite]);
    }

    public static function addToCart(): void {
        requirePost();
        $id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1 || $qty === false || $qty === null || $qty < 1 || $qty > 20) {
            flash('error', 'تعداد درخواستی معتبر نیست. تعداد باید بین ۱ تا ۲۰ باشد.');
            redirect('/shop');
        }

        $stmt = db()->prepare('SELECT id,name,slug,stock,is_active FROM products WHERE id=? LIMIT 1');
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product || (int)$product['is_active'] !== 1 || (int)$product['stock'] < 1) {
            flash('error', 'این محصول در حال حاضر موجود نیست.');
            redirect('/shop');
        }

        $current = max(0, (int)($_SESSION['cart'][$id] ?? 0));
        $stock = max(0, (int)$product['stock']);
        $requestedTotal = $current + $qty;
        if ($requestedTotal > $stock) {
            $remaining = max(0, $stock - $current);
            $message = $remaining > 0
                ? 'از محصول «' . $product['name'] . '» فقط ' . $remaining . ' عدد دیگر موجود است. تعداد درخواستی به سبد اضافه نشد.'
                : 'حداکثر موجودی محصول «' . $product['name'] . '» از قبل در سبد خرید شماست. برای تغییر تعداد، سبد خرید را بررسی کنید.';
            flash('error', $message);
            redirect($current > 0 ? '/cart' : '/product/' . (string)$product['slug']);
        }

        $_SESSION['cart'][$id] = $requestedTotal;
        if (CustomerCartService::persistForCurrentUser()) {
            flash('success', 'محصول به تعداد درخواستی به سبد خرید اضافه شد.');
        } else {
            flash('info', 'محصول به سبد اضافه شد، اما ذخیره ماندگار سبد انجام نشد. اجرای مهاجرت نسخه ۱.۰.۴۹ را بررسی کنید.');
        }
        redirect('/cart');
    }

    public static function cart(): void {
        $items=cartItems(); $subtotal=cartSubtotal($items); $coupon=$_SESSION['coupon']??null; $discount=0;
        if ($coupon) { $discount=self::couponDiscount((string)$coupon,$subtotal); if ($discount<=0) unset($_SESSION['coupon']); }
        $hasStockIssue = false;
        foreach ($items as $item) {
            if ((int)$item['quantity'] > max(0, (int)($item['product']['stock'] ?? 0))) { $hasStockIssue = true; break; }
        }
        $cartStockValidationFailed = !empty($_SESSION['cart_stock_validation_failed']);
        render('cart',['title'=>'سبد خرید','items'=>$items,'subtotal'=>$subtotal,'discount'=>$discount,'coupon'=>$_SESSION['coupon']??null,'hasStockIssue'=>$hasStockIssue,'cartStockValidationFailed'=>$cartStockValidationFailed]);
    }

    public static function updateCart(): void {
        requirePost();
        $quantities = $_POST['quantity'] ?? null;
        $currentCart = $_SESSION['cart'] ?? [];
        if (!is_array($quantities) || !is_array($currentCart) || !$currentCart) {
            flash('error', 'اطلاعات تعداد محصولات معتبر نیست. سبد خرید را دوباره بررسی کنید.');
            redirect('/cart');
        }

        // Validate every requested quantity before changing the session cart.
        // If any item exceeds live stock, keep the entire previous cart intact.
        $validated = [];
        $errors = [];
        $productQuery = db()->prepare('SELECT name,stock FROM products WHERE id=? AND is_active=1 LIMIT 1');
        foreach ($quantities as $rawId => $rawQty) {
            $id = filter_var((string)$rawId, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1 || !array_key_exists($id, $currentCart)) {
                continue;
            }
            $qty = filter_var($rawQty, FILTER_VALIDATE_INT);
            if ($qty === false || $qty === null || $qty < 0 || $qty > 20) {
                $errors[] = 'تعداد واردشده برای یکی از محصولات معتبر نیست؛ مقدار باید بین صفر تا ۲۰ باشد.';
                continue;
            }
            if ($qty === 0) {
                $validated[$id] = 0;
                continue;
            }

            $productQuery->execute([$id]);
            $product = $productQuery->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                $errors[] = 'یکی از محصولات سبد دیگر فعال یا قابل سفارش نیست. آن را از سبد حذف کنید.';
                continue;
            }
            $stock = max(0, (int)$product['stock']);
            if ($qty > $stock) {
                $errors[] = 'از محصول «' . $product['name'] . '» فقط ' . $stock . ' عدد موجود است؛ تعداد را اصلاح کنید.';
                continue;
            }
            $validated[$id] = $qty;
        }

        if ($errors) {
            $_SESSION['cart_stock_validation_failed'] = true;
            flash('error', implode(' ', array_unique($errors)) . ' هیچ‌یک از تغییرات اعمال نشد. برای ادامه، تعدادها را اصلاح و دوباره اعمال کنید.');
            redirect('/cart');
        }

        $newCart = $currentCart;
        foreach ($validated as $id => $qty) {
            if ($qty === 0) {
                unset($newCart[$id]);
            } else {
                $newCart[$id] = $qty;
            }
        }
        $_SESSION['cart'] = $newCart;
        unset($_SESSION['cart_stock_validation_failed']);
        if (!$newCart) unset($_SESSION['cart'], $_SESSION['coupon']);
        if (CustomerCartService::persistForCurrentUser()) {
            flash('success', 'سبد خرید به‌روزرسانی شد.');
        } else {
            flash('info', 'سبد خرید در این نشست به‌روزرسانی شد، اما ذخیره ماندگار انجام نشد. مهاجرت نسخه ۱.۰.۴۹ را بررسی کنید.');
        }
        redirect('/cart');
    }

    public static function removeFromCart(): void {
        requirePost();
        $id = (int)($_POST['product_id'] ?? 0);
        $cart = $_SESSION['cart'] ?? [];

        if ($id <= 0 || !is_array($cart) || !array_key_exists($id, $cart)) {
            flash('error', 'این محصول در سبد خرید شما وجود ندارد.');
            redirect('/cart');
        }

        unset($_SESSION['cart'][$id]);
        if (empty($_SESSION['cart'])) {
            unset($_SESSION['cart'], $_SESSION['coupon'], $_SESSION['cart_stock_validation_failed']);
        }

        if (CustomerCartService::persistForCurrentUser()) {
            flash('success', 'محصول از سبد خرید حذف شد.');
        } else {
            flash('info', 'محصول از سبد این نشست حذف شد، اما ذخیره ماندگار انجام نشد. مهاجرت نسخه ۱.۰.۴۹ را بررسی کنید.');
        }
        redirect('/cart');
    }

    public static function applyCoupon(): void {
        requirePost();
        $code=strtoupper(trim(postString('coupon_code',60)));
        if ($code === '__REMOVE__') { unset($_SESSION['coupon']); flash('success','کد تخفیف حذف شد.'); redirect('/cart'); }
        $subtotal=cartSubtotal(cartItems());
        if ($code==='' || $subtotal<=0) { flash('error','سبد خرید خالی است یا کد تخفیف وارد نشده است.'); redirect('/cart'); }
        $discount=self::couponDiscount($code,$subtotal);
        if ($discount<=0) { flash('error','کد تخفیف معتبر نیست یا شرایط استفاده از آن فراهم نیست.'); unset($_SESSION['coupon']); }
        else { $_SESSION['coupon']=$code; flash('success','کد تخفیف اعمال شد.'); }
        redirect('/cart');
    }

    public static function couponDiscount(string $code,int $subtotal): int {
        $stmt=db()->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) AND (max_uses IS NULL OR used_count<max_uses) LIMIT 1");
        $stmt->execute([$code]); $coupon=$stmt->fetch();
        if (!$coupon || $subtotal<(int)$coupon['min_order_toman']) return 0;
        return calculateCouponDiscount($coupon, $subtotal);
    }

    public static function wishlist(): void {
        $user=requireLogin();
        $stmt=db()->prepare('SELECT p.* FROM wishlists w JOIN products p ON p.id=w.product_id WHERE w.user_id=? AND p.is_active=1 ORDER BY w.created_at DESC');
        $stmt->execute([$user['id']]); render('wishlist',['title'=>'علاقه‌مندی‌ها','products'=>$stmt->fetchAll()]);
    }

    public static function toggleWishlist(): void {
        requirePost(); $user=requireLogin(); $id=(int)($_POST['product_id']??0);
        $check=db()->prepare('SELECT id FROM wishlists WHERE user_id=? AND product_id=?'); $check->execute([$user['id'],$id]);
        if ($check->fetchColumn()) db()->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?')->execute([$user['id'],$id]);
        else db()->prepare('INSERT IGNORE INTO wishlists (user_id,product_id) SELECT ?,id FROM products WHERE id=? AND is_active=1')->execute([$user['id'],$id]);
        $slug=''; $p=db()->prepare('SELECT slug FROM products WHERE id=?'); $p->execute([$id]); $slug=(string)$p->fetchColumn();
        redirect($slug!==''?'/product/'.$slug:'/wishlist');
    }

    public static function removeFromWishlist(): void {
        requirePost();
        $user = requireLogin();
        $id = (int)($_POST['product_id'] ?? 0);

        if ($id <= 0) {
            flash('error', 'محصول انتخاب‌شده معتبر نیست.');
            redirect('/wishlist');
        }

        // Scope deletion to the authenticated customer so another user's saved item is never affected.
        $stmt = db()->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?');
        $stmt->execute([(int)$user['id'], $id]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'محصول از علاقه‌مندی‌ها حذف شد.');
        } else {
            flash('error', 'این محصول در فهرست علاقه‌مندی‌های شما وجود ندارد.');
        }

        redirect('/wishlist');
    }

    public static function addReview(): void {
        requirePost(); $user=requireLogin(); $productId=(int)($_POST['product_id']??0); $rating=(int)($_POST['rating']??0); $comment=postString('comment',2000);
        if ($rating<1||$rating>5||$comment==='') { flash('error','امتیاز و متن دیدگاه را کامل کنید.'); redirect('/'); }
        $p=db()->prepare('SELECT id FROM products WHERE id=? AND is_active=1'); $p->execute([$productId]);
        if (!$p->fetchColumn()) { flash('error','محصول پیدا نشد.'); redirect('/shop'); }
        $purchased=db()->prepare("SELECT COUNT(*) FROM orders o JOIN order_items i ON i.order_id=o.id WHERE o.user_id=? AND i.product_id=? AND o.payment_status='paid'");
        $purchased->execute([$user['id'],$productId]); $verified=(int)$purchased->fetchColumn()>0?1:0;
        $stmt=db()->prepare('INSERT INTO reviews (product_id,user_id,rating,comment,status,verified_purchase) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),comment=VALUES(comment),status=\'pending\',verified_purchase=VALUES(verified_purchase)');
        $stmt->execute([$productId,$user['id'],$rating,$comment,'pending',$verified]);
        flash('success','دیدگاه شما پس از بررسی مدیر نمایش داده می‌شود.'); redirect('/product/'.(string)($_POST['slug']??''));
    }

    public static function account(): void {
        $user = requireCustomer();
        // Orders are visible only when their owner ID and email both match the active account.
        // Historical rows are backfilled by migration 1.0.14 only if they post-date account creation.
        $stmt = db()->prepare("SELECT o.*
            FROM orders o
            INNER JOIN users u ON u.id = o.user_id
            WHERE o.user_id = ?
              AND u.role = 'customer'
              AND u.email = ?
              AND o.created_at >= u.created_at
              AND o.customer_email = u.email
            ORDER BY o.created_at DESC
            LIMIT 30");
        $stmt->execute([(int)$user['id'], normalizeEmail((string)$user['email'])]);
        render('account', ['title' => 'حساب کاربری', 'user' => $user, 'orders' => $stmt->fetchAll()]);
    }

    public static function tracking(): void {
        $order=null; $error=null;
        if (isPost()) {
            requirePost();
            if (!consumeRequestRateLimit('order-tracking', 12, 900)) {
                http_response_code(429);
                $error='تعداد درخواست‌های پیگیری از این اتصال زیاد است. ۱۵ دقیقه دیگر دوباره تلاش کنید.';
                render('tracking',['title'=>'پیگیری سفارش','order'=>null,'error'=>$error]);
                return;
            }
            $number=postString('order_number',40); $phone=normalizePhone(postString('phone',30));
            $stmt=db()->prepare('SELECT order_number,status,payment_status,shipping_method,tracking_code,created_at FROM orders WHERE order_number=? AND phone=? LIMIT 1');
            $stmt->execute([$number,$phone]); $order=$stmt->fetch();
            if (!$order) $error='سفارشی با این شماره سفارش و موبایل پیدا نشد.';
        }
        render('tracking',['title'=>'پیگیری سفارش','order'=>$order,'error'=>$error]);
    }

    public static function contactPage(): void {
        render('contact',['title'=>'تماس با ما']);
    }

    public static function contactSubmit(): void {
        requirePost();
        if (!consumeRequestRateLimit('contact-submit', 5, 3600)) {
            flash('error','تعداد پیام‌های ارسالی از این اتصال زیاد است. یک ساعت دیگر دوباره تلاش کنید.');
            redirect('/contact');
        }
        $name=postString('name',160); $phone=normalizePhone(postString('phone',30)); $email=postString('email',180);
        $subject=postString('subject',220); $message=postString('message',3000);
        if($name===''||$subject===''||$message===''||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||($phone!==''&&!preg_match('/^09\d{9}$/',$phone))){
            flash('error','اطلاعات پیام را بررسی کنید.'); redirect('/contact');
        }
        db()->prepare("INSERT INTO contact_messages (name,phone,email,subject,message) VALUES (?,?,?,?,?)")->execute([$name,$phone?:null,$email?:null,$subject,$message]);
        flash('success','پیام شما ثبت شد. پشتیبانی فروشگاه آن را بررسی می‌کند.'); redirect('/contact');
    }

    public static function staticPage(string $page): void {
        $aboutDefault = 'ترنم پوست، فروشگاهی برای انتخاب و خرید محصولات مراقبت از پوست و زیبایی است. تلاش می‌کنیم تجربه‌ای ساده و آگاهانه از خرید محصولات مراقبتی فراهم کنیم.';
        $pages=[
            'about'=>['درباره ترنم پوست',(string)setting('about_text',$aboutDefault)],
            'contact'=>['تماس با ما','برای پیگیری سفارش یا پرسش درباره محصولات، از راه‌های ارتباطی درج‌شده توسط فروشگاه استفاده کنید.'],
            'faq'=>['پرسش‌های متداول','سفارش پس از تأیید پرداخت در پنل مدیریت ثبت می‌شود. کد رهگیری پس از ارسال توسط فروشگاه در حساب کاربری قرار می‌گیرد.'],
            'terms'=>['قوانین و شرایط خرید','ثبت سفارش به معنی پذیرش قیمت، شرایط ارسال، و سیاست‌های فروشگاه است. جزئیات نهایی باید توسط صاحب کسب‌وکار تکمیل شود.'],
            'privacy'=>['حریم خصوصی','اطلاعات تماس و نشانی صرفاً برای پردازش سفارش و خدمات پس از فروش استفاده می‌شود.'],
        ];
        $data=$pages[$page]??$pages['about'];
        $storeAddress = $page === 'about' ? trim((string)setting('store_address','')) : '';
        $storeHours = $page === 'about' ? trim((string)setting('store_hours','')) : '';
        $storeMapUrl = $page === 'about' ? trim((string)setting('store_map_url','')) : '';
        $storeMapValid = $storeMapUrl !== '' && filter_var($storeMapUrl,FILTER_VALIDATE_URL) && preg_match('~^https?://~i',$storeMapUrl);
        render('static',[
            'title'=>$data[0],
            'heading'=>$data[0],
            'body'=>$data[1],
            'showNote'=>$page!=='about',
            'isAbout'=>$page==='about',
            'storeAddress'=>$storeAddress,
            'storeHours'=>$storeHours,
            'storeMapUrl'=>$storeMapValid ? $storeMapUrl : '',
        ]);
    }
}
