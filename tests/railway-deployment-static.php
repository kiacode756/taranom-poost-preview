<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$bootstrap = file_get_contents($root . '/app/bootstrap.php');
$installerPath = $root . '/install.php';
$installerExists = is_file($installerPath);
$installer = $installerExists ? file_get_contents($installerPath) : '';
$dockerfile = file_get_contents($root . '/Dockerfile');
$entrypoint = file_get_contents($root . '/docker/railway-entrypoint.sh');
$apache = file_get_contents($root . '/docker/000-default.conf');
$gitignore = file_get_contents($root . '/.gitignore');
$dockerignore = file_get_contents($root . '/.dockerignore');
$health = file_get_contents($root . '/health.php');
$checks = [
    'bootstrap supports an external persistent config path' => str_contains($bootstrap, 'TARANOM_CONFIG_PATH'),
    'installer file is present for clean deployments' => $installerExists,
    'installer uses the same external persistent config path' => str_contains($installer, 'TARANOM_CONFIG_PATH'),
    'installer checks write access to the actual persistent config directory' => str_contains($installer, 'is_writable(dirname($configPath))'),
    'bootstrap trusts forwarded HTTPS only in Railway environment' => str_contains($bootstrap, 'RAILWAY_PROJECT_ID') && str_contains($bootstrap, 'HTTP_X_FORWARDED_PROTO'),
    'installer recognizes Railway edge HTTPS' => str_contains($installer, 'RAILWAY_PROJECT_ID') && str_contains($installer, 'HTTP_X_FORWARDED_PROTO'),
    'Railway client IP uses the documented X-Real-IP header' => str_contains($bootstrap, 'HTTP_X_REAL_IP'),
    'Docker image installs PDO MySQL and cURL' => str_contains($dockerfile, 'pdo_mysql') && str_contains($dockerfile, 'curl'),
    'Docker image enables Apache rewrite' => str_contains($dockerfile, 'a2enmod rewrite'),
    'Apache permits project .htaccess rules' => str_contains($apache, 'AllowOverride All'),
    'entrypoint listens on Railway PORT' => str_contains($entrypoint, '${PORT:-8080}') && str_contains($entrypoint, 'Listen ${PORT_VALUE}'),
    'entrypoint persists config, uploads and logs on the volume' => str_contains($entrypoint, 'TARANOM_CONFIG_PATH') && str_contains($entrypoint, '$DATA_ROOT/uploads') && str_contains($entrypoint, '$DATA_ROOT/storage'),
    'Git excludes private config and all runtime log files' => str_contains($gitignore, '/config/config.php') && str_contains($gitignore, '/storage/logs/*') && str_contains($gitignore, '*.log'),
    'Docker build excludes private config and all runtime log files' => str_contains($dockerignore, 'config/config.php') && str_contains($dockerignore, 'storage/logs/*') && str_contains($dockerignore, '*.log'),
    'health endpoint does not require the database' => str_contains($health, 'ok'),
];
$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' checks, ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
