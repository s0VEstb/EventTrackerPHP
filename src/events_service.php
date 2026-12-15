<?php

declare(strict_types=1);

/**
 * Parses HTML datetime-local or SQL datetime strings into 'Y-m-d H:i:s'.
 */
function normalize_event_datetime(string $raw): ?string
{
    $value = trim($raw);
    if ($value === '') {
        return null;
    }

    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
        $dt = DateTimeImmutable::createFromFormat($format, $value);
        if ($dt !== false && $dt->format($format) === $value) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    return null;
}

/**
 * Fetches events with participant counts using optional search, category, sort, and limit.
 */
function get_events(PDO $pdo, array $filters = []): array
{
    $conditions = [];
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $conditions[] = '(e.title LIKE :q_title OR e.location LIKE :q_location OR e.description LIKE :q_desc OR e.organizer_name LIKE :q_org)';
        $params[':q_title'] = $like;
        $params[':q_location'] = $like;
        $params[':q_desc'] = $like;
        $params[':q_org'] = $like;
    }

    $category = trim((string) ($filters['category'] ?? ''));
    if ($category !== '') {
        $conditions[] = 'e.category = :category';
        $params[':category'] = $category;
    }

    $status = (string) ($filters['status'] ?? '');
    if (!empty($filters['upcoming_only']) || $status === 'upcoming') {
        $conditions[] = 'e.event_date >= :now';
        $params[':now'] = date('Y-m-d H:i:s');
    } elseif ($status === 'past') {
        $conditions[] = 'e.event_date < :now';
        $params[':now'] = date('Y-m-d H:i:s');
    }

    $having = match ((string) ($filters['availability'] ?? '')) {
        'available' => ' HAVING COUNT(r.id) < e.capacity',
        'full' => ' HAVING COUNT(r.id) >= e.capacity',
        default => '',
    };

    $orderBy = match ((string) ($filters['sort'] ?? 'date_asc')) {
        'date_desc' => 'e.event_date DESC, e.id DESC',
        'title_asc' => 'e.title ASC, e.event_date ASC',
        'popular_desc' => 'registered_count DESC, e.event_date ASC',
        default => 'e.event_date ASC, e.id ASC',
    };

    $sql = 'SELECT e.*, COUNT(r.id) AS registered_count
            FROM events e
            LEFT JOIN registrations r ON r.event_id = e.id';
    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' GROUP BY e.id' . $having . ' ORDER BY ' . $orderBy;

    $limit = isset($filters['limit']) ? (int) $filters['limit'] : null;
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT :limit';
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    if ($limit !== null && $limit > 0) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    }
    $stmt->execute();

    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['capacity'] = (int) $row['capacity'];
        $row['created_by'] = (int) $row['created_by'];
        $row['registered_count'] = (int) $row['registered_count'];
    }

    return $rows;
}

/**
 * Fetches a single event with registered_count by ID, or null if not found.
 */
function get_event_by_id(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT e.*, COUNT(r.id) AS registered_count
         FROM events e
         LEFT JOIN registrations r ON r.event_id = e.id
         WHERE e.id = :id
         GROUP BY e.id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }

    $row['id'] = (int) $row['id'];
    $row['capacity'] = (int) $row['capacity'];
    $row['created_by'] = (int) $row['created_by'];
    $row['registered_count'] = (int) $row['registered_count'];

    return $row;
}

/**
 * Returns sorted unique event categories for the catalog filter dropdown.
 *
 * @return string[]
 */
function get_event_categories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT DISTINCT category FROM events ORDER BY category ASC');
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Validates event form fields; returns ['field' => 'message'] or [] if valid.
 *
 * @return array<string, string>
 */
