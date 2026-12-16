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
        $dt = DateTimeImmutable::createFromFormat('!' . $format, $value);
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
        $conditions[] = '(e.title LIKE :q_title OR e.title_ky LIKE :q_title_ky OR e.title_tr LIKE :q_title_tr OR e.location LIKE :q_location OR e.location_ky LIKE :q_location_ky OR e.location_tr LIKE :q_location_tr OR e.description LIKE :q_desc OR e.description_ky LIKE :q_desc_ky OR e.description_tr LIKE :q_desc_tr OR e.organizer_name LIKE :q_org OR e.organizer_name_ky LIKE :q_org_ky OR e.organizer_name_tr LIKE :q_org_tr)';
        $params[':q_title'] = $like;
        $params[':q_title_ky'] = $like;
        $params[':q_title_tr'] = $like;
        $params[':q_location'] = $like;
        $params[':q_location_ky'] = $like;
        $params[':q_location_tr'] = $like;
        $params[':q_desc'] = $like;
        $params[':q_desc_ky'] = $like;
        $params[':q_desc_tr'] = $like;
        $params[':q_org'] = $like;
        $params[':q_org_ky'] = $like;
        $params[':q_org_tr'] = $like;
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
function validate_event_data(array $input, ?string $existingEventDate = null): array
{
    $errors = [];
    $len = static fn (string $v): int => function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v);

    $title = trim((string) ($input['title'] ?? ''));
    if ($len($title) < 3 || $len($title) > 180) {
        $errors['title'] = t('val.event_title');
    }

    $category = trim((string) ($input['category'] ?? ''));
    if ($len($category) < 2 || $len($category) > 80) {
        $errors['category'] = t('val.event_category');
    }

    $normalizedDate = normalize_event_datetime((string) ($input['event_date'] ?? ''));
    if ($normalizedDate === null) {
        $errors['event_date'] = t('val.event_date');
    } else {
        $existingNormalized = $existingEventDate !== null ? normalize_event_datetime($existingEventDate) : null;
        $isUnchangedExisting = $existingNormalized !== null && $normalizedDate === $existingNormalized;
        if (!$isUnchangedExisting) {
            $eventTimestamp = strtotime($normalizedDate);
            if ($eventTimestamp === false || $eventTimestamp <= time() + 3600) {
                $errors['event_date'] = t('val.event_date_future');
            }
        }
    }

    $location = trim((string) ($input['location'] ?? ''));
    if ($len($location) < 2 || $len($location) > 255) {
        $errors['location'] = t('val.event_location');
    }

    $organizer = trim((string) ($input['organizer_name'] ?? ''));
    if ($len($organizer) < 2 || $len($organizer) > 150) {
        $errors['organizer_name'] = t('val.event_organizer');
    }

    $capacity = filter_var($input['capacity'] ?? null, FILTER_VALIDATE_INT);
    if ($capacity === false || $capacity < 20 || $capacity > 100000) {
        $errors['capacity'] = t('val.event_capacity');
    }

    $description = trim((string) ($input['description'] ?? ''));
    if ($len($description) < 10) {
        $errors['description'] = t('val.event_desc');
    }

    foreach (['ky', 'tr'] as $langCode) {
        if ($len(trim((string) ($input['title_' . $langCode] ?? ''))) > 180) {
            $errors['title_' . $langCode] = t('val.event_title');
        }
        if ($len(trim((string) ($input['location_' . $langCode] ?? ''))) > 255) {
            $errors['location_' . $langCode] = t('val.event_location');
        }
        if ($len(trim((string) ($input['organizer_name_' . $langCode] ?? ''))) > 150) {
            $errors['organizer_name_' . $langCode] = t('val.event_organizer');
        }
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
    $opt = static fn (string $k): ?string => trim((string) ($data[$k] ?? '')) !== '' ? trim((string) $data[$k]) : null;

    $stmt = $pdo->prepare(
        'INSERT INTO events (
            title, category, event_date, location, organizer_name, capacity, description,
            title_ky, location_ky, organizer_name_ky, description_ky,
            title_tr, location_tr, organizer_name_tr, description_tr,
            image_path, created_by
        ) VALUES (
            :title, :category, :event_date, :location, :organizer_name, :capacity, :description,
            :title_ky, :location_ky, :organizer_name_ky, :description_ky,
            :title_tr, :location_tr, :organizer_name_tr, :description_tr,
            :image_path, :created_by
        )'
    );
    $stmt->execute([
        ':title' => trim((string) $data['title']),
        ':category' => trim((string) $data['category']),
        ':event_date' => $eventDate,
        ':location' => trim((string) $data['location']),
        ':organizer_name' => trim((string) $data['organizer_name']),
        ':capacity' => (int) $data['capacity'],
        ':description' => trim((string) $data['description']),
        ':title_ky' => $opt('title_ky'),
        ':location_ky' => $opt('location_ky'),
        ':organizer_name_ky' => $opt('organizer_name_ky'),
        ':description_ky' => $opt('description_ky'),
        ':title_tr' => $opt('title_tr'),
        ':location_tr' => $opt('location_tr'),
        ':organizer_name_tr' => $opt('organizer_name_tr'),
        ':description_tr' => $opt('description_tr'),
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
    $opt = static fn (string $k): ?string => trim((string) ($data[$k] ?? '')) !== '' ? trim((string) $data[$k]) : null;

    $hasNewImage = !empty($data['image_path']);
    $sql = 'UPDATE events
            SET title = :title,
                category = :category,
                event_date = :event_date,
                location = :location,
                organizer_name = :organizer_name,
                capacity = :capacity,
                description = :description,
                title_ky = :title_ky,
                location_ky = :location_ky,
                organizer_name_ky = :organizer_name_ky,
                description_ky = :description_ky,
                title_tr = :title_tr,
                location_tr = :location_tr,
                organizer_name_tr = :organizer_name_tr,
                description_tr = :description_tr';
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
        ':title_ky' => $opt('title_ky'),
        ':location_ky' => $opt('location_ky'),
        ':organizer_name_ky' => $opt('organizer_name_ky'),
        ':description_ky' => $opt('description_ky'),
        ':title_tr' => $opt('title_tr'),
        ':location_tr' => $opt('location_tr'),
        ':organizer_name_tr' => $opt('organizer_name_tr'),
        ':description_tr' => $opt('description_tr'),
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
