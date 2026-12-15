<?php
declare(strict_types=1);

$events = is_array($events ?? null) ? $events : [];
$categories = is_array($categories ?? null) ? $categories : [];
$filters = is_array($filters ?? null) ? $filters : [];

$currentQ = (string) ($filters['q'] ?? '');
$currentCategory = (string) ($filters['category'] ?? '');
$currentStatus = (string) ($filters['status'] ?? '');
$currentAvailability = (string) ($filters['availability'] ?? '');
$currentSort = (string) ($filters['sort'] ?? 'date_asc');

$hasActiveFilters = $currentQ !== ''
    || $currentCategory !== ''
    || $currentStatus !== ''
    || $currentAvailability !== ''
    || $currentSort !== 'date_asc';

$formatDateRu = static function (?string $raw): string {
    if ($raw === null || $raw === '') {
        return '';
    }
    $timestamp = strtotime($raw);
    if ($timestamp === false) {
        return $raw;
    }
    $months = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр',
        5 => 'май', 6 => 'июн', 7 => 'июл', 8 => 'авг',
        9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];
    $day = date('d', $timestamp);
    $month = $months[(int) date('n', $timestamp)] ?? date('m', $timestamp);
    $year = date('Y', $timestamp);
    $time = date('H:i', $timestamp);
    return "{$day} {$month} {$year}, {$time}";
};

$totalEvents = count($events);
$totalRegistered = 0;
$totalCapacity = 0;
foreach ($events as $item) {
    $totalRegistered += (int) ($item['registered_count'] ?? 0);
    $totalCapacity += (int) ($item['capacity'] ?? 0);
}
?>
<section class="page-enter">
    <div class="section-header">
        <div>
            <span class="eyebrow">Админ-панель</span>
            <h1 class="t-title-1">Управление событиями</h1>
        </div>
        <a href="index.php?page=admin_event_create" class="btn btn--prominent">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Создать событие
        </a>
    </div>

    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalEvents ?></div>
            <div class="stat-card__label"><?= $hasActiveFilters ? 'Найдено мероприятий' : 'Всего мероприятий' ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalRegistered ?></div>
            <div class="stat-card__label">Активных записей</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalCapacity ?></div>
            <div class="stat-card__label">Суммарная вместимость</div>
        </div>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="Фильтрация событий в админ-панели">
        <input type="hidden" name="page" value="admin">
        <div class="filter-grid filter-grid--admin">
            <div class="form-group">
                <label for="admin-filter-q" class="field-label">Поиск</label>
                <input
                    id="admin-filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="Название, место или организатор..."
                    value="<?= e($currentQ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="admin-filter-category" class="field-label">Категория</label>
                <select id="admin-filter-category" name="category" class="select-field">
                    <option value="">Все категории</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catStr = (string) $cat; ?>
                        <option value="<?= e($catStr) ?>"<?= $currentCategory === $catStr ? ' selected' : '' ?>>
                            <?= e($catStr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-status" class="field-label">Статус</label>
                <select id="admin-filter-status" name="status" class="select-field">
                    <option value=""<?= $currentStatus === '' ? ' selected' : '' ?>>Все события</option>
                    <option value="upcoming"<?= $currentStatus === 'upcoming' ? ' selected' : '' ?>>Предстоящие</option>
                    <option value="past"<?= $currentStatus === 'past' ? ' selected' : '' ?>>Прошедшие</option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-availability" class="field-label">Места</label>
                <select id="admin-filter-availability" name="availability" class="select-field">
                    <option value=""<?= $currentAvailability === '' ? ' selected' : '' ?>>Любая заполненность</option>
                    <option value="available"<?= $currentAvailability === 'available' ? ' selected' : '' ?>>Есть свободные</option>
                    <option value="full"<?= $currentAvailability === 'full' ? ' selected' : '' ?>>Мест нет (заполнены)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-sort" class="field-label">Сортировка</label>
                <select id="admin-filter-sort" name="sort" class="select-field">
                    <option value="date_asc"<?= $currentSort === 'date_asc' ? ' selected' : '' ?>>Сначала ближайшие</option>
                    <option value="date_desc"<?= $currentSort === 'date_desc' ? ' selected' : '' ?>>Сначала поздние</option>
                    <option value="popular_desc"<?= $currentSort === 'popular_desc' ? ' selected' : '' ?>>Больше участников</option>
                    <option value="title_asc"<?= $currentSort === 'title_asc' ? ' selected' : '' ?>>По названию (А–Я)</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent">Применить</button>
                <a href="index.php?page=admin" class="btn btn--outline">Сбросить</a>
            </div>
        </div>
    </form>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="4"/>
                    <path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
            </div>
            <?php if ($hasActiveFilters): ?>
                <h2 class="t-title-3">События не найдены</h2>
                <p>По выбранным фильтрам мероприятий нет. Попробуйте изменить условия поиска или сбросить их.</p>
                <a href="index.php?page=admin" class="btn btn--prominent">Сбросить фильтры</a>
            <?php else: ?>
                <h2 class="t-title-3">Мероприятий пока нет</h2>
                <p>Создайте первое событие, чтобы оно появилось в каталоге и стало доступно для записи.</p>
                <a href="index.php?page=admin_event_create" class="btn btn--prominent">Создать событие</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Событие</th>
                            <th>Категория</th>
                            <th>Дата</th>
                            <th>Записи</th>
                            <th style="text-align: right;">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <?php
                            $eventId = (int) ($event['id'] ?? 0);
                            $registeredCount = (int) ($event['registered_count'] ?? 0);
                            $capacity = (int) ($event['capacity'] ?? 0);
                            $isFull = $capacity > 0 && $registeredCount >= $capacity;
                            $isPast = function_exists('is_event_past') && is_event_past((string) ($event['event_date'] ?? ''));
                            ?>
                            <tr>
                                <td>
                                    <div class="cell-primary">
                                        <a href="index.php?page=event_details&amp;id=<?= $eventId ?>">
                                            <?= e((string) ($event['title'] ?? '')) ?>
                                        </a>
                                    </div>
                                    <?php if (!empty($event['location'])): ?>
                                        <div class="cell-sub"><?= e((string) $event['location']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge"><?= e((string) ($event['category'] ?? '')) ?></span>
                                </td>
                                <td class="t-num">
                                    <?= e($formatDateRu((string) ($event['event_date'] ?? ''))) ?>
                                    <?php if ($isPast): ?>
                                        <span class="badge badge--muted" style="margin-left: 6px;">Завершено</span>
                                    <?php endif; ?>
                                </td>
                                <td class="t-num">
                                    <?php if ($isFull): ?>
                                        <span class="badge badge--danger"><?= $registeredCount ?> / <?= $capacity ?></span>
                                    <?php else: ?>
                                        <?= $registeredCount ?> / <?= $capacity ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--tinted btn--sm">Участники</a>
                                        <a href="index.php?page=admin_event_edit&amp;id=<?= $eventId ?>" class="btn btn--outline btn--sm">Редактировать</a>
                                        <form action="index.php?page=admin_event_delete" method="POST" onsubmit="return confirm('Удалить событие?')">
                                            <input type="hidden" name="event_id" value="<?= $eventId ?>">
                                            <button type="submit" class="btn btn--destructive-ghost btn--sm">Удалить</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