function validate_event_data(array $input): array
{
    $errors = [];
    $len = static fn (string $v): int => function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v);

    $title = trim((string) ($input['title'] ?? ''));
    if ($len($title) < 3 || $len($title) > 180) {
        $errors['title'] = 'Название должно содержать от 3 до 180 символов.';
    }

    $category = trim((string) ($input['category'] ?? ''));
    if ($len($category) < 2 || $len($category) > 80) {
        $errors['category'] = 'Категория должна содержать от 2 до 80 символов.';
    }

    if (normalize_event_datetime((string) ($input['event_date'] ?? '')) === null) {
        $errors['event_date'] = 'Укажите корректную дату и время проведения.';
    }

    $location = trim((string) ($input['location'] ?? ''));
    if ($len($location) < 2 || $len($location) > 255) {
        $errors['location'] = 'Место проведения должно содержать от 2 до 255 символов.';
    }

    $organizer = trim((string) ($input['organizer_name'] ?? ''));
    if ($len($organizer) < 2 || $len($organizer) > 150) {
        $errors['organizer_name'] = 'Организатор должен содержать от 2 до 150 символов.';
    }

    $capacity = filter_var($input['capacity'] ?? null, FILTER_VALIDATE_INT);
    if ($capacity === false || $capacity < 1 || $capacity > 100000) {
        $errors['capacity'] = 'Укажите вместимость от 1 до 100 000 участников.';
    }

    $description = trim((string) ($input['description'] ?? ''));
    if ($len($description) < 10) {
        $errors['description'] = 'Описание должно содержать минимум 10 символов.';
    }

    return $errors;
}

/**
 * Inserts a new event record and returns its generated ID.
 */
function create_event(PDO $pdo, array $data, int $adminId): int
{
    $eventDate = normalize_event_datetime((string) ($data['event_date'] ?? ''))
        ?? throw new InvalidArgumentException('Invalid event_date.');

    $stmt = $pdo->prepare(
        'INSERT INTO events (title, category, event_date, location, organizer_name, capacity, description, image_path, created_by)
         VALUES (:title, :category, :event_date, :location, :organizer_name, :capacity, :description, :image_path, :created_by)'
    );
    $stmt->execute([
        ':title' => trim((string) $data['title']),
        ':category' => trim((string) $data['category']),
        ':event_date' => $eventDate,
        ':location' => trim((string) $data['location']),
        ':organizer_name' => trim((string) $data['organizer_name']),
        ':capacity' => (int) $data['capacity'],
        ':description' => trim((string) $data['description']),
        ':image_path' => !empty($data['image_path']) ? (string) $data['image_path'] : null,
        ':created_by' => $adminId,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Updates an existing event, keeping previous image_path when no new image is given.
 */
function update_event(PDO $pdo, int $id, array $data): bool
{
    if ($id <= 0) {
        return false;
    }

    $eventDate = normalize_event_datetime((string) ($data['event_date'] ?? ''))
        ?? throw new InvalidArgumentException('Invalid event_date.');

    $hasNewImage = !empty($data['image_path']);
    $sql = 'UPDATE events
            SET title = :title,
                category = :category,
                event_date = :event_date,
                location = :location,
                organizer_name = :organizer_name,
                capacity = :capacity,
                description = :description';
    if ($hasNewImage) {
        $sql .= ', image_path = :image_path';
    }
    $sql .= ' WHERE id = :id';

    $params = [
        ':title' => trim((string) $data['title']),
        ':category' => trim((string) $data['category']),
        ':event_date' => $eventDate,
        ':location' => trim((string) $data['location']),
        ':organizer_name' => trim((string) $data['organizer_name']),
        ':capacity' => (int) $data['capacity'],
        ':description' => trim((string) $data['description']),
        ':id' => $id,
    ];
    if ($hasNewImage) {
        $params[':image_path'] = (string) $data['image_path'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->rowCount() > 0;
}

/**
 * Deletes an event by ID and removes its local uploaded poster if present.
 */
function delete_event(PDO $pdo, int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    $findStmt = $pdo->prepare('SELECT image_path FROM events WHERE id = :id LIMIT 1');
    $findStmt->execute([':id' => $id]);
    $imagePath = $findStmt->fetchColumn();

    $delStmt = $pdo->prepare('DELETE FROM events WHERE id = :id');
    $delStmt->execute([':id' => $id]);
    $deleted = $delStmt->rowCount() > 0;

    if ($deleted && is_string($imagePath) && str_starts_with($imagePath, 'uploads/events/')) {
        $safeFile = dirname(__DIR__) . '/uploads/events/' . basename($imagePath);
        if (is_file($safeFile)) {
            @unlink($safeFile);
        }
    }

    return $deleted;
}
