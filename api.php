<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/push.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $status): void
{
    respond(['error' => $message], $status);
}

function current_user(): array
{
    if (!isset($_SESSION['user_id'])) {
        fail('Please log in to continue.', 401);
    }

    $statement = db()->prepare(
        'SELECT id, full_name AS name, email, phone, LOWER(role) AS role, disabled FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute(['id' => $_SESSION['user_id']]);
    $user = $statement->fetch();

    if (!$user || (int) $user['disabled'] === 1) {
        unset($_SESSION['user_id']);
        fail('Your account is unavailable. Please log in again.', 401);
    }

    if (!in_array($user['role'], ['admin', 'member'], true)) {
        fail('Your account has an invalid role.', 403);
    }

    $user['id'] = (string) $user['id'];
    $user['disabled'] = (bool) $user['disabled'];
    $user['role'] = $user['role'] === 'admin' ? 'Admin' : 'Member';

    return $user;
}

function post_body(): array
{
    try {
        $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        fail('Request body must be valid JSON.', 400);
    }

    if (!is_array($body)) {
        fail('Request body must be a JSON object.', 400);
    }

    return $body;
}

function field(array $body, string $key, int $maxLength, bool $required = true): string
{
    $value = $body[$key] ?? '';
    if (!is_string($value)) {
        fail("Invalid value for $key.", 422);
    }

    $value = trim($value);
    if ($required && $value === '') {
        fail(ucfirst(str_replace('_', ' ', $key)) . ' is required.', 422);
    }
    if (strlen($value) > $maxLength) {
        fail(ucfirst(str_replace('_', ' ', $key)) . ' is too long.', 422);
    }

    return $value;
}

function record_id(array $body): int
{
    $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        fail('Invalid record ID.', 422);
    }

    return $id;
}

function valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
}

function schedules(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT id, title, event_type AS type, DATE_FORMAT(event_date, '%Y-%m-%d') AS date, event_time AS time, location
         FROM schedules ORDER BY event_date, event_time, id"
    )->fetchAll();

    foreach ($rows as &$row) {
        $row['id'] = (string) $row['id'];
    }
    return $rows;
}

function death_notices(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT id, deceased_name AS name, DATE_FORMAT(date_of_death, '%Y-%m-%d') AS date, location, cause_or_notes AS note
         FROM death_records ORDER BY date_of_death DESC, id DESC"
    )->fetchAll();

    foreach ($rows as &$row) {
        $row['id'] = (string) $row['id'];
    }
    return $rows;
}

function announcements(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT id, title, message, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') AS createdAt
         FROM announcements ORDER BY created_at DESC, id DESC"
    )->fetchAll();

    foreach ($rows as &$row) {
        $row['id'] = (string) $row['id'];
    }
    return $rows;
}

function member_rows(PDO $pdo, bool $includePrivate = false): array
{
    $rows = $pdo->query(
        "SELECT id, full_name AS name, email, phone, role, disabled
         FROM users ORDER BY full_name, id"
    )->fetchAll();

    foreach ($rows as &$row) {
        $row['id'] = (string) $row['id'];
        $row['disabled'] = (bool) $row['disabled'];
        $row['role'] = strtolower($row['role']) === 'admin' ? 'Admin' : 'Member';
        if (!$includePrivate) {
            unset($row['email'], $row['phone']);
        }
    }
    return $rows;
}

function notification_rows(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        "SELECT id, title, message, is_read, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') AS createdAt
         FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC, id DESC"
    );
    $statement->execute(['user_id' => $userId]);
    $rows = $statement->fetchAll();

    foreach ($rows as &$row) {
        $row['id'] = (string) $row['id'];
        $row['read'] = (bool) $row['is_read'];
        unset($row['is_read']);
    }
    return $rows;
}

function add_notifications(PDO $pdo, string $title, string $message, string $relatedType, int $relatedId): void
{
    $users = $pdo->query('SELECT id FROM users WHERE disabled = 0')->fetchAll(PDO::FETCH_COLUMN);
    $statement = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, related_type, related_id) VALUES (:user_id, :title, :message, :related_type, :related_id)'
    );

    foreach ($users as $userId) {
        $statement->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
        ]);
    }
}

function required_record(PDO $pdo, string $table, int $id): void
{
    $statement = $pdo->prepare("SELECT id FROM $table WHERE id = :id LIMIT 1");
    $statement->execute(['id' => $id]);
    if (!$statement->fetchColumn()) {
        fail('The requested record was not found.', 404);
    }
}

