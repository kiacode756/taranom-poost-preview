<?php
declare(strict_types=1);

final class AdminController {
    public static function dashboard(): void {
        requireAdmin(); $pdo=db();
        $stats=[
            'products'=>(int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn(),
            'orders'=>(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status<>'cancelled'")->fetchColumn(),
            'pending'=>(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending_payment'")->fetchColumn(),
            'manual_review'=>(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='manual_review'")->fetchColumn(),
            'sales'=>(int)$pdo->query("SELECT COALESCE(SUM(total_toman),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
            'customers'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
        ];
        $recent=$pdo->query('SELECT id,order_number,customer_name,total_toman,status,payment_status,created_at FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();
        render('admin/dashboard',['title'=>'داشبورد مدیریت','stats'=>$stats,'recent'=>$recent],'admin/layout');
    }

    public static function products(): void {
        requireAdmin();
        $products=db()->query('SELECT p.*,c.name AS category_name,b.name AS brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id ORDER BY p.created_at DESC')->fetchAll();
        render('admin/products',['title'=>'مدیریت محصولات','products'=>$products],'admin/layout');
    }

    public static function productForm(): void {
        requireAdmin(); $id=(int)($_GET['id']??0); $product=null;
        if ($id) { $s=db()->prepare('SELECT * FROM products WHERE id=?'); $s->execute([$id]); $product=$s->fetch(); if(!$product) { flash('error','محصول پیدا نشد.'); redirect('/admin/products'); } }
        $categoryRows=db()->query('SELECT id,name,slug,parent_id FROM categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll(); $categories=flattenCategoryTree(buildCategoryTree($categoryRows)); $brands=db()->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();
        $gallery=[];
        if ($id) { $g=db()->prepare('SELECT id,image_path,alt_text,sort_order FROM product_images WHERE product_id=? ORDER BY sort_order,id'); $g->execute([$id]); $gallery=$g->fetchAll(); }
        render('admin/product-form',['title'=>$id?'ویرایش محصول':'افزودن محصول','product'=>$product,'categories'=>$categories,'brands'=>$brands,'galleryImages'=>$gallery],'admin/layout');
    }

    public static function saveProduct(): void {
        requirePost(); requireAdmin();
        $id=(int)($_POST['id']??0); $name=postString('name',220); $priceRaw=postString('price_toman',40); $price=parseMoneyInput($priceRaw); $saleRaw=postString('sale_price_toman',40); $sale=$saleRaw!==''?parseMoneyInput($saleRaw):null;
        $stock=(int)digitsEn(postString('stock',20)); $category=(int)($_POST['category_id']??0); $originCountry=trim(postString('origin_country',20)); $brandSelection=trim((string)($_POST['brand_id']??'0')); $newBrandName=self::normalizeBrandName(postString('new_brand_name',120)); $brand=0; $brandCreated=false; $brandWasEntered=false;
        $sku=postString('sku',80); $short=postString('short_description',500); $description=postString('description',10000);
        $ingredients=postString('ingredients',5000); $usage=postString('usage_instructions',3000); $warnings=postString('warnings',3000);
        $skin=postString('skin_types',250); $volume=postString('volume',80); $active=isset($_POST['is_active'])?1:0; $featured=isset($_POST['is_featured'])?1:0;
        if (!in_array($originCountry, ['', 'iran', 'korea', 'other'], true)) { flash('error','کشور سازنده انتخاب‌شده معتبر نیست.'); redirect($id?'/admin/products/edit?id='.$id:'/admin/products/create'); }
        if ($name===''||$price===null||$price<=0||($saleRaw!==''&&$sale===null)||$stock<0||($sale!==null&&($sale<=0||$sale>=$price))) { flash('error','نام محصول، قیمت، موجودی یا قیمت تخفیفی معتبر نیست. مبلغ را فقط به‌صورت عدد صحیح تومان وارد کنید.'); redirect($id?'/admin/products/edit?id='.$id:'/admin/products/create'); }
        try {
            // Detect when PHP silently drops files because max_file_uploads is too low.
            $galleryExpectedCount = max(0, (int)($_POST['gallery_selected_count'] ?? 0));
            $galleryFiles = $_FILES['gallery'] ?? null;
            $galleryReceivedCount = (is_array($galleryFiles) && isset($galleryFiles['name']) && is_array($galleryFiles['name']))
                ? count($galleryFiles['name']) : 0;
            if ($galleryExpectedCount > $galleryReceivedCount) {
                $phpLimit = max(1, (int)ini_get('max_file_uploads'));
                throw new InvalidArgumentException('از ' . $galleryExpectedCount . ' تصویر انتخاب‌شده، فقط ' . $galleryReceivedCount . ' فایل به PHP رسیده است. مقدار max_file_uploads در php.ini فعلی ' . $phpLimit . ' است؛ آن را افزایش دهید و Apache را دوباره راه‌اندازی کنید.');
            }

            $image=null; if (!empty($_FILES['image']['name'])) $image=safeUpload($_FILES['image']);
            $pdo=db();
            $pdo->beginTransaction();

            // A manually typed brand takes priority over the dropdown selection.
            // This keeps brand creation usable even if client-side JavaScript is unavailable.
            if ($newBrandName !== '') {
                $brandWasEntered=true;
                $brand=self::findOrCreateBrandId($newBrandName,$brandCreated);
            } elseif ($brandSelection === '__new__') {
                throw new InvalidArgumentException('نام برند جدید را در کادر مربوط به برند وارد کنید.');
            } elseif ($brandSelection === '0' || $brandSelection === '') {
                $brand=0;
            } elseif (ctype_digit($brandSelection)) {
                $brand=(int)$brandSelection;
                if ($brand > 0) {
                    $brandCheck=$pdo->prepare('SELECT id FROM brands WHERE id=? LIMIT 1');
                    $brandCheck->execute([$brand]);
                    if (!$brandCheck->fetchColumn()) throw new InvalidArgumentException('برند انتخاب‌شده معتبر نیست.');
                }
            } else {
                throw new InvalidArgumentException('گزینه برند معتبر نیست.');
            }

            $slug=slugify($name);
            $oldSalePrice = null;
            $oldSaleExpiry = null;
            if ($id) {
                $old=db()->prepare('SELECT image_path,sale_price_toman,sale_expires_at FROM products WHERE id=?'); $old->execute([$id]); $oldRow=$old->fetch();
                if (!$oldRow) throw new InvalidArgumentException('محصول برای ویرایش پیدا نشد.');
                $oldImage=$oldRow['image_path'] ?? null;
                $oldSalePrice = $oldRow['sale_price_toman'] !== null ? (int)$oldRow['sale_price_toman'] : null;
                $oldSaleExpiry = $oldRow['sale_expires_at'] ?? null;
                if (!$image) $image=$oldImage ?: null;
                $slug .= '-'.$id;
            }

            // An unchanged discount preserves its original expiry. A 24-hour timer is
            // started only for a new discount, a changed sale price, or explicit renewal.
            $restartSaleTimer = isset($_POST['restart_sale_timer']);
            [$saleExpiresAt, $saleTimerRestarted] = self::resolveSaleExpiry(
                $id,
                $oldSalePrice,
                $oldSaleExpiry,
                $sale,
                $restartSaleTimer
            );

            if ($id) {
                $stmt=db()->prepare('UPDATE products SET category_id=?,brand_id=?,origin_country=?,name=?,slug=?,sku=?,short_description=?,description=?,ingredients=?,usage_instructions=?,warnings=?,skin_types=?,volume=?,price_toman=?,sale_price_toman=?,sale_expires_at=?,stock=?,image_path=?,is_featured=?,is_active=?,updated_at=NOW() WHERE id=?');
                $stmt->execute([$category?:null,$brand?:null,$originCountry,$name,$slug,$sku?:null,$short,$description,$ingredients,$usage,$warnings,$skin,$volume,$price,$sale,$saleExpiresAt,$stock,$image,$featured,$active,$id]);
                $productId=$id;
            } else {
                $stmt=db()->prepare('INSERT INTO products (category_id,brand_id,origin_country,name,slug,sku,short_description,description,ingredients,usage_instructions,warnings,skin_types,volume,price_toman,sale_price_toman,sale_expires_at,stock,image_path,is_featured,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$category?:null,$brand?:null,$originCountry,$name,$slug.'-'.bin2hex(random_bytes(2)),$sku?:null,$short,$description,$ingredients,$usage,$warnings,$skin,$volume,$price,$sale,$saleExpiresAt,$stock,$image,$featured,$active]);
                $productId=(int)$pdo->lastInsertId();
            }
            $pdo->commit();

            // Remove selected gallery images only when they belong to this product.
            $removeIds=$_POST['remove_gallery']??[];
            if (is_array($removeIds)) {
                foreach (array_slice($removeIds,0,20) as $removeId) {
                    $g=db()->prepare('SELECT image_path FROM product_images WHERE id=? AND product_id=?');
                    $g->execute([(int)$removeId,$productId]); $oldPath=$g->fetchColumn();
                    if ($oldPath) {
                        db()->prepare('DELETE FROM product_images WHERE id=? AND product_id=?')->execute([(int)$removeId,$productId]);
                        if (str_starts_with((string)$oldPath,'/uploads/products/')) @unlink(APP_ROOT . (string)$oldPath);
                    }
                }
            }

            // Process every gallery image received in this single form submission.
            // There is no application-level limit; PHP/hosting upload limits still apply.
            $galleryAdded = 0;
            $galleryFailures = [];
            if (is_array($galleryFiles) && isset($galleryFiles['name']) && is_array($galleryFiles['name'])) {
                $maxOrder=(int)db()->query('SELECT COALESCE(MAX(sort_order),0) FROM product_images WHERE product_id='.(int)$productId)->fetchColumn();
                $totalFiles=count($galleryFiles['name']);
                for ($i=0; $i<$totalFiles; $i++) {
                    if (($galleryFiles['error'][$i]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) continue;
                    $file=['name'=>$galleryFiles['name'][$i]??'','type'=>$galleryFiles['type'][$i]??'','tmp_name'=>$galleryFiles['tmp_name'][$i]??'','error'=>$galleryFiles['error'][$i]??UPLOAD_ERR_NO_FILE,'size'=>$galleryFiles['size'][$i]??0];
                    try {
                        $galleryPath=safeUpload($file);
                        if ($galleryPath) {
                            $ins=db()->prepare('INSERT INTO product_images (product_id,image_path,alt_text,sort_order) VALUES (?,?,?,?)');
                            $ins->execute([$productId,$galleryPath,$name,++$maxOrder]);
                            $galleryAdded++;
                        }
                    } catch (Throwable $uploadError) {
                        $galleryFailures[] = (string)($file['name'] ?? 'تصویر');
                        logApp('Gallery upload failed for product '.$productId.' / '.basename((string)($file['name'] ?? 'unknown')).': '.$uploadError->getMessage());
                    }
                }
            }
            $successMessage='محصول ذخیره شد.';
            if ($sale !== null && $saleTimerRestarted) {
                $successMessage .= ' اعتبار تخفیف از زمان ذخیره برای ۲۴ ساعت شروع شد.';
            } elseif ($sale !== null && $saleExpiresAt !== null) {
                $successMessage .= ' زمان پایان تخفیف قبلی حفظ شد و تمدید نشد.';
            } elseif ($sale !== null) {
                $successMessage .= ' قیمت تخفیفی ذخیره شد، اما زمان اعتبار برای آن فعال نیست؛ برای شروع ۲۴ ساعت، گزینه «شروع مجدد تخفیف» را انتخاب کنید.';
            } elseif ($oldSalePrice !== null) {
                $successMessage .= ' قیمت تخفیفی حذف شد.';
            }
            if ($galleryAdded > 0) $successMessage .= ' ' . $galleryAdded . ' تصویر گالری اضافه شد.';
            if ($galleryExpectedCount > 0 && $galleryAdded === 0 && !$galleryFailures) $successMessage .= ' تصویری برای گالری دریافت نشد.';
            if ($galleryFailures) $successMessage .= ' بارگذاری ' . count($galleryFailures) . ' تصویر ناموفق بود؛ حجم و فرمت آن‌ها را بررسی کنید.';
            if ($brandWasEntered) {
                $successMessage .= $brandCreated ? ' برند جدید نیز در فهرست برندها ثبت شد.' : ' برند واردشده از قبل وجود داشت و به محصول اختصاص داده شد.';
            }
            flash($galleryFailures ? 'info' : 'success',$successMessage);
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            logApp('Product save failed: '.$e->getMessage());
            $message=$e instanceof InvalidArgumentException ? $e->getMessage() : 'ذخیره محصول انجام نشد. ممکن است SKU تکراری باشد یا تصویر معتبر نباشد.';
            flash('error',$message);
        }
        redirect('/admin/products');
    }

    public static function deleteProduct(): void {
        requirePost(); requireAdmin(); $id=(int)($_POST['id']??0);
        db()->prepare('DELETE FROM products WHERE id=?')->execute([$id]); flash('success','محصول حذف شد.'); redirect('/admin/products');
    }

    public static function categories(): void {
        requireAdmin();
        $rows=db()->query('SELECT c.* FROM categories c ORDER BY sort_order,name')->fetchAll();
        $directCounts=db()->query('SELECT category_id,COUNT(*) AS total FROM products WHERE category_id IS NOT NULL GROUP BY category_id')->fetchAll();
        $countsByCategory=[]; foreach($directCounts as $countRow)$countsByCategory[(int)$countRow['category_id']]=(int)$countRow['total'];
        $categories=flattenCategoryTree(buildCategoryTree($rows));
        foreach($categories as &$categoryRow){$aggregate=0;foreach(categoryDescendantIds($rows,(int)$categoryRow['id']) as $descendantId)$aggregate+=$countsByCategory[$descendantId]??0;$categoryRow['product_count']=$aggregate;} unset($categoryRow);
        $brands=db()->query('SELECT b.*,(SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id) AS product_count FROM brands b ORDER BY name')->fetchAll();
        $brandBannerImages=brandBannerImageMap();
        foreach($brands as &$brandRow){$brandRow['banner_image_path']=$brandBannerImages[(int)$brandRow['id']]??'';} unset($brandRow);
        render('admin/categories',['title'=>'دسته‌بندی‌ها و برندها','categories'=>$categories,'brands'=>$brands],'admin/layout');
    }

    public static function saveCategory(): void {
        requirePost(); requireAdmin();
        $name=postString('name',120); $parentId=max(0,(int)($_POST['parent_id']??0));
        if($name===''){flash('error','نام دسته‌بندی الزامی است.');redirect('/admin/categories');}
        if($parentId>0){
            $rows=db()->query('SELECT id,parent_id,name FROM categories ORDER BY sort_order,name')->fetchAll();
            $flat=flattenCategoryTree(buildCategoryTree($rows));
            $depth=categoryDepth($flat,$parentId);
            if($depth<0){flash('error','دسته‌بندی والد معتبر نیست.');redirect('/admin/categories');}
            if($depth>=2){flash('error','حداکثر سه سطح دسته‌بندی پشتیبانی می‌شود. یک دسته والد سطح بالاتر انتخاب کنید.');redirect('/admin/categories');}
        }
        $parentValue=$parentId?:null;
        $sortStmt=db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories WHERE parent_id <=> ?');
        $sortStmt->execute([$parentValue]);
        $nextSort=(int)$sortStmt->fetchColumn();
        $slug=slugify($name).'-'.bin2hex(random_bytes(3));
        db()->prepare('INSERT INTO categories (name,slug,parent_id,sort_order) VALUES (?,?,?,?)')->execute([$name,$slug,$parentValue,$nextSort]);
        flash('success','دسته‌بندی اضافه شد.');redirect('/admin/categories');
    }
    public static function saveBrand(): void {
        requirePost(); requireAdmin(); $name=self::normalizeBrandName(postString('name',120)); if($name===''){flash('error','نام برند الزامی است.');redirect('/admin/categories');}
        $created=false; self::findOrCreateBrandId($name,$created);
        flash($created?'success':'info',$created?'برند اضافه شد.':'این برند از قبل در فهرست وجود دارد.');
        redirect('/admin/categories');
    }

    public static function saveBrandBanner(): void {
        requirePost();
        requireAdmin();

        $brandId = max(0, (int)($_POST['brand_id'] ?? 0));
        $brandCheck = db()->prepare('SELECT id FROM brands WHERE id=? LIMIT 1');
        $brandCheck->execute([$brandId]);
        if (!$brandCheck->fetchColumn()) {
            flash('error', 'برند انتخاب‌شده پیدا نشد.');
            redirect('/admin/categories');
        }

        $images = brandBannerImageMap();
        $oldPath = $images[$brandId] ?? null;
        $newPath = null;
        $removeRequested = (string)($_POST['remove_banner_image'] ?? '') === '1';

        try {
            $newPath = safeUpload($_FILES['banner_image'] ?? [], 'brands');
            if ($newPath !== null) {
                $images[$brandId] = $newPath;
            } elseif ($removeRequested) {
                unset($images[$brandId]);
            } else {
                flash('info', 'برای ذخیره، یک تصویر انتخاب کنید یا گزینه حذف بنر فعلی را فعال کنید.');
                redirect('/admin/categories');
            }

            storeBrandBannerImageMap($images);
            $currentPath = $images[$brandId] ?? null;
            if ($oldPath !== null && $oldPath !== $currentPath) {
                removeBrandBannerImageFile($oldPath);
            }

            logAdminAudit('brand.banner.updated', 'brand', $brandId);
            flash('success', $newPath !== null ? 'تصویر بنر برند ذخیره شد.' : 'بنر برند حذف شد.');
        } catch (Throwable $e) {
            if ($newPath !== null) removeBrandBannerImageFile($newPath);
            logApp('Brand banner update failed for brand ' . $brandId . ': ' . get_class($e));
            flash('error', 'ذخیره تصویر برند انجام نشد. فرمت و حجم فایل را بررسی کنید.');
        }

        redirect('/admin/categories');
    }

    private static function normalizeBrandName(string $name): string {
        $name=str_replace(['ي','ك'],['ی','ک'],trim($name));
        $name=preg_replace('/[\p{Z}\s]+/u',' ',$name) ?? trim($name);
        return trim($name);
    }

    /** Return an existing brand id or create it once for reuse by later products. */
    private static function findOrCreateBrandId(string $name, bool &$created): int {
        $created=false;
        $pdo=db();
        $find=$pdo->prepare('SELECT id FROM brands WHERE name=? ORDER BY id ASC LIMIT 1');
        $find->execute([$name]);
        $existing=(int)($find->fetchColumn() ?: 0);
        if ($existing > 0) return $existing;

        $slug=slugify($name).'-'.bin2hex(random_bytes(3));
        $insert=$pdo->prepare('INSERT INTO brands (name,slug) VALUES (?,?)');
        $insert->execute([$name,$slug]);
        $created=true;
        return (int)$pdo->lastInsertId();
    }
    public static function deleteCategory(): void { requirePost();requireAdmin();db()->prepare('DELETE FROM categories WHERE id=?')->execute([(int)($_POST['id']??0)]);flash('success','دسته‌بندی حذف شد.');redirect('/admin/categories'); }
    public static function deleteBrand(): void {
        requirePost();
        requireAdmin();
        $id = max(0, (int)($_POST['id'] ?? 0));
        $images = brandBannerImageMap();
        $oldPath = $images[$id] ?? null;
        unset($images[$id]);

        $pdo = db();
        try {
            $pdo->beginTransaction();
            storeBrandBannerImageMap($images);
            $pdo->prepare('DELETE FROM brands WHERE id=?')->execute([$id]);
            $pdo->commit();
            if ($oldPath !== null) removeBrandBannerImageFile($oldPath);
            logAdminAudit('brand.deleted', 'brand', $id);
            flash('success', 'برند حذف شد.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            logApp('Brand deletion failed for brand ' . $id . ': ' . get_class($e));
            flash('error', 'حذف برند انجام نشد. دوباره تلاش کنید.');
        }
        redirect('/admin/categories');
    }

    public static function orders(): void {
        requireAdmin(); $status=trim((string)($_GET['status']??'')); $sql='SELECT * FROM orders'; $params=[];
        if ($status!=='') {$sql.=' WHERE status=?';$params[]=$status;} $sql.=' ORDER BY created_at DESC LIMIT 200';
        $s=db()->prepare($sql);$s->execute($params);render('admin/orders',['title'=>'مدیریت سفارش‌ها','orders'=>$s->fetchAll(),'currentStatus'=>$status],'admin/layout');
    }
    public static function orderView(): void {
        requireAdmin(); $id=(int)($_GET['id']??0); $s=db()->prepare('SELECT * FROM orders WHERE id=?');$s->execute([$id]);$order=$s->fetch();
        if(!$order){flash('error','سفارش پیدا نشد.');redirect('/admin/orders');}
        $i=db()->prepare('SELECT * FROM order_items WHERE order_id=?');$i->execute([$id]);
        $p=db()->prepare('SELECT id,provider,authority,reference_id,amount_toman,status,gateway_message,created_at,updated_at FROM payments WHERE order_id=? ORDER BY id DESC LIMIT 3');$p->execute([$id]);
        render('admin/order-view',['title'=>'جزئیات سفارش '.$order['order_number'],'order'=>$order,'items'=>$i->fetchAll(),'payments'=>$p->fetchAll()],'admin/layout');
    }
    public static function updateOrder(): void {
        requirePost();
        requireAdmin();
        $id=(int)($_POST['id']??0);
        $status=postString('status',30);
        $tracking=postString('tracking_code',100);
        $allowed=['pending_payment','processing','shipped','completed','cancelled','manual_review'];
        if ($id < 1 || !in_array($status,$allowed,true)) {
            flash('error','اطلاعات وضعیت سفارش معتبر نیست. استرداد وجه باید پس از انجام واقعی آن خارج از این فرم ثبت شود.');
            redirect('/admin/orders');
        }

        $pdo=db();
        try {
            // Serialize admin changes with payment callbacks and the expiration job.
            // The order row is always locked before its product/coupon reservations.
            $pdo->beginTransaction();
            $s=$pdo->prepare('SELECT status,payment_status,stock_released,coupon_code,coupon_released FROM orders WHERE id=? FOR UPDATE');
            $s->execute([$id]);
            $old=$s->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                $pdo->rollBack();
                flash('error','سفارش پیدا نشد.');
                redirect('/admin/orders');
            }

            $paid=((string)$old['payment_status']==='paid');
            $allowedForPayment=$paid
                ? ['processing','shipped','completed','manual_review']
                : (((string)$old['payment_status']==='unpaid')
                    ? ['pending_payment','cancelled','manual_review']
                    : ['cancelled','manual_review']);

            // A cancelled order has already released inventory/coupon reservations.
            // It must not be reopened by changing only its status field.
            if ((string)$old['status']==='cancelled') $allowedForPayment=['cancelled'];

            if (!in_array($status,$allowedForPayment,true)) {
                $pdo->rollBack();
                flash('error',$paid
                    ? 'برای سفارش پرداخت‌شده، فقط وضعیت آماده‌سازی، ارسال، تکمیل یا بررسی مدیر مجاز است.'
                    : 'این تغییر وضعیت برای سفارش پرداخت‌نشده مجاز نیست؛ سفارش لغوشده را نمی‌توان دوباره باز کرد.');
                redirect('/admin/orders/view?id='.$id);
            }

            if ($status==='cancelled' && (string)$old['status']!=='cancelled') {
                if ($paid) {
                    throw new RuntimeException('سفارش پرداخت‌شده از این مسیر قابل لغو نیست.');
                }
                if (!(int)$old['stock_released']) {
                    $items=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL ORDER BY product_id ASC');
                    $items->execute([$id]);
                    $restore=$pdo->prepare('UPDATE products SET stock=stock+?,updated_at=NOW() WHERE id=?');
                    foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $item) {
                        $restore->execute([(int)$item['quantity'],(int)$item['product_id']]);
                    }
                    $pdo->prepare('UPDATE orders SET stock_released=1 WHERE id=?')->execute([$id]);
                }
                if (!empty($old['coupon_code']) && !(int)$old['coupon_released']) {
                    $pdo->prepare('UPDATE coupons SET used_count=GREATEST(0,used_count-1) WHERE code=?')->execute([$old['coupon_code']]);
                    $pdo->prepare('UPDATE orders SET coupon_released=1 WHERE id=?')->execute([$id]);
                }
            }

            $pdo->prepare('UPDATE orders SET status=?,tracking_code=?,updated_at=NOW() WHERE id=?')
                ->execute([$status,$tracking?:null,$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            logApp('Admin order update failed for '.$id.': '.$e->getMessage());
            flash('error','تغییر وضعیت سفارش انجام نشد. صفحه را تازه‌سازی کنید و دوباره بررسی کنید.');
            redirect('/admin/orders/view?id='.$id);
        }

        flash('success','وضعیت سفارش به‌روزرسانی شد.');
        redirect('/admin/orders/view?id='.$id);
    }

    public static function customers(): void {
        requireAdmin();$rows=db()->query("SELECT u.id,u.name,u.email,(SELECT o.phone FROM orders o WHERE o.user_id=u.id ORDER BY o.created_at DESC LIMIT 1) AS last_order_phone,u.created_at,(SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) AS order_count FROM users u WHERE u.role='customer' ORDER BY u.created_at DESC LIMIT 300")->fetchAll();
        render('admin/customers',['title'=>'مشتریان','customers'=>$rows],'admin/layout');
    }
    public static function coupons(): void {
        requireAdmin();$coupons=db()->query('SELECT * FROM coupons ORDER BY created_at DESC')->fetchAll();render('admin/coupons',['title'=>'کدهای تخفیف','coupons'=>$coupons],'admin/layout');
    }
    public static function saveCoupon(): void {
        requirePost();
        requireAdmin();
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', postString('code', 60)) ?? '');
        $type = postString('discount_type', 15);
        $valueRaw = postString('discount_value', 40);
        $minRaw = postString('min_order_toman', 40);
        $maxRaw = digitsEn(postString('max_uses', 20));
        $maxUses = $maxRaw !== '' && ctype_digit($maxRaw) ? (int)$maxRaw : null;

        if ($code === '') {
            flash('error', 'کد تخفیف را وارد کنید؛ فقط حروف لاتین، عدد، خط تیره و زیرخط پذیرفته می‌شود.');
            redirect('/admin/coupons');
        }
        if (!in_array($type, ['percent', 'fixed'], true)) {
            flash('error', 'نوع تخفیف را انتخاب کنید.');
            redirect('/admin/coupons');
        }

        if ($type === 'percent') {
            $value = parsePercentInput($valueRaw);
            if ($value === null) {
                flash('error', 'درصد تخفیف را بین ۰٫۰۱ تا ۱۰۰ و با حداکثر دو رقم اعشار وارد کنید؛ مثال: ۱۰ یا ۱۰٫۵.');
                redirect('/admin/coupons');
            }
        } else {
            $value = parseMoneyInput($valueRaw);
            if ($value === null || $value < 1) {
                flash('error', 'مبلغ تخفیف ثابت را به تومان و بدون اعشار وارد کنید؛ مثال: ۱۵۰٬۰۰۰.');
                redirect('/admin/coupons');
            }
        }

        $min = parseMoneyInput($minRaw);
        if ($min === null) {
            flash('error', 'حداقل مبلغ سفارش باید عدد صحیح تومان باشد؛ اعشار وارد نکنید. برای بدون حداقل، عدد ۰ را وارد کنید.');
            redirect('/admin/coupons');
        }
        if ($maxRaw !== '' && ($maxUses === null || $maxUses < 1)) {
            flash('error', 'حداکثر دفعات استفاده باید یک عدد صحیح بزرگ‌تر از صفر باشد.');
            redirect('/admin/coupons');
        }

        try {
            db()->prepare('INSERT INTO coupons (code,discount_type,discount_value,min_order_toman,max_uses) VALUES (?,?,?,?,?)')->execute([$code, $type, $value, $min, $maxUses]);
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                flash('error', 'این کد تخفیف قبلاً ثبت شده است. یک کد دیگر انتخاب کنید.');
            } else {
                logApp('Coupon create failed: ' . $e->getMessage());
                flash('error', 'ذخیره کد تخفیف انجام نشد. گزارش خطا در پوشه لاگ ثبت شد.');
            }
            redirect('/admin/coupons');
        }
        flash('success', 'کد تخفیف ایجاد شد.');
        redirect('/admin/coupons');
    }
    public static function toggleCoupon(): void {requirePost();requireAdmin();db()->prepare('UPDATE coupons SET is_active=1-is_active WHERE id=?')->execute([(int)($_POST['id']??0)]);flash('success','وضعیت کد تخفیف تغییر کرد.');redirect('/admin/coupons');}
    public static function reviews(): void {requireAdmin();$rows=db()->query('SELECT r.*,p.name AS product_name,u.name AS customer_name FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC LIMIT 200')->fetchAll();render('admin/reviews',['title'=>'مدیریت دیدگاه‌ها','reviews'=>$rows],'admin/layout');}
    public static function updateReview(): void {requirePost();requireAdmin();$id=(int)($_POST['id']??0);$status=postString('status',15);if(!in_array($status,['approved','rejected','pending'],true)){flash('error','وضعیت نامعتبر است.');redirect('/admin/reviews');}db()->prepare('UPDATE reviews SET status=? WHERE id=?')->execute([$status,$id]);flash('success','دیدگاه به‌روزرسانی شد.');redirect('/admin/reviews');}

    public static function team(): void {
        requireAdmin();
        $admins=db()->query("SELECT id,username,name,created_at FROM users WHERE role='admin' ORDER BY created_at ASC")->fetchAll();
        render('admin/team',['title'=>'مدیران فروشگاه','admins'=>$admins],'admin/layout');
    }
    public static function createAdmin(): void {
        requirePost(); requireAdmin();
        $username=postString('username',80); $name=postString('name',160); $password=(string)($_POST['password']??'');
        if(!preg_match('/^[A-Za-z0-9._-]{4,80}$/',$username)||$name===''||strlen($password)<12||strlen($password)>72){flash('error','نام کاربری باید حداقل ۴ نویسه لاتین باشد و رمز مدیر باید بین ۱۲ تا ۷۲ بایت باشد.');redirect('/admin/team');}
        try { db()->prepare("INSERT INTO users (username,name,password_hash,role) VALUES (?,?,?,'admin')")->execute([$username,$name,password_hash($password,PASSWORD_DEFAULT)]); flash('success','حساب مدیر جدید ساخته شد.'); }
        catch(Throwable $e) { flash('error','ساخت حساب انجام نشد؛ ممکن است نام کاربری تکراری باشد.'); }
        redirect('/admin/team');
    }
    public static function messages(): void {
        requireAdmin(); $messages=db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 300')->fetchAll();
        render('admin/messages',['title'=>'پیام‌های تماس','messages'=>$messages],'admin/layout');
    }
    public static function updateMessage(): void {
        requirePost(); requireAdmin(); $id=(int)($_POST['id']??0); $status=postString('status',15);
        if(!in_array($status,['new','read','closed'],true)){flash('error','وضعیت پیام نامعتبر است.');redirect('/admin/messages');}
        db()->prepare('UPDATE contact_messages SET status=? WHERE id=?')->execute([$status,$id]); flash('success','وضعیت پیام به‌روزرسانی شد.');redirect('/admin/messages');
    }


    /** Load homepage hero slides from the existing settings store. */
    private static function heroSlides(): array {
        $decoded = json_decode((string)setting('home_slides', '[]'), true);
        if (!is_array($decoded)) return [];
        $slides = array_values(array_filter($decoded, static fn($slide) => is_array($slide) && !empty($slide['id'])));
        usort($slides, static function(array $a, array $b): int {
            return ((int)($a['sort_order'] ?? 0) <=> (int)($b['sort_order'] ?? 0)) ?: strcmp((string)$a['id'], (string)$b['id']);
        });
        return array_slice($slides, 0, 20);
    }

    private static function slideLinkIsValid(string $link): bool {
        if ($link === '' || preg_match('/[\\\\\x00-\x1F\x7F]/', $link)) return false;
        if (str_starts_with($link, '/') && !str_starts_with($link, '//')) return true;
        if (!filter_var($link, FILTER_VALIDATE_URL)) return false;
        $parts = parse_url($link);
        return is_array($parts) && strtolower((string)($parts['scheme'] ?? '')) === 'https' && !empty($parts['host']);
    }

    private static function saveHeroSlides(array $slides): void {
        usort($slides, static function(array $a, array $b): int {
            return ((int)($a['sort_order'] ?? 0) <=> (int)($b['sort_order'] ?? 0)) ?: strcmp((string)$a['id'], (string)$b['id']);
        });
        setSetting('home_slides', json_encode(array_values($slides), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    public static function slides(): void {
        requireAdmin();
        $slides = self::heroSlides();
        $editId = trim((string)($_GET['id'] ?? ''));
        $editing = null;
        if ($editId !== '') {
            foreach ($slides as $slide) {
                if (hash_equals((string)$slide['id'], $editId)) { $editing = $slide; break; }
            }
            if (!$editing) { flash('error', 'اسلاید موردنظر پیدا نشد.'); redirect('/admin/slides'); }
        }
        render('admin/slides', ['title'=>'مدیریت اسلایدهای صفحه اصلی', 'slides'=>$slides, 'editing'=>$editing], 'admin/layout');
    }

    public static function saveSlide(): void {
        requirePost(); requireAdmin();
        $slides = self::heroSlides();
        $id = trim((string)($_POST['slide_id'] ?? ''));
        $existingIndex = null;
        foreach ($slides as $index => $slide) {
            if ($id !== '' && hash_equals((string)$slide['id'], $id)) { $existingIndex = $index; break; }
        }
        if ($id !== '' && $existingIndex === null) { flash('error', 'اسلاید برای ویرایش پیدا نشد.'); redirect('/admin/slides'); }
        if ($id === '' && count($slides) >= 20) { flash('error', 'حداکثر ۲۰ اسلاید قابل مدیریت است. ابتدا یک اسلاید قدیمی را حذف کنید.'); redirect('/admin/slides'); }

        $title = postString('title', 180);
        $subtitle = postString('subtitle', 500);
        $buttonText = postString('button_text', 80);
        $manualLink = trim((string)($_POST['link_url'] ?? '/shop'));
        $link = $manualLink;
        $countryTarget = trim(postString('country_target', 20));
        $alt = postString('alt_text', 220);
        $sortOrderRaw = digitsEn(postString('sort_order', 12));
        $sortOrder = $sortOrderRaw === '' ? (count($slides) + 1) * 10 : (int)$sortOrderRaw;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($buttonText === '') $buttonText = 'مشاهده محصولات';
        $countryTargetLinks = ['iran'=>'/shop?country=iran', 'korea'=>'/shop?country=korea', 'other'=>'/shop?country=other'];
        if (!array_key_exists($countryTarget, array_merge([''=>null], $countryTargetLinks))) { flash('error', 'کشور مقصد بنر معتبر نیست.'); redirect('/admin/slides'.($id!==''?'?id='.rawurlencode($id):'')); }
        if ($manualLink === '') $manualLink = '/shop';
        if (!self::slideLinkIsValid($manualLink)) { flash('error', 'لینک دستی باید آدرس داخلی سایت یا لینک امن HTTPS باشد.'); redirect('/admin/slides'.($id!==''?'?id='.rawurlencode($id):'')); }
        // Selecting a manufacturer country generates a safe internal shop filter URL.
        $link = $countryTarget !== '' ? $countryTargetLinks[$countryTarget] : $manualLink;
        if ($sortOrder < 0 || $sortOrder > 9999) { flash('error', 'ترتیب نمایش باید بین صفر تا ۹۹۹۹ باشد.'); redirect('/admin/slides'.($id!==''?'?id='.rawurlencode($id):'')); }

        $oldImage = $existingIndex !== null ? (string)($slides[$existingIndex]['image_path'] ?? '') : '';
        $oldMobileImage = $existingIndex !== null ? (string)($slides[$existingIndex]['mobile_image_path'] ?? '') : '';
        $newImage = null;
        $newMobileImage = null;
        try {
            $uploaded = $_FILES['image'] ?? [];
            $newImage = safeUpload($uploaded, 'slides');
            $uploadedMobile = $_FILES['mobile_image'] ?? [];
            $newMobileImage = safeUpload($uploadedMobile, 'slides');
            $imagePath = $newImage ?: $oldImage;
            $mobileImagePath = $newMobileImage ?: $oldMobileImage;
            $draftOnly = $imagePath === '' && $mobileImagePath === '';
            if ($draftOnly) $isActive = 0;
            if ($alt === '') $alt = $title !== '' ? $title : 'بنر اسلایدی ترنم پوست';

            $record = [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(8)),
                'title' => $title,
                'subtitle' => $subtitle,
                'button_text' => $buttonText,
                'country_target' => $countryTarget,
                'manual_link_url' => $manualLink,
                'link_url' => $link,
                'image_path' => $imagePath,
                'mobile_image_path' => $mobileImagePath,
                'alt_text' => $alt,
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($existingIndex !== null) $slides[$existingIndex] = $record;
            else $slides[] = $record;
            self::saveHeroSlides($slides);

            if ($newImage && $oldImage !== '' && str_starts_with($oldImage, '/uploads/slides/')) {
                $oldFile = APP_ROOT . $oldImage;
                if (is_file($oldFile)) @unlink($oldFile);
            }
            if ($newMobileImage && $oldMobileImage !== '' && str_starts_with($oldMobileImage, '/uploads/slides/')) {
                $oldMobileFile = APP_ROOT . $oldMobileImage;
                if (is_file($oldMobileFile) && $oldMobileFile !== (APP_ROOT . $mobileImagePath)) @unlink($oldMobileFile);
            }
            flash('success', $draftOnly
                ? 'قالب بنر به‌صورت پیش‌نویس ذخیره شد. پس از افزودن تصویر، آن را فعال کنید.'
                : ($existingIndex !== null ? 'اسلاید ویرایش شد.' : 'اسلاید جدید اضافه شد.'));
        } catch (Throwable $e) {
            if ($newImage && str_starts_with($newImage, '/uploads/slides/')) { $newFile = APP_ROOT . $newImage; if (is_file($newFile)) @unlink($newFile); }
            if ($newMobileImage && str_starts_with($newMobileImage, '/uploads/slides/')) { $newMobileFile = APP_ROOT . $newMobileImage; if (is_file($newMobileFile)) @unlink($newMobileFile); }
            logApp('Hero slide save failed: '.$e->getMessage());
            flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'ذخیره اسلاید انجام نشد. گزارش خطا ثبت شد.');
        }
        redirect('/admin/slides');
    }

    public static function deleteSlide(): void {
        requirePost(); requireAdmin();
        $id = trim((string)($_POST['slide_id'] ?? ''));
        $slides = self::heroSlides();
        $remaining = [];
        $removed = null;
        foreach ($slides as $slide) {
            if ($id !== '' && hash_equals((string)$slide['id'], $id)) $removed = $slide;
            else $remaining[] = $slide;
        }
        if (!$removed) { flash('error', 'اسلاید موردنظر پیدا نشد.'); redirect('/admin/slides'); }
        try {
            self::saveHeroSlides($remaining);
            $paths = array_unique([(string)($removed['image_path'] ?? ''), (string)($removed['mobile_image_path'] ?? '')]);
            foreach ($paths as $path) {
                if (str_starts_with($path, '/uploads/slides/')) { $file = APP_ROOT . $path; if (is_file($file)) @unlink($file); }
            }
            flash('success', 'اسلاید حذف شد.');
        } catch (Throwable $e) {
            logApp('Hero slide delete failed: '.$e->getMessage());
            flash('error', 'حذف اسلاید انجام نشد.');
        }
        redirect('/admin/slides');
    }

    public static function toggleSlide(): void {
        requirePost(); requireAdmin();
        $id = trim((string)($_POST['slide_id'] ?? ''));
        $slides = self::heroSlides();
        $found = false;
        foreach ($slides as &$slide) {
            if ($id !== '' && hash_equals((string)$slide['id'], $id)) {
                $slide['is_active'] = empty($slide['is_active']) ? 1 : 0;
                $slide['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }
        unset($slide);
        if (!$found) { flash('error', 'اسلاید موردنظر پیدا نشد.'); redirect('/admin/slides'); }
        try { self::saveHeroSlides($slides); flash('success', 'وضعیت نمایش اسلاید تغییر کرد.'); }
        catch (Throwable $e) { logApp('Hero slide toggle failed: '.$e->getMessage()); flash('error', 'تغییر وضعیت اسلاید انجام نشد.'); }
        redirect('/admin/slides');
    }

    public static function settings(): void {
        requireAdmin();
        $defaults = [
            'about_text' => 'ترنم پوست، فروشگاهی برای انتخاب و خرید محصولات مراقبت از پوست و زیبایی است. تلاش می‌کنیم تجربه‌ای ساده و آگاهانه از خرید محصولات مراقبتی فراهم کنیم.',
        ];
        $keys = ['store_phone','store_instagram','store_bale','contact_email','about_text','store_address','store_hours','store_map_url','post_fee_toman','tipax_fee_toman','free_over_toman'];
        $values = [];
        foreach ($keys as $key) $values[$key] = setting($key, $defaults[$key] ?? '');
        $values['store_palette'] = storePalette();
        render('admin/settings',['title'=>'تنظیمات فروشگاه','values'=>$values],'admin/layout');
    }

    public static function saveSettings(): void {
        requirePost();
        requireAdmin();
        $keys = [
            'store_phone'=>100,
            'store_instagram'=>200,
            'store_bale'=>220,
            'contact_email'=>160,
            'about_text'=>4000,
            'store_address'=>800,
            'store_hours'=>240,
            'store_map_url'=>500,
            'post_fee_toman'=>40,
            'tipax_fee_toman'=>40,
            'free_over_toman'=>40,
        ];
        $values = [];
        foreach ($keys as $key=>$max) {
            $value = postString($key,$max);
            if (str_ends_with($key,'_toman')) {
                $amount = parseMoneyInput($value);
                if ($amount === null) {
                    flash('error','هزینه‌های ارسال و حداقل سفارش باید عدد صحیح و بدون اعشار باشند.');
                    redirect('/admin/settings');
                }
                $value = (string)$amount;
            }
            $values[$key] = $value;
        }
        if ($values['contact_email'] !== '' && !filter_var($values['contact_email'],FILTER_VALIDATE_EMAIL)) {
            flash('error','آدرس ایمیل معتبر نیست.');
            redirect('/admin/settings');
        }
        if ($values['store_instagram'] !== '' && instagramProfileUrl($values['store_instagram']) === '') {
            flash('error','شناسه یا پیوند اینستاگرام معتبر نیست.');
            redirect('/admin/settings');
        }
        if ($values['store_bale'] !== '' && baleProfileUrl($values['store_bale']) === '') {
            flash('error','شناسه یا پیوند بله معتبر نیست. فقط شناسه، دعوت‌نامه یا پیوند ble.ir پذیرفته می‌شود.');
            redirect('/admin/settings');
        }
        if ($values['store_map_url'] !== '' && (!filter_var($values['store_map_url'],FILTER_VALIDATE_URL) || !preg_match('~^https?://~i',$values['store_map_url']))) {
            flash('error','لینک نقشه باید یک آدرس معتبر با شروع http:// یا https:// باشد.');
            redirect('/admin/settings');
        }
        $palette = postString('store_palette',20);
        if (!in_array($palette,['green','blue','burgundy'],true)) {
            flash('error','پالت رنگی انتخاب‌شده معتبر نیست.');
            redirect('/admin/settings');
        }
        $values['store_palette'] = $palette;
        foreach ($values as $key=>$value) setSetting($key,$value);
        flash('success','تنظیمات فروشگاه ذخیره شد.');
        redirect('/admin/settings');
    }
    /**
     * Decide whether saving a product starts/restarts its 24-hour discount.
     * Returns [expiry timestamp or null, whether this save restarted the timer].
     */
    private static function resolveSaleExpiry(
        int $productId,
        ?int $oldSalePrice,
        ?string $oldSaleExpiry,
        ?int $newSalePrice,
        bool $explicitRenewal
    ): array {
        if ($newSalePrice === null) {
            return [null, false];
        }

        $salePriceChanged = $productId < 1 || $oldSalePrice === null || $oldSalePrice !== $newSalePrice;
        $restart = $salePriceChanged || $explicitRenewal;
        if ($restart) {
            return [date('Y-m-d H:i:s', time() + 86400), true];
        }

        // Preserve NULL as NULL; never activate a legacy discount on an unrelated edit.
        return [$oldSaleExpiry !== null ? (string)$oldSaleExpiry : null, false];
    }

}
