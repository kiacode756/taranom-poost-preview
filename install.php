<?php
declare(strict_types=1);
$configuredPath = getenv('TARANOM_CONFIG_PATH');
$configPath = (is_string($configuredPath) && trim($configuredPath) !== '')
    ? trim($configuredPath)
    : __DIR__ . '/config/config.php';
$error=''; $done=false; $appUrl='';
$directHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
$railwayProxyHttps = getenv('RAILWAY_PROJECT_ID') !== false
    && strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))) === 'https';
$httpsRequest = $directHttps || $railwayProxyHttps;
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (!$httpsRequest) {
    // Do not render the installer form on HTTP: its SMTP/admin/database fields contain secrets.
    http_response_code(403);
    exit('نصب‌کننده فقط از طریق HTTPS قابل استفاده است. ابتدا SSL دامنه را در هاست فعال کنید و سپس آدرس https:// دامنه/install.php را باز کنید.');
}
header('Strict-Transport-Security: max-age=31536000');
session_name('taranom_install');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$httpsRequest,'httponly'=>true,'samesite'=>'Strict']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['install_csrf'])) $_SESSION['install_csrf']=bin2hex(random_bytes(32));
$csrfToken=(string)$_SESSION['install_csrf'];
if (is_file($configPath)) { http_response_code(403); exit('فروشگاه قبلاً راه‌اندازی شده است. برای نصب مجدد، ابتدا پشتیبان بگیرید و فایل تنظیمات ذخیره‌شده را فقط پس از تهیهٔ پشتیبان حذف کنید.'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $postedToken=(string)($_POST['_csrf']??'');
    if (!hash_equals($csrfToken,$postedToken)) { http_response_code(419); exit('درخواست نصب معتبر نیست؛ صفحه را تازه‌سازی کنید.'); }
    $host=trim((string)($_POST['db_host']??'localhost')); $port=(int)($_POST['db_port']??3306); $dbname=trim((string)($_POST['db_name']??'')); $dbuser=trim((string)($_POST['db_user']??'')); $dbpass=(string)($_POST['db_pass']??'');
    $appUrl=rtrim(trim((string)($_POST['app_url']??'')),'/'); $adminUser=trim((string)($_POST['admin_user']??'')); $adminPass=(string)($_POST['admin_pass']??''); $adminName=trim((string)($_POST['admin_name']??'مدیر ترنم پوست'));
    $mailFrom=trim((string)($_POST['mail_from']??'')); $smtpUsername=trim((string)($_POST['smtp_username']??'')); $smtpPassword=(string)($_POST['smtp_password']??'');
    $smtpHost=trim((string)($_POST['smtp_host']??'smtp.gmail.com')); $smtpPort=(int)($_POST['smtp_port']??587); $smtpEncryption=strtolower(trim((string)($_POST['smtp_encryption']??'tls')));
    $urlParts=parse_url($appUrl);
    if (!filter_var($appUrl,FILTER_VALIDATE_URL)||!is_array($urlParts)||strtolower((string)($urlParts['scheme']??''))!=='https'||empty($urlParts['host'])||isset($urlParts['user'])||isset($urlParts['pass'])||isset($urlParts['query'])||isset($urlParts['fragment'])) $error='آدرس سایت باید یک دامنهٔ کامل با HTTPS باشد؛ مانند https://example.com';
    elseif ($dbname===''||$dbuser===''||$adminUser===''||strlen($adminPass)<12||strlen($adminPass)>72) $error='اطلاعات پایگاه داده و نام کاربری مدیر الزامی است. رمز مدیر باید بین ۱۲ تا ۷۲ بایت باشد.';
    elseif (!filter_var($mailFrom,FILTER_VALIDATE_EMAIL)||!filter_var($smtpUsername,FILTER_VALIDATE_EMAIL)||trim($smtpPassword)===''||$smtpHost===''||!preg_match('/^[a-z0-9.-]+$/i',$smtpHost)||$smtpPort<1||$smtpPort>65535||!in_array($smtpEncryption,['tls','ssl'],true)) $error='تنظیمات SMTP کامل یا معتبر نیست. برای Gmail از smtp.gmail.com، پورت 587 و TLS به‌همراه App Password استفاده کنید.';
    elseif (strtolower($smtpHost)==='smtp.gmail.com' && strcasecmp($mailFrom,$smtpUsername)!==0) $error='در Gmail، آدرس فرستنده و نام کاربری SMTP باید یکسان باشند.';
    elseif (!is_dir(dirname($configPath)) || !is_writable(dirname($configPath))) $error='پوشهٔ ذخیرهٔ تنظیمات باید وجود داشته باشد و برای نصب قابل نوشتن باشد.';
    elseif (!is_dir(__DIR__.'/storage/logs') && !@mkdir(__DIR__.'/storage/logs',0750,true) && !is_dir(__DIR__.'/storage/logs')) $error='ساخت پوشهٔ storage/logs ممکن نیست.';
    elseif (!is_writable(__DIR__.'/storage/logs')) $error='پوشه storage/logs باید برای PHP قابل نوشتن باشد.';
    else {
        try {
            $pdo=new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",$dbuser,$dbpass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
            $schema=file_get_contents(__DIR__.'/database/schema.sql');
            if ($schema===false) throw new RuntimeException('فایل ساختار پایگاه داده پیدا نشد.');
            $statements=preg_split('/;\\s*(?:\\r?\\n|$)/',$schema) ?: [];
            foreach($statements as $statement){$statement=trim($statement);if($statement!=='')$pdo->exec($statement);}
            $categoryMigration=file_get_contents(__DIR__.'/database/migrations/1.0.15-category-hierarchy.sql');
            if($categoryMigration===false) throw new RuntimeException('فایل مهاجرت ساختار دسته‌بندی‌ها پیدا نشد.');
            $categoryStatements=preg_split('/;\\s*(?:\\r?\\n|$)/',$categoryMigration) ?: [];
            foreach($categoryStatements as $statement){$statement=trim($statement);if($statement!=='')$pdo->exec($statement);}
            $pdo->beginTransaction();
            // Make installation recoverable if database setup committed but writing config.php failed.
            // Reuse an existing admin username safely; never silently promote a customer account.
            $adminLookup=$pdo->prepare('SELECT id,role FROM users WHERE username=? LIMIT 1');
            $adminLookup->execute([$adminUser]);
            $existingAdmin=$adminLookup->fetch(PDO::FETCH_ASSOC);
            if ($existingAdmin) {
                if ((string)$existingAdmin['role'] !== 'admin') throw new RuntimeException('نام کاربری مدیر قبلاً برای حساب غیرمدیر استفاده شده است. نام دیگری انتخاب کنید.');
                $stmt=$pdo->prepare("UPDATE users SET name=?,password_hash=?,updated_at=NOW() WHERE id=? AND role='admin'");
                $stmt->execute([$adminName,password_hash($adminPass,PASSWORD_DEFAULT),(int)$existingAdmin['id']]);
            } else {
                $stmt=$pdo->prepare("INSERT INTO users (username,name,password_hash,role) VALUES (?,?,?,'admin')");
                $stmt->execute([$adminUser,$adminName,password_hash($adminPass,PASSWORD_DEFAULT)]);
            }
            $defaults=['store_phone'=>'','store_instagram'=>'','store_bale'=>'','contact_email'=>'','about_text'=>'ترنم پوست، فروشگاهی برای انتخاب و خرید محصولات مراقبت از پوست و زیبایی است. تلاش می‌کنیم تجربه‌ای ساده و آگاهانه از خرید محصولات مراقبتی فراهم کنیم.','store_address'=>'','store_hours'=>'','store_map_url'=>'','post_fee_toman'=>'65000','tipax_fee_toman'=>'95000','free_over_toman'=>'0','store_palette'=>'green'];
            $insert=$pdo->prepare('INSERT IGNORE INTO settings (setting_key,setting_value) VALUES (?,?)');
            foreach($defaults as $k=>$v)$insert->execute([$k,$v]);
            $categories=['شوینده صورت','سرم و محصولات درمانی','ضدآفتاب','مرطوب‌کننده','دور چشم','ماسک و لایه‌بردار','مراقبت بدن','آرایش و پاک‌کننده'];
            $cat=$pdo->prepare('INSERT IGNORE INTO categories (name,slug,sort_order) VALUES (?,?,?)');
            foreach($categories as $i=>$name)$cat->execute([$name,'category-'.($i+1),$i+1]);
            $pdo->commit();
            $cfg=['app_name'=>'ترنم پوست','app_url'=>$appUrl,'timezone'=>'Asia/Tehran','environment'=>'production','debug'=>false,'db'=>['host'=>$host,'port'=>$port,'name'=>$dbname,'user'=>$dbuser,'pass'=>$dbpass,'charset'=>'utf8mb4'],'mail'=>['from_address'=>$mailFrom,'from_name'=>'ترنم پوست','smtp_host'=>$smtpHost,'smtp_port'=>$smtpPort,'smtp_encryption'=>$smtpEncryption,'smtp_username'=>$smtpUsername,'smtp_password'=>$smtpPassword,'smtp_timeout'=>20],'security'=>['app_key'=>bin2hex(random_bytes(32)),'session_name'=>'taranom_session','force_https'=>true,'trust_proxy_https'=>false,'trusted_proxy_ips'=>[]],'sms'=>['driver'=>'disabled','api_key'=>'','template'=>''],'payment'=>['driver'=>'disabled','zarinpal_merchant_id'=>'','zarinpal_sandbox'=>false],'shipping'=>['post_fee_toman'=>65000,'tipax_fee_toman'=>95000,'free_over_toman'=>0]];
            $storageDir=__DIR__.'/storage/logs';
            if(!is_dir($storageDir)&&!mkdir($storageDir,0750,true)&&!is_dir($storageDir))throw new RuntimeException('ساخت پوشهٔ لاگ ممکن نیست.');
            $temporary=$configPath.'.tmp-'.bin2hex(random_bytes(4));
            $written=file_put_contents($temporary,"<?php\nreturn ".var_export($cfg,true).";\n",LOCK_EX);
            if($written===false)throw new RuntimeException('ذخیره تنظیمات انجام نشد.');
            @chmod($temporary,0600);
            if(!@rename($temporary,$configPath)){@unlink($temporary);throw new RuntimeException('ثبت نهایی فایل تنظیمات انجام نشد.');}
            @chmod($configPath,0600); $done=true; unset($_SESSION['install_csrf']);
        } catch(Throwable $e) {
            if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
            error_log('Taranom installer error: '.$e->getMessage());
            $error='نصب انجام نشد. اطلاعات اتصال دیتابیس، دسترسی پوشه‌ها و گزارش خطای PHP هاست را بررسی کنید.';
        }
    }
}
?><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>راه‌اندازی ترنم پوست</title><style>
*{box-sizing:border-box}body{margin:0;background:#f5f3ed;color:#2d332e;font:15px "Segoe UI",Tahoma,Arial,sans-serif}.wrap{max-width:760px;margin:40px auto;padding:20px}.card{background:#fff;border:1px solid #e5e6df;border-radius:18px;padding:28px;box-shadow:0 12px 35px #2933260b}h1{margin:0 0 8px;color:#52664d}p{color:#72796e;line-height:1.9}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}label{display:block;font-size:13px;margin-bottom:7px;color:#525b50}input{width:100%;border:1px solid #dfe4dc;border-radius:10px;padding:12px;font:inherit;background:#fff}button{background:#52664d;color:#fff;border:0;border-radius:11px;padding:14px 20px;font:inherit;cursor:pointer;width:100%;margin-top:20px}.err,.ok{padding:12px 14px;border-radius:10px;margin:16px 0}.err{background:#fff0ee;color:#96392e}.ok{background:#edf6ed;color:#2e6836}.muted{font-size:12px;color:#82887f}@media(max-width:620px){.grid{grid-template-columns:1fr}.card{padding:20px}}
</style></head><body><main class="wrap"><section class="card"><h1>راه‌اندازی ترنم پوست</h1><p>اطلاعات پایگاه داده و حساب مدیر را وارد کنید. رمزها در مرورگر نمایش داده نمی‌شوند و تنظیمات در فایل محافظت‌شده سرور ذخیره می‌شوند.</p>
<?php if($error!==''):?><div class="err"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php endif;?>
<?php if($done):?><div class="ok"><b>راه‌اندازی اولیه انجام شد.</b><br>اکنون فایل install.php را از هاست حذف کنید و از مسیر /admin/login وارد پنل مدیریت شوید.</div><a href="<?=htmlspecialchars($appUrl.'/admin/login',ENT_QUOTES,'UTF-8')?>">ورود به پنل مدیریت</a><?php else:?>
<form method="post" autocomplete="off"><input type="hidden" name="_csrf" value="<?=htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8')?>"><h3>اطلاعات سایت</h3><div class="grid"><div><label>آدرس کامل سایت</label><input name="app_url" required placeholder="https://example.com" value="<?=htmlspecialchars($_POST['app_url']??'',ENT_QUOTES,'UTF-8')?>"></div><div><label>نام مدیر فروشگاه</label><input name="admin_name" value="مدیر ترنم پوست"></div></div>
<h3>اتصال پایگاه داده MySQL</h3><div class="grid"><div><label>Database Host</label><input name="db_host" required value="<?=htmlspecialchars($_POST['db_host']??'localhost',ENT_QUOTES,'UTF-8')?>"></div><div><label>Port</label><input name="db_port" type="number" value="3306"></div><div><label>Database Name</label><input name="db_name" required></div><div><label>Database Username</label><input name="db_user" required></div><div style="grid-column:1/-1"><label>Database Password</label><input name="db_pass" type="password"></div></div>
<h3>تنظیم ایمیل‌های فروشگاه (SMTP)</h3><p class="muted">اطلاعات SMTP برای بازیابی رمز عبور و ایمیل‌های سیستمی استفاده می‌شود. در Gmail، App Password را وارد کنید؛ رمز اصلی حساب گوگل را وارد نکنید.</p><div class="grid">
<div><label>آدرس فرستنده ایمیل</label><input name="mail_from" type="email" required placeholder="store@example.com" value="<?=htmlspecialchars($_POST['mail_from']??'',ENT_QUOTES,'UTF-8')?>"></div>
<div><label>نام کاربری SMTP</label><input name="smtp_username" type="email" required value="<?=htmlspecialchars($_POST['smtp_username']??'',ENT_QUOTES,'UTF-8')?>"></div>
<div><label>SMTP Host</label><input name="smtp_host" required value="<?=htmlspecialchars($_POST['smtp_host']??'smtp.gmail.com',ENT_QUOTES,'UTF-8')?>"></div>
<div><label>SMTP Port</label><input name="smtp_port" type="number" min="1" max="65535" required value="<?=htmlspecialchars($_POST['smtp_port']??'587',ENT_QUOTES,'UTF-8')?>"></div>
<div><label>Encryption</label><input name="smtp_encryption" required value="<?=htmlspecialchars($_POST['smtp_encryption']??'tls',ENT_QUOTES,'UTF-8')?>" placeholder="tls یا ssl"></div>
<div><label>SMTP Password / Gmail App Password</label><input name="smtp_password" type="password" required autocomplete="new-password"></div>
</div>
<h3>حساب مدیر</h3><div class="grid"><div><label>نام کاربری مدیریت</label><input name="admin_user" required autocomplete="username"></div><div><label>رمز عبور مدیریت (۱۲ تا ۷۲ بایت)</label><input name="admin_pass" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></div></div><button type="submit">نصب و ساخت پایگاه داده</button></form><?php endif;?>
<p class="muted">پس از نصب، حتماً فایل install.php را حذف کنید. حساب مدیر را با هیچ‌کس به اشتراک نگذارید.</p></section></main></body></html>
