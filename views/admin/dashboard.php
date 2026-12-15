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

$formatAdminDate = static function (?string $raw): string {
    if (function_exists('format_ru_date')) {
        return format_ru_date($raw, true);
    }
    return (string) ($raw ?? '');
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
            <span class="eyebrow"><?= e(t('admin_eyebrow')) ?></span>
            <h1 class="t-title-1"><?= e(t('admin_title')) ?></h1>
        </div>
        <a href="index.php?page=admin_event_create" class="btn btn--prominent">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <?= e(t('admin_create_btn')) ?>
        </a>
    </div>

    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalEvents ?></div>
            <div class="stat-card__label"><?= e($hasActiveFilters ? t('admin_stat_found') : t('admin_stat_total')) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalRegistered ?></div>
            <div class="stat-card__label"><?= e(t('admin_stat_registrations')) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalCapacity ?></div>
            <div class="stat-card__label"><?= e(t('admin_stat_capacity')) ?></div>
        </div>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="<?= e(t('admin_filter_aria')) ?>">
        <input type="hidden" name="page" value="admin">
        <div class="filter-grid filter-grid--admin">
            <div class="form-group">
                <label for="admin-filter-q" class="field-label"><?= e(t('filter_search')) ?></label>
                <input
                    id="admin-filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="<?= e(t('admin_search_placeholder')) ?>"
                    value="<?= e($currentQ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="admin-filter-category" class="field-label"><?= e(t('filter_category')) ?></label>
                <select id="admin-filter-category" name="category" class="select-field">
                    <option value=""><?= e(t('filter_all_categories')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catStr = (string) $cat; ?>
                        <option value="<?= e($catStr) ?>"<?= $currentCategory === $catStr ? ' selected' : '' ?>>
                            <?= e($catStr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-status" class="field-label"><?= e(t('admin_filter_status')) ?></label>
                <select id="admin-filter-status" name="status" class="select-field">
                    <option value=""<?= $currentStatus === '' ? ' selected' : '' ?>><?= e(t('admin_status_all')) ?></option>
                    <option value="upcoming"<?= $currentStatus === 'upcoming' ? ' selected' : '' ?>><?= e(t('admin_status_upcoming')) ?></option>
                    <option value="past"<?= $currentStatus === 'past' ? ' selected' : '' ?>><?= e(t('admin_status_past')) ?></option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-availability" class="field-label"><?= e(t('admin_filter_availability')) ?></label>
                <select id="admin-filter-availability" name="availability" class="select-field">
                    <option value=""<?= $currentAvailability === '' ? ' selected' : '' ?>><?= e(t('admin_avail_all')) ?></option>
                    <option value="available"<?= $currentAvailability === 'available' ? ' selected' : '' ?>><?= e(t('admin_avail_available')) ?></option>
                    <option value="full"<?= $currentAvailability === 'full' ? ' selected' : '' ?>><?= e(t('admin_avail_full')) ?></option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-sort" class="field-label"><?= e(t('filter_sort')) ?></label>
                <select id="admin-filter-sort" name="sort" class="select-field">
                    <option value="date_asc"<?= $currentSort === 'date_asc' ? ' selected' : '' ?>><?= e(t('sort_date_asc')) ?></option>
                    <option value="date_desc"<?= $currentSort === 'date_desc' ? ' selected' : '' ?>><?= e(t('sort_date_desc')) ?></option>
                    <option value="popular_desc"<?= $currentSort === 'popular_desc' ? ' selected' : '' ?>><?= e(t('sort_popular_desc')) ?></option>
                    <option value="title_asc"<?= $currentSort === 'title_asc' ? ' selected' : '' ?>><?= e(t('sort_title_asc')) ?></option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent"><?= e(t('filter_apply')) ?></button>
                <a href="index.php?page=admin" class="btn btn--outline"><?= e(t('filter_reset')) ?></a>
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
                <h2 class="t-title-3"><?= e(t('admin_empty_filtered_title')) ?></h2>
                <p><?= e(t('admin_empty_filtered_desc')) ?></p>
                <a href="index.php?page=admin" class="btn btn--prominent"><?= e(t('filter_reset_all')) ?></a>
            <?php else: ?>
                <h2 class="t-title-3"><?= e(t('admin_empty_title')) ?></h2>
                <p><?= e(t('admin_empty_desc')) ?></p>
                <a href="index.php?page=admin_event_create" class="btn btn--prominent"><?= e(t('admin_create_btn')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= e(t('admin_col_event')) ?></th>
                            <th><?= e(t('admin_col_category')) ?></th>
                            <th><?= e(t('admin_col_date')) ?></th>
                            <th><?= e(t('admin_col_registrations')) ?></th>
                            <th style="text-align: right;"><?= e(t('admin_col_actions')) ?></th>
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
                                    <?= e($formatAdminDate((string) ($event['event_date'] ?? ''))) ?>
                                    <?php if ($isPast): ?>
                                        <span class="badge badge--muted" style="margin-left: 6px;"><?= e(t('badge_finished')) ?></span>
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
                                        <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--tinted btn--sm"><?= e(t('admin_action_participants')) ?></a>
                                        <a href="index.php?page=admin_event_edit&amp;id=<?= $eventId ?>" class="btn btn--outline btn--sm"><?= e(t('admin_action_edit')) ?></a>
                                        <form action="index.php?page=admin_event_delete" method="POST" onsubmit="return confirm('<?= e(t('admin_delete_confirm')) ?>')">
                                            <input type="hidden" name="event_id" value="<?= $eventId ?>">
                                            <button type="submit" class="btn btn--destructive-ghost btn--sm"><?= e(t('admin_action_delete')) ?></button>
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
