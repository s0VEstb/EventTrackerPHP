<?php
declare(strict_types=1);

$event = is_array($event ?? null) ? $event : [];
$registrations = is_array($registrations ?? null) ? $registrations : [];
$filters = is_array($filters ?? null) ? $filters : [];

$eventId = (int) ($event['id'] ?? 0);
$capacity = (int) ($event['capacity'] ?? 0);
$totalRegistered = (int) ($event['registered_count'] ?? count($registrations));
$currentQ = (string) ($filters['q'] ?? '');
$currentSort = (string) ($filters['sort'] ?? 'newest');
$hasActiveFilters = $currentQ !== '' || $currentSort !== 'newest';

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

$metaParts = [];
if (!empty($event['event_date'])) {
    $metaParts[] = $formatDateRu((string) $event['event_date']);
}
if (!empty($event['location'])) {
    $metaParts[] = (string) $event['location'];
}
?>
<section class="page-enter">
    <a href="index.php?page=admin" class="back-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
        Назад в админ-панель
    </a>

    <div class="section-header">
        <div>
            <span class="eyebrow">Список участников</span>
            <h1 class="t-title-1"><?= e((string) ($event['title'] ?? '')) ?></h1>
            <p class="t-subhead" style="margin-top: 4px;">
                <?php if (!empty($metaParts)): ?>
                    <?= e(implode(' · ', $metaParts)) ?> ·
                <?php endif; ?>
                Записалось: <span class="t-num"><?= $totalRegistered ?> / <?= $capacity ?></span>
                <?php if ($hasActiveFilters): ?>
                    · Найдено: <span class="t-num"><?= count($registrations) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($eventId > 0): ?>
            <a href="index.php?page=event_details&amp;id=<?= $eventId ?>" class="btn btn--outline">Открыть страницу события</a>
        <?php endif; ?>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="Поиск участников">
        <input type="hidden" name="page" value="admin_registrations">
        <input type="hidden" name="id" value="<?= $eventId ?>">
        <div class="filter-grid filter-grid--compact">
            <div class="form-group">
                <label for="reg-filter-q" class="field-label">Поиск участника</label>
                <input
                    id="reg-filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="Имя или email..."
                    value="<?= e($currentQ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="reg-filter-sort" class="field-label">Сортировка</label>
                <select id="reg-filter-sort" name="sort" class="select-field">
                    <option value="newest"<?= $currentSort === 'newest' ? ' selected' : '' ?>>Сначала новые</option>
                    <option value="oldest"<?= $currentSort === 'oldest' ? ' selected' : '' ?>>Сначала ранние</option>
                    <option value="name_asc"<?= $currentSort === 'name_asc' ? ' selected' : '' ?>>По имени (А–Я)</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent">Найти</button>
                <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--outline">Сбросить</a>
            </div>
        </div>
    </form>

    <?php if (empty($registrations)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                </svg>
            </div>
            <?php if ($hasActiveFilters): ?>
                <h2 class="t-title-3">Участники не найдены</h2>
                <p>По вашему запросу совпадений нет. Попробуйте изменить поиск или сбросить фильтр.</p>
                <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--prominent">Сбросить фильтр</a>
            <?php else: ?>
                <h2 class="t-title-3">Пока никто не записался</h2>
                <p>Как только пользователи зарегистрируются на мероприятие, их список появится здесь.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Участник</th>
                            <th>Email</th>
                            <th>Дата записи</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrations as $index => $registration): ?>
                            <tr>
                                <td class="t-num"><?= $index + 1 ?></td>
                                <td class="cell-primary"><?= e((string) ($registration['full_name'] ?? '')) ?></td>
                                <td><?= e((string) ($registration['email'] ?? '')) ?></td>
                                <td class="t-num"><?= e($formatDateRu((string) ($registration['registered_at'] ?? ''))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
