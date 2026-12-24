<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$installPath=$root.'/install.php';
$installExists=is_file($installPath);
$install=$installExists?file_get_contents($installPath):'';
$bootstrap=file_get_contents($root.'/app/bootstrap.php');
$example=file_get_contents($root.'/config/config.example.php');
$helpers=file_get_contents($root.'/app/helpers.php');
$storageHtaccess=file_get_contents($root.'/storage/.htaccess');
$logHtaccess=file_get_contents($root.'/storage/logs/.htaccess');
$migration=file_get_contents($root.'/database/migrations/1.0.43-prelaunch.sql');
$version=trim(file_get_contents($root.'/VERSION'));
$checks=[
 'release is 1.0.58'=>$version==='1.0.58',
 'installer file is present for fresh deployments'=>$installExists,
 'installer uses CSRF token'=>str_contains($install,'hash_equals($csrfToken') && str_contains($install,'name="_csrf"'),
 'installer requires HTTPS URL'=>str_contains($install,"scheme']??''))!=='https'"),
 'installer blocks HTTP before rendering credential form'=>strpos($install, 'if (!$httpsRequest)') < strpos($install, '<html lang="fa"'),
 'installer requires SMTP configuration'=>str_contains($install,"name=\"smtp_password\"") && str_contains($install,"'smtp_password'=>\$smtpPassword"),
 'installer writes forced HTTPS setting'=>str_contains($install,"'force_https'=>true"),
 'installer can recover after a partial initial install without duplicate admin failure'=>str_contains($install,'SELECT id,role FROM users WHERE username=?') && str_contains($install,'never silently promote a customer account'),
 'installer enforces bcrypt-safe admin password length'=>str_contains($install,'strlen($adminPass)>72') && str_contains($install,'maxlength="72"'),
 'bootstrap enforces HTTPS only when explicitly enabled'=>str_contains($bootstrap,"config('security.force_https', false) === true"),
 'forwarded HTTPS trusts only allow-listed proxy'=>str_contains($bootstrap,'requestIsTrustedProxy()') && str_contains($example,'trusted_proxy_ips'),
 'rate-limit client IP never trusts arbitrary X-Forwarded-For'=>str_contains($bootstrap,'HTTP_CF_CONNECTING_IP') && str_contains($bootstrap,'HTTP_X_REAL_IP') && !str_contains($bootstrap,'HTTP_X_FORWARDED_FOR'),
 'session strict mode is enabled'=>str_contains($bootstrap,"session.use_strict_mode', '1'"),
 'log helper creates protected log folder'=>str_contains($helpers,'mkdir($directory, 0750, true)'),
 'storage directory is denied'=>str_contains($storageHtaccess,'Require all denied'),
 'log directory is denied'=>str_contains($logHtaccess,'Require all denied'),
 'combined prelaunch migration includes Remember Me and rate-limit tables'=>str_contains($migration,'CREATE TABLE IF NOT EXISTS customer_remember_tokens') && str_contains($migration,'CREATE TABLE IF NOT EXISTS request_rate_limits'),
];
$failed=0; foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL')." - {$name}\n";if(!$ok)$failed++;}
if($failed){fwrite(STDERR,"{$failed} deployment static check(s) failed.\n");exit(1);} echo "Deployment readiness static checks passed.\n";