function require_admin(array $user): void
{
    if ($user['role'] !== 'Admin') {
        fail('Only an Admin can create, edit, or delete DMS content.', 403);
    }
}

function schedule_fields(array $body): array
{
    $title = field($body, 'title', 255);
    $type = field($body, 'type', 50);
    $date = field($body, 'date', 10);
    $time = field($body, 'time', 10, false) ?: '18:00';
    $location = field($body, 'location', 255, false) ?: 'TBA';

    if (!in_array($type, ['Wake', 'Burial'], true)) {
        fail('Schedule type must be Wake or Burial.', 422);
    }
    if (!valid_date($date)) {
        fail('Enter a valid schedule date.', 422);
    }
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
        fail('Enter a valid schedule time.', 422);
    }

    return [$title, $type, $date, $time, $location];
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        fail('Invalid API action.', 400);
    }

    if ($method === 'GET') {
        $user = current_user();
        $pdo = db();

        if ($action === 'me') {
            respond(['user' => $user, 'csrfToken' => csrf_token()]);
        }
        if ($action === 'dashboard') {
            respond([
                'users' => member_rows($pdo, $user['role'] === 'Admin'),
                'deathNotices' => death_notices($pdo),
                'schedules' => schedules($pdo),
                'notifications' => notification_rows($pdo, (int) $user['id']),
            ]);
        }
        if ($action === 'announcements') {
            respond([
                'deathNotices' => death_notices($pdo),
                'announcements' => announcements($pdo),
            ]);
        }
        if ($action === 'calendar') {
            respond(['schedules' => schedules($pdo)]);
        }
        if ($action === 'members') {
            respond(['users' => member_rows($pdo, $user['role'] === 'Admin')]);
        }
        if ($action === 'notifications') {
            respond(['notifications' => notification_rows($pdo, (int) $user['id'])]);
        }
        if ($action === 'push-config') {
            try {
                $config = push_config();
            } catch (Throwable $exception) {
                error_log($exception->getMessage());
                fail('The phone notification configuration is invalid.', 503);
            }
            respond([
                'enabled' => push_is_configured($config),
                'publicKey' => push_is_configured($config) ? $config['publicKey'] : '',
            ]);
        }

        fail('Unknown API action.', 404);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        fail('Method not allowed.', 405);
    }

    $user = current_user();
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
        fail('Your session expired. Refresh the page and try again.', 419);
    }
    $body = post_body();
    $pdo = db();

    if ($action === 'save-push-subscription') {
        $endpoint = field($body, 'endpoint', 4096);
        $keys = $body['keys'] ?? null;
        if (!is_array($keys) || !is_string($keys['p256dh'] ?? null) || !is_string($keys['auth'] ?? null)) {
            fail('The browser returned an invalid push subscription.', 422);
        }
        $publicKey = $keys['p256dh'];
        $authToken = $keys['auth'];
        if (
            !valid_push_endpoint($endpoint)
            || strlen($publicKey) > 255
            || strlen($authToken) > 255
            || !preg_match('/^[A-Za-z0-9_+\\/=.-]+$/', $publicKey)
            || !preg_match('/^[A-Za-z0-9_+\\/=.-]+$/', $authToken)
        ) {
            fail('The browser returned an invalid push subscription.', 422);
        }

        $endpointHash = hash('sha256', $endpoint);
        $existing = $pdo->prepare('SELECT user_id FROM push_subscriptions WHERE endpoint_hash = :hash LIMIT 1');
        $existing->execute(['hash' => $endpointHash]);
        $existingUser = $existing->fetchColumn();
        if ($existingUser !== false && (int) $existingUser !== (int) $user['id']) {
            fail('This phone is already registered to another account.', 409);
        }
        $statement = $pdo->prepare(
            'INSERT INTO push_subscriptions (user_id, endpoint, endpoint_hash, p256dh, auth_token)
             VALUES (:user_id, :endpoint, :endpoint_hash, :p256dh, :auth_token)
             ON DUPLICATE KEY UPDATE endpoint = VALUES(endpoint), p256dh = VALUES(p256dh), auth_token = VALUES(auth_token)'
        );
        $statement->execute([
            'user_id' => $user['id'],
            'endpoint' => $endpoint,
            'endpoint_hash' => $endpointHash,
            'p256dh' => $publicKey,
            'auth_token' => $authToken,
        ]);
        respond(['message' => 'Phone notifications enabled for this device.']);
    }

    if ($action === 'remove-push-subscription') {
        $endpoint = field($body, 'endpoint', 4096);
        if (!valid_push_endpoint($endpoint)) {
            fail('Invalid push subscription endpoint.', 422);
        }
        $statement = $pdo->prepare(
            'DELETE FROM push_subscriptions WHERE user_id = :user_id AND endpoint_hash = :endpoint_hash'
        );
        $statement->execute([
            'user_id' => $user['id'],
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);
        respond(['message' => 'Phone notifications disabled for this device.']);
    }

    require_admin($user);

    if ($action === 'create-death') {
        $name = field($body, 'name', 150);
        $date = field($body, 'date', 10);
        $location = field($body, 'location', 255, false) ?: 'TBA';
        $note = field($body, 'note', 10000, false) ?: 'No additional details provided.';
        if (!valid_date($date)) {
            fail('Enter a valid date of death.', 422);
        }

        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'INSERT INTO death_records (deceased_name, date_of_death, location, cause_or_notes, created_by) VALUES (:name, :date, :location, :note, :created_by)'
        );
        $statement->execute([
            'name' => $name,
            'date' => $date,
            'location' => $location,
            'note' => $note,
            'created_by' => $user['id'],
        ]);
        $deathId = (int) $pdo->lastInsertId();
        $statement = $pdo->prepare(
            "INSERT INTO schedules (title, event_type, event_date, event_time, location, notes, death_record_id, created_by)
             VALUES (:title, 'Wake', :date, '18:00', :location, :notes, :death_id, :created_by)"
        );
        $statement->execute([
            'title' => "Wake - $name",
            'date' => $date,
            'location' => $location,
            'notes' => $note,
            'death_id' => $deathId,
            'created_by' => $user['id'],
        ]);
        $scheduleId = (int) $pdo->lastInsertId();
        add_notifications($pdo, "Death Notice: $name", "Location: $location. $note", 'death_notice', $deathId);
        queue_push_for_active_users($pdo, "New death notice: $name", "Location: $location. $note", 'announcements.html');
        sync_schedule_alert($pdo, $scheduleId, $date, '18:00');
        $pdo->commit();
        respond(['message' => 'Death notice posted and members notified.']);
    }

    if ($action === 'create-announcement') {
        $title = field($body, 'title', 255);
        $message = field($body, 'message', 10000);
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'INSERT INTO announcements (title, message, created_by) VALUES (:title, :message, :created_by)'
        );
        $statement->execute([
            'title' => $title,
            'message' => $message,
            'created_by' => $user['id'],
        ]);
        $announcementId = (int) $pdo->lastInsertId();
        add_notifications($pdo, $title, $message, 'announcement', $announcementId);
        queue_push_for_active_users($pdo, "New announcement: $title", $message, 'announcements.html');
        $pdo->commit();
        respond(['message' => 'Announcement posted and members notified.']);
    }

    if ($action === 'update-announcement') {
        $id = record_id($body);
        $title = field($body, 'title', 255);
        $message = field($body, 'message', 10000);
        required_record($pdo, 'announcements', $id);
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'UPDATE announcements SET title = :title, message = :message, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute(['title' => $title, 'message' => $message, 'id' => $id]);
        $statement = $pdo->prepare(
            "UPDATE notifications SET title = :title, message = :message WHERE related_type = 'announcement' AND related_id = :id"
        );
        $statement->execute(['title' => $title, 'message' => $message, 'id' => $id]);
        add_notifications($pdo, "Announcement updated: $title", $message, 'announcement', $id);
        queue_push_for_active_users($pdo, "Announcement updated: $title", $message, 'announcements.html');
        $pdo->commit();
        respond(['message' => 'Announcement updated.']);
    }

    if ($action === 'update-death') {
        $id = record_id($body);
        $name = field($body, 'name', 150);
        $date = field($body, 'date', 10);
        $location = field($body, 'location', 255, false) ?: 'TBA';
        $note = field($body, 'note', 10000, false) ?: 'No additional details provided.';
        if (!valid_date($date)) {
            fail('Enter a valid date of death.', 422);
        }
        required_record($pdo, 'death_records', $id);
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'UPDATE death_records SET deceased_name = :name, date_of_death = :date, location = :location, cause_or_notes = :note, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute([
            'name' => $name,
            'date' => $date,
            'location' => $location,
            'note' => $note,
            'id' => $id,
        ]);
        $linkedSchedules = $pdo->prepare(
            'SELECT id, event_type, event_time FROM schedules WHERE death_record_id = :id'
        );
        $linkedSchedules->execute(['id' => $id]);
        foreach ($linkedSchedules->fetchAll() as $linkedSchedule) {
            $scheduleId = (int) $linkedSchedule['id'];
            sync_schedule_alert($pdo, $scheduleId, $date, $linkedSchedule['event_time']);
            $scheduleMessage = $linkedSchedule['event_type'] . " on $date at {$linkedSchedule['event_time']}. Location: $location.";
            add_notifications($pdo, "Schedule updated: Wake - $name", $scheduleMessage, 'schedule', $scheduleId);
            queue_push_for_active_users($pdo, "Schedule updated: Wake - $name", $scheduleMessage, 'calendar.html');
        }
        $statement = $pdo->prepare(
            "UPDATE schedules SET title = :title, event_date = :date, location = :location, notes = :notes, updated_at = CURRENT_TIMESTAMP WHERE death_record_id = :id"
        );
        $statement->execute([
            'title' => "Wake - $name",
            'date' => $date,
            'location' => $location,
            'notes' => $note,
            'id' => $id,
        ]);
        queue_push_for_active_users($pdo, "Death notice updated: $name", "Location: $location. $note", 'announcements.html');
        $statement = $pdo->prepare(
            "UPDATE notifications SET title = :title, message = :message WHERE related_type = 'death_notice' AND related_id = :id"
        );
        $statement->execute([
            'title' => "Death Notice: $name",
            'message' => "Location: $location. $note",
            'id' => $id,
        ]);
        add_notifications($pdo, "Death notice updated: $name", "Location: $location. $note", 'death_notice', $id);
        $pdo->commit();
        respond(['message' => 'Death notice updated.']);
    }

    if ($action === 'create-schedule' || $action === 'update-schedule') {
        [$title, $type, $date, $time, $location] = schedule_fields($body);
        $pdo->beginTransaction();
        if ($action === 'create-schedule') {
            $statement = $pdo->prepare(
                'INSERT INTO schedules (title, event_type, event_date, event_time, location, notes, created_by) VALUES (:title, :type, :date, :time, :location, \'\', :created_by)'
            );
            $statement->execute([
                'title' => $title,
                'type' => $type,
                'date' => $date,
                'time' => $time,
                'location' => $location,
                'created_by' => $user['id'],
            ]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $id = record_id($body);
            required_record($pdo, 'schedules', $id);
            $statement = $pdo->prepare(
                'UPDATE schedules SET title = :title, event_type = :type, event_date = :date, event_time = :time, location = :location, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $statement->execute([
                'title' => $title,
                'type' => $type,
                'date' => $date,
                'time' => $time,
                'location' => $location,
                'id' => $id,
            ]);
        }
        $message = "$type on $date at $time. Location: $location.";
        add_notifications(
            $pdo,
            $action === 'create-schedule' ? "New schedule: $title" : "Schedule updated: $title",
            $message,
            'schedule',
            $id
        );
        queue_push_for_active_users(
            $pdo,
            $action === 'create-schedule' ? "New schedule: $title" : "Schedule updated: $title",
            $message,
            'calendar.html'
        );
        sync_schedule_alert($pdo, $id, $date, $time);
        $pdo->commit();
        respond(['message' => $action === 'create-schedule' ? 'Schedule added.' : 'Schedule updated.']);
    }

    if ($action === 'update-member') {
        $id = record_id($body);
        if ((string) $id === $user['id']) {
            fail('The Admin account cannot be edited from the Members page.', 403);
        }
        $name = field($body, 'name', 150);
        $email = field($body, 'email', 255);
        $phone = field($body, 'phone', 50, false);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fail('Enter a valid email address.', 422);
        }
        required_record($pdo, 'users', $id);
        $statement = $pdo->prepare(
            "UPDATE users SET full_name = :name, email = :email, phone = :phone WHERE id = :id AND LOWER(role) = 'member'"
        );
        $statement->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'id' => $id]);
        if ($statement->rowCount() === 0) {
            $check = $pdo->prepare("SELECT id FROM users WHERE id = :id AND LOWER(role) = 'member'");
            $check->execute(['id' => $id]);
            if (!$check->fetchColumn()) {
                fail('Only member accounts can be edited here.', 403);
            }
        }
        respond(['message' => 'Member details updated.']);
    }

    if ($action === 'delete-announcement' || $action === 'delete-death' || $action === 'delete-schedule' || $action === 'deactivate-member') {
        $id = record_id($body);
        $pdo->beginTransaction();

        if ($action === 'delete-announcement') {
            required_record($pdo, 'announcements', $id);
            $statement = $pdo->prepare('SELECT title FROM announcements WHERE id = :id');
            $statement->execute(['id' => $id]);
            $title = (string) $statement->fetchColumn();
            $statement = $pdo->prepare("DELETE FROM notifications WHERE related_type = 'announcement' AND related_id = :id");
            $statement->execute(['id' => $id]);
            add_notifications($pdo, "Announcement removed: $title", 'An announcement has been removed.', 'announcement', $id);
            queue_push_for_active_users($pdo, "Announcement removed: $title", 'An announcement has been removed.', 'announcements.html');
            $statement = $pdo->prepare('DELETE FROM announcements WHERE id = :id');
            $statement->execute(['id' => $id]);
        } elseif ($action === 'delete-death') {
            required_record($pdo, 'death_records', $id);
            $statement = $pdo->prepare('SELECT deceased_name FROM death_records WHERE id = :id');
            $statement->execute(['id' => $id]);
            $name = (string) $statement->fetchColumn();
            $statement = $pdo->prepare("DELETE FROM notifications WHERE related_type = 'death_notice' AND related_id = :id");
            $statement->execute(['id' => $id]);
            $statement = $pdo->prepare(
                "DELETE FROM notifications WHERE related_type = 'schedule'
                 AND related_id IN (SELECT id FROM schedules WHERE death_record_id = :id)"
            );
            $statement->execute(['id' => $id]);
            add_notifications($pdo, "Death notice removed: $name", 'A death notice has been removed.', 'death_notice', $id);
            queue_push_for_active_users($pdo, "Death notice removed: $name", 'A death notice has been removed.', 'announcements.html');
            $statement = $pdo->prepare('DELETE FROM death_records WHERE id = :id');
            $statement->execute(['id' => $id]);
        } elseif ($action === 'delete-schedule') {
            required_record($pdo, 'schedules', $id);
            $statement = $pdo->prepare('SELECT title FROM schedules WHERE id = :id');
            $statement->execute(['id' => $id]);
            $title = (string) $statement->fetchColumn();
            $statement = $pdo->prepare("DELETE FROM notifications WHERE related_type = 'schedule' AND related_id = :id");
            $statement->execute(['id' => $id]);
            add_notifications($pdo, "Schedule canceled: $title", 'A schedule has been canceled.', 'schedule', $id);
            queue_push_for_active_users($pdo, "Schedule canceled: $title", 'A schedule has been canceled.', 'calendar.html');
            $statement = $pdo->prepare('DELETE FROM schedules WHERE id = :id');
            $statement->execute(['id' => $id]);
        } else {
            if ((string) $id === $user['id']) {
                fail('The Admin account cannot be deactivated.', 403);
            }
            $statement = $pdo->prepare('SELECT role FROM users WHERE id = :id AND disabled = 0 LIMIT 1');
            $statement->execute(['id' => $id]);
            $role = $statement->fetchColumn();
            if (!$role) {
                fail('The member was not found.', 404);
            }
            if (strtolower($role) !== 'member') {
                fail('Admin accounts cannot be deactivated from the Members page.', 403);
            }
            $statement = $pdo->prepare('UPDATE users SET disabled = 1 WHERE id = :id');
            $statement->execute(['id' => $id]);
        }

        $pdo->commit();
        respond(['message' => 'The item was deleted or deactivated.']);
    }

    if ($action === 'mark-notifications-read') {
        $statement = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id');
        $statement->execute(['user_id' => $user['id']]);
        respond(['message' => 'Notifications marked as read.']);
    }

    fail('Unknown API action.', 404);
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    if ($exception->getCode() === '23000') {
        fail('That email address is already in use.', 409);
    }
    fail('The database request failed. Check the server logs for details.', 500);
}
