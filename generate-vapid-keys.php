<?php
declare(strict_types=1);

use Minishlink\WebPush\VAPID;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Web Push dependencies are missing. Run Composer install first.\n");
    exit(1);
}
require_once __DIR__ . '/push.php';
try {
    configure_push_openssl();
} catch (Throwable $exception) {
    fwrite(STDERR, "Could not configure OpenSSL: {$exception->getMessage()}\n");
    exit(1);
}
require_once $autoload;

fwrite(STDOUT, "Contact email for the VAPID subject: ");
$contactEmail = trim((string) fgets(STDIN));
if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Enter a valid contact email address.\n");
    exit(1);
}

$configPath = getenv('DMS_PUSH_CONFIG_PATH') ?: 'C:\\xampp\\private\\dayong-push-config.php';
if (is_file($configPath)) {
    fwrite(STDERR, "Push keys already exist at $configPath. Back them up before replacing.\n");
    exit(1);
}

try {
    $keys = VAPID::createVapidKeys();
} catch (Throwable $exception) {
    fwrite(STDERR, "Could not generate VAPID keys: {$exception->getMessage()}\n");
    exit(1);
}

$directory = dirname($configPath);
if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
    fwrite(STDERR, "Could not create the private config directory: $directory\n");
    exit(1);
}

$config = [
    'subject' => 'mailto:' . $contactEmail,
    'publicKey' => $keys['publicKey'],
    'privateKey' => $keys['privateKey'],
];
$contents = "<?php\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents($configPath, $contents, LOCK_EX) === false) {
    fwrite(STDERR, "Could not write the private VAPID config file.\n");
    exit(1);
}

fwrite(STDOUT, "VAPID keys saved outside the web root at $configPath\n");
fwrite(STDOUT, "Keep this private config file safe. Configure HTTPS before subscribing phones.\n");
