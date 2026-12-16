<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$smtp = file_get_contents($root . '/app/services/SmtpMailer.php');
$auth = file_get_contents($root . '/app/controllers/AuthController.php');
$config = file_get_contents($root . '/config/config.example.php');
$checks = [
    'SMTP uses TLS certificate verification' => str_contains($smtp, "'verify_peer' => true") && str_contains($smtp, "'verify_peer_name' => true"),
    'Gmail STARTTLS handshake is supported' => str_contains($smtp, "'STARTTLS'") && str_contains($smtp, 'stream_socket_enable_crypto'),
    'SMTP authentication uses AUTH LOGIN' => str_contains($smtp, "'AUTH LOGIN'") && str_contains($smtp, 'base64_encode($password)'),
    'sender, recipient and message headers are validated/encoded' => str_contains($smtp, 'FILTER_VALIDATE_EMAIL') && str_contains($smtp, 'base64_encode($subject)'),
    'reset email calls the SMTP service' => str_contains($auth, 'SmtpMailer::sendHtml') && !str_contains($auth, 'return @mail('),
    'Gmail SMTP parameters are documented in example config' => str_contains($config, "'smtp_host' => 'smtp.gmail.com'") && str_contains($config, "'smtp_port' => 587") && str_contains($config, "'smtp_encryption' => 'tls'"),
];
$failed=0;
foreach($checks as $label=>$ok){echo ($ok?'PASS':'FAIL')." - $label\n";if(!$ok)$failed++;}
echo count($checks)." checks; $failed failures.\n";
exit($failed?1:0);
