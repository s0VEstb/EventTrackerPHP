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

$formatAdminDate = static function (?string $raw): string {
    if (function_exists('format_ru_date')) {
        return format_ru_date($raw, true);
    }
    return (string) ($raw ?? '');
};

$metaParts = [];
if (!empty($event['event_date'])) {
    $metaParts[] = $formatAdminDate((string) $event['event_date']);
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
        <?= e(t('admin_back')) ?>
    </a>

    <div class="section-header">
        <div>
            <span class="eyebrow"><?= e(t('reg_list_eyebrow')) ?></span>
            <h1 class="t-title-1"><?= e((string) ($event['title'] ?? '')) ?></h1>
            <p class="t-subhead" style="margin-top: 4px;">
                <?php if (!empty($metaParts)): ?>
                    <?= e(implode(' · ', $metaParts)) ?> ·
                <?php endif; ?>
                <?= e(t('reg_list_recorded')) ?> <span class="t-num"><?= $totalRegistered ?> / <?= $capacity ?></span>
                <?php if ($hasActiveFilters): ?>
                    · <?= e(t('reg_list_found')) ?> <span class="t-num"><?= count($registrations) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($eventId > 0): ?>
            <a href="index.php?page=event_details&amp;id=<?= $eventId ?>" class="btn btn--outline"><?= e(t('reg_open_event_page')) ?></a>
        <?php endif; ?>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="<?= e(t('reg_filter_aria')) ?>">
        <input type="hidden" name="page" value="admin_registrations">
        <input type="hidden" name="id" value="<?= $eventId ?>">
        <div class="filter-grid filter-grid--compact">
            <div class="form-group">
                <label for="reg-filter-q" class="field-label"><?= e(t('reg_search_label')) ?></label>
                <input
                    id="reg-filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="<?= e(t('reg_search_placeholder')) ?>"
                    value="<?= e($currentQ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="reg-filter-sort" class="field-label"><?= e(t('filter_sort')) ?></label>
                <select id="reg-filter-sort" name="sort" class="select-field">
                    <option value="newest"<?= $currentSort === 'newest' ? ' selected' : '' ?>><?= e(t('reg_sort_newest')) ?></option>
                    <option value="oldest"<?= $currentSort === 'oldest' ? ' selected' : '' ?>><?= e(t('reg_sort_oldest')) ?></option>
                    <option value="name_asc"<?= $currentSort === 'name_asc' ? ' selected' : '' ?>><?= e(t('reg_sort_name_asc')) ?></option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent"><?= e(t('reg_find_btn')) ?></button>
                <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--outline"><?= e(t('filter_reset')) ?></a>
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
                <h2 class="t-title-3"><?= e(t('reg_empty_filtered_title')) ?></h2>
                <p><?= e(t('reg_empty_filtered_desc')) ?></p>
                <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--prominent"><?= e(t('reg_reset_filter')) ?></a>
            <?php else: ?>
                <h2 class="t-title-3"><?= e(t('reg_empty_title')) ?></h2>
                <p><?= e(t('reg_empty_desc')) ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= e(t('reg_col_participant')) ?></th>
                            <th><?= e(t('reg_col_email')) ?></th>
                            <th><?= e(t('reg_col_date')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrations as $index => $registration): ?>
                            <tr>
                                <td class="t-num"><?= $index + 1 ?></td>
                                <td class="cell-primary"><?= e((string) ($registration['full_name'] ?? '')) ?></td>
                                <td><?= e((string) ($registration['email'] ?? '')) ?></td>
                                <td class="t-num"><?= e($formatAdminDate((string) ($registration['registered_at'] ?? ''))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
