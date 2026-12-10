<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/push.php';

try {
    $pdo = db();
    $pdo->beginTransaction();
    $alerts = $pdo->query(
        'SELECT sa.id AS alert_id, sa.schedule_id, s.title, s.event_type, s.event_date, s.event_time, s.location
         FROM scheduled_alerts sa
         INNER JOIN schedules s ON s.id = sa.schedule_id
         WHERE sa.sent_at IS NULL AND sa.fire_at <= NOW()
         ORDER BY sa.fire_at, sa.id
         LIMIT 100
         FOR UPDATE'
    )->fetchAll();

    $users = $pdo->query('SELECT id FROM users WHERE disabled = 0')->fetchAll(PDO::FETCH_COLUMN);
    $insertNotification = $pdo->prepare(
        "INSERT INTO notifications (user_id, title, message, related_type, related_id)
         VALUES (:user_id, :title, :message, 'schedule', :schedule_id)"
    );
    $markSent = $pdo->prepare('UPDATE scheduled_alerts SET sent_at = NOW() WHERE id = :id');

    foreach ($alerts as $alert) {
        $title = 'Schedule reminder: ' . $alert['title'];
        $message = $alert['event_type'] . ' begins now at ' . $alert['location'] . '.';
        foreach ($users as $userId) {
            $insertNotification->execute([
                'user_id' => $userId,
                'title' => $title,
                'message' => $message,
                'schedule_id' => $alert['schedule_id'],
            ]);
            queue_push_for_user($pdo, (int) $userId, $title, $message, 'calendar.html');
        }
        $markSent->execute(['id' => $alert['alert_id']]);
    }

    $pdo->commit();
    $result = dispatch_push_queue($pdo);
    fwrite(
        STDOUT,
        sprintf(
            "Processed %d scheduled alerts; sent %d phone pushes; %d pushes need retry.\n",
            count($alerts),
            $result['sent'],
            $result['failed']
        )
    );
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    fwrite(STDERR, "Scheduled alerts failed: {$exception->getMessage()}\n");
    exit(1);
}
