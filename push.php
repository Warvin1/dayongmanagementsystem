<?php
declare(strict_types=1);

function push_config_path(): string
{
    $configuredPath = getenv('DMS_PUSH_CONFIG_PATH');
    return $configuredPath ?: 'C:\\xampp\\private\\dayong-push-config.php';
}

function configure_push_openssl(): void
{
    $configPath = getenv('OPENSSL_CONF');
    if (!$configPath || !is_file($configPath)) {
        throw new RuntimeException(
            'Set OPENSSL_CONF to the XAMPP openssl.cnf before starting PHP, or run the supplied .bat launcher.'
        );
    }
}

function push_config(): array
{
    $path = push_config_path();
    if (!is_file($path)) {
        return ['subject' => '', 'publicKey' => '', 'privateKey' => ''];
    }

    $config = require $path;
    if (!is_array($config)) {
        throw new RuntimeException('The Web Push config file must return an array.');
    }

    return [
        'subject' => is_string($config['subject'] ?? null) ? $config['subject'] : '',
        'publicKey' => is_string($config['publicKey'] ?? null) ? $config['publicKey'] : '',
        'privateKey' => is_string($config['privateKey'] ?? null) ? $config['privateKey'] : '',
    ];
}

function push_is_configured(array $config): bool
{
    return $config['subject'] !== '' && $config['publicKey'] !== '' && $config['privateKey'] !== '';
}

function valid_push_endpoint(string $endpoint): bool
{
    $parts = parse_url($endpoint);
    if (
        $parts === false
        || strtolower($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user'])
        || isset($parts['pass'])
        || (isset($parts['port']) && $parts['port'] !== 443)
    ) {
        return false;
    }

    $host = strtolower($parts['host'] ?? '');
    return $host === 'fcm.googleapis.com'
        || $host === 'web.push.apple.com'
        || $host === 'push.services.mozilla.com'
        || str_ends_with($host, '.push.services.mozilla.com')
        || str_ends_with($host, '.notify.windows.com');
}

function queue_push_for_user(PDO $pdo, int $userId, string $title, string $message, string $targetUrl): void
{
    $statement = $pdo->prepare(
        'INSERT INTO push_queue (subscription_id, title, message, target_url, send_after)
         SELECT ps.id, :title, :message, :target_url, NOW()
         FROM push_subscriptions ps
         INNER JOIN users u ON u.id = ps.user_id
         WHERE ps.user_id = :user_id AND u.disabled = 0'
    );
    $statement->execute([
        'title' => $title,
        'message' => $message,
        'target_url' => $targetUrl,
        'user_id' => $userId,
    ]);
}

function queue_push_for_active_users(PDO $pdo, string $title, string $message, string $targetUrl): void
{
    $users = $pdo->query(
        'SELECT DISTINCT ps.user_id FROM push_subscriptions ps
         INNER JOIN users u ON u.id = ps.user_id WHERE u.disabled = 0'
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($users as $userId) {
        queue_push_for_user($pdo, (int) $userId, $title, $message, $targetUrl);
    }
}

function sync_schedule_alert(PDO $pdo, int $scheduleId, string $date, string $time): void
{
    $fireAt = "$date $time:00";
    $statement = $pdo->prepare(
        'INSERT INTO scheduled_alerts (schedule_id, fire_at, sent_at)
         VALUES (:schedule_id, :fire_at_insert, CASE WHEN :fire_at_compare > NOW() THEN NULL ELSE NOW() END)
         ON DUPLICATE KEY UPDATE
           fire_at = VALUES(fire_at),
           sent_at = CASE WHEN VALUES(fire_at) > NOW() THEN NULL ELSE NOW() END'
    );
    $statement->execute([
        'schedule_id' => $scheduleId,
        'fire_at_insert' => $fireAt,
        'fire_at_compare' => $fireAt,
    ]);
}

function dispatch_push_queue(PDO $pdo, int $limit = 100): array
{
    $statement = $pdo->prepare(
        'SELECT pq.id, pq.subscription_id, pq.title, pq.message, pq.target_url, pq.attempts,
                ps.endpoint, ps.p256dh, ps.auth_token
         FROM push_queue pq
         INNER JOIN push_subscriptions ps ON ps.id = pq.subscription_id
         WHERE pq.sent_at IS NULL AND pq.send_after <= NOW()
         ORDER BY pq.id
         LIMIT :limit'
    );
    $statement->bindValue('limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    $jobs = $statement->fetchAll();

    if (!$jobs) {
        return ['sent' => 0, 'failed' => 0];
    }

    configure_push_openssl();
    $config = push_config();
    if (!push_is_configured($config)) {
        throw new RuntimeException('Push jobs are waiting, but the Web Push keys are not configured.');
    }

    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Web Push dependencies are missing. Run Composer install.');
    }
    require_once $autoload;

    $webPush = new Minishlink\WebPush\WebPush([
        'VAPID' => [
            'subject' => $config['subject'],
            'publicKey' => $config['publicKey'],
            'privateKey' => $config['privateKey'],
        ],
    ], ['TTL' => 86400, 'urgency' => 'high']);
    $webPush->setReuseVAPIDHeaders(true);

    $sent = 0;
    $failed = 0;
    foreach ($jobs as $job) {
        try {
            $subscription = Minishlink\WebPush\Subscription::create([
                'endpoint' => $job['endpoint'],
                'keys' => [
                    'p256dh' => $job['p256dh'],
                    'auth' => $job['auth_token'],
                ],
            ]);
            $payload = json_encode([
                'tag' => 'dms-' . $job['id'],
                'title' => $job['title'],
                'body' => $job['message'],
                'url' => $job['target_url'],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $report = $webPush->sendOneNotification($subscription, $payload);

            if ($report->isSuccess()) {
                $update = $pdo->prepare('UPDATE push_queue SET sent_at = NOW(), last_error = NULL WHERE id = :id');
                $update->execute(['id' => $job['id']]);
                $sent++;
            } elseif ($report->isSubscriptionExpired()) {
                $remove = $pdo->prepare('DELETE FROM push_subscriptions WHERE id = :id');
                $remove->execute(['id' => $job['subscription_id']]);
                error_log('Removed an expired Web Push subscription.');
                $failed++;
            } else {
                throw new RuntimeException($report->getReason());
            }
        } catch (Throwable $exception) {
            $attempts = (int) $job['attempts'] + 1;
            $delayMinutes = min(360, 2 ** min($attempts, 8));
            $nextAttempt = (new DateTimeImmutable())->modify("+$delayMinutes minutes")->format('Y-m-d H:i:s');
            $update = $pdo->prepare(
                'UPDATE push_queue SET attempts = :attempts, send_after = :send_after, last_error = :last_error WHERE id = :id'
            );
            $update->execute([
                'attempts' => $attempts,
                'send_after' => $nextAttempt,
                'last_error' => function_exists('mb_substr')
                    ? mb_substr($exception->getMessage(), 0, 2000)
                    : substr($exception->getMessage(), 0, 2000),
                'id' => $job['id'],
            ]);
            error_log('Web Push delivery failed: ' . $exception->getMessage());
            $failed++;
        }
    }

    return ['sent' => $sent, 'failed' => $failed];
}
