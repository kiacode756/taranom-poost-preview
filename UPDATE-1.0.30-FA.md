# به‌روزرسانی ترنم پوست نسخه 1.0.30

## قابلیت جدید
- فیلد «کشور سازنده» به فرم افزودن/ویرایش محصول اضافه شد: ایران، کره جنوبی، سایر کشورها یا نامشخص.
- در مدیریت اسلایدهای صفحه اصلی می‌توان کشور مقصد را انتخاب کرد. انتخاب کشور، لینک بنر را به‌صورت خودکار به `/shop?country=iran` یا `/shop?country=korea` و ... تنظیم می‌کند.
- صفحه مقصد فقط محصولات فعال با همان کشور سازنده را نمایش می‌دهد. دسته‌بندی‌های مرتبط با همان محصولات در فیلتر دسته‌بندی باقی می‌مانند؛ برند و نوع پوست نیز قابل فیلتر هستند.
- لینک دستی بنر جداگانه ذخیره می‌شود؛ با حذف انتخاب کشور، لینک دستی قبلی دوباره فعال می‌شود و URL تولیدشده خودکار به‌اشتباه باقی نمی‌ماند.

## نکته درباره محصولات فعلی
پس از Migration، کشور محصولات قبلی به‌صورت «نامشخص» باقی می‌ماند. برای اینکه در صفحه محصولات ایرانی/کره‌ای ظاهر شوند، از پنل مدیریت هر محصول را ویرایش و کشور واقعی سازنده‌اش را تعیین کنید. کشور را از روی برند حدس نزنید؛ کشور سازنده خود محصول را ثبت کنید.

## نصب
1. از پوشه پروژه و دیتابیس `taranom_store` پشتیبان بگیرید.
2. فایل `database/migrations/1.0.30-product-origin-country.sql` را در phpMyAdmin روی دیتابیس `taranom_store` فقط یک‌بار اجرا کنید.
3. سپس محتویات ZIP به‌روزرسانی را در `D:\laragon\www\taranom-poost-v1` کپی و فایل‌ها را Replace کنید.
4. فایل `config/config.php`، پوشه `uploads` و دیتابیس را حذف یا جایگزین نکنید.
5. در Firefox با `Ctrl + F5` فروشگاه و پنل مدیریت را تازه‌سازی کنید.

## بررسی Migration
```sql
SHOW COLUMNS FROM products LIKE 'origin_country';
SHOW INDEX FROM products WHERE Key_name = 'idx_products_country_active';
```
باید ستون `origin_country` و ایندکس `idx_products_country_active` دیده شوند. Migration را دوباره اجرا نکنید.

## فایل‌های مهم تغییرکرده
- `app/controllers/AdminController.php`
- `app/controllers/StoreController.php`
- `app/views/admin/product-form.php`
- `app/views/admin/products.php`
- `app/views/admin/slides.php`
- `app/views/shop.php`
- `database/schema.sql` و migration جدید
