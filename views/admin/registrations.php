<?php
declare(strict_types=1);

$event = is_array($event ?? null) ? $event : [];
$registrations = is_array($registrations ?? null) ? $registrations : [];

$eventId = (int) ($event['id'] ?? 0);
$capacity = (int) ($event['capacity'] ?? 0);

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
                Записалось: <span class="t-num"><?= count($registrations) ?> / <?= $capacity ?></span>
            </p>
        </div>
        <?php if ($eventId > 0): ?>
            <a href="index.php?page=event_details&amp;id=<?= $eventId ?>" class="btn btn--outline">Открыть страницу события</a>
        <?php endif; ?>
    </div>

    <?php if (empty($registrations)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                </svg>
            </div>
            <h2 class="t-title-3">Пока никто не записался</h2>
            <p>Как только пользователи зарегистрируются на мероприятие, их список появится здесь.</p>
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
