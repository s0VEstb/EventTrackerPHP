<?php

declare(strict_types=1);

/**
 * Registers a user for an event inside a transaction to prevent overbooking.
 *
 * @return array{ok: bool, message: string}
 */
function register_for_event(PDO $pdo, int $userId, int $eventId): array
{
    if ($userId <= 0 || $eventId <= 0) {
        return ['ok' => false, 'message' => 'Некорректные данные для записи.'];
    }

    try {
        $pdo->beginTransaction();

        $eventStmt = $pdo->prepare('SELECT id, capacity, event_date FROM events WHERE id = :id FOR UPDATE');
        $eventStmt->execute([':id' => $eventId]);
        $event = $eventStmt->fetch();
        if ($event === false) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Мероприятие не найдено.'];
        }

        $eventTimestamp = strtotime((string) $event['event_date']);
        if ($eventTimestamp !== false && $eventTimestamp < time()) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Нельзя записаться на прошедшее мероприятие.'];
        }

        $dupStmt = $pdo->prepare(
            'SELECT 1 FROM registrations WHERE user_id = :user_id AND event_id = :event_id LIMIT 1'
        );
        $dupStmt->execute([':user_id' => $userId, ':event_id' => $eventId]);
        if ($dupStmt->fetchColumn() !== false) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Вы уже записаны на это мероприятие.'];
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = :event_id');
        $countStmt->execute([':event_id' => $eventId]);
        if ((int) $countStmt->fetchColumn() >= (int) $event['capacity']) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Свободных мест на мероприятие больше нет.'];
        }

        $insertStmt = $pdo->prepare(
            'INSERT INTO registrations (user_id, event_id) VALUES (:user_id, :event_id)'
        );
        $insertStmt->execute([':user_id' => $userId, ':event_id' => $eventId]);
        $pdo->commit();

        return ['ok' => true, 'message' => 'Вы успешно записались на мероприятие.'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'message' => 'Вы уже записаны на это мероприятие.'];
        }
        throw $e;
    }
}

function cancel_registration(PDO $pdo, int $userId, int $eventId): bool
{
    if ($userId <= 0 || $eventId <= 0) {
        return false;
    }

    $eventStmt = $pdo->prepare('SELECT event_date FROM events WHERE id = :id LIMIT 1');
    $eventStmt->execute([':id' => $eventId]);
    $eventDate = $eventStmt->fetchColumn();
    if ($eventDate !== false) {
        $eventTimestamp = strtotime((string) $eventDate);
        if ($eventTimestamp !== false && $eventTimestamp < time()) {
            return false;
        }
    }

    $stmt = $pdo->prepare('DELETE FROM registrations WHERE user_id = :user_id AND event_id = :event_id');
    $stmt->execute([':user_id' => $userId, ':event_id' => $eventId]);

    return $stmt->rowCount() > 0;
}

function is_user_registered(PDO $pdo, int $userId, int $eventId): bool
{
    if ($userId <= 0 || $eventId <= 0) {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT 1 FROM registrations WHERE user_id = :user_id AND event_id = :event_id LIMIT 1'
    );
    $stmt->execute([':user_id' => $userId, ':event_id' => $eventId]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Returns all events the given user is registered for, ordered by event date.
 */
function get_user_registrations(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT e.*,
                r.registered_at,
                (SELECT COUNT(*) FROM registrations rc WHERE rc.event_id = e.id) AS registered_count
         FROM registrations r
         INNER JOIN events e ON e.id = r.event_id
         WHERE r.user_id = :user_id
         ORDER BY e.event_date ASC, e.id ASC'
    );
    $stmt->execute([':user_id' => $userId]);

    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['capacity'] = (int) $row['capacity'];
        $row['registered_count'] = (int) $row['registered_count'];
    }

    return $rows;
}

/**
 * Returns participants registered for a specific event with optional search and sorting.
 */
function get_event_registrations(PDO $pdo, int $eventId, array $filters = []): array
{
    $sql = 'SELECT u.id, u.full_name, u.email, r.registered_at
            FROM registrations r
            INNER JOIN users u ON u.id = r.user_id
            WHERE r.event_id = :event_id';
    $params = [':event_id' => $eventId];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $sql .= ' AND (u.full_name LIKE :q_name OR u.email LIKE :q_email)';
        $params[':q_name'] = $like;
        $params[':q_email'] = $like;
    }

    $orderBy = match ((string) ($filters['sort'] ?? 'newest')) {
        'oldest' => 'r.registered_at ASC, r.id ASC',
        'name_asc' => 'u.full_name ASC, r.id DESC',
        default => 'r.registered_at DESC, r.id DESC',
    };
    $sql .= ' ORDER BY ' . $orderBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}
