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
$hasActiveFilters = $currentQ !== '' || $currentCategory !== '' || $currentStatus !== '' || $currentAvailability !== '' || $currentSort !== 'date_asc';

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
            <span class="eyebrow"><?= e(t('admin.eyebrow')) ?></span>
            <h1 class="t-title-1"><?= e(t('admin.title')) ?></h1>
        </div>
        <a href="index.php?page=admin_event_create" class="btn btn--prominent">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <?= e(t('admin.create_btn')) ?>
        </a>
    </div>

    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalEvents ?></div>
            <div class="stat-card__label"><?= e(t('admin.stat_total')) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalRegistered ?></div>
            <div class="stat-card__label"><?= e(t('admin.stat_regs')) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-card__value"><?= $totalCapacity ?></div>
            <div class="stat-card__label"><?= e(t('admin.stat_cap')) ?></div>
        </div>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="<?= e(t('admin.filter_aria')) ?>">
        <input type="hidden" name="page" value="admin">
        <div class="filter-grid filter-grid--admin">
            <div class="form-group">
                <label for="admin-filter-q" class="field-label"><?= e(t('events.search_label')) ?></label>
                <input
                    id="admin-filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="<?= e(t('admin.filter_q_ph')) ?>"
                    value="<?= e($currentQ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="admin-filter-category" class="field-label"><?= e(t('events.category_label')) ?></label>
                <select id="admin-filter-category" name="category" class="select-field">
                    <option value=""><?= e(t('events.category_all')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catStr = (string) $cat; ?>
                        <option value="<?= e($catStr) ?>"<?= $currentCategory === $catStr ? ' selected' : '' ?>>
                            <?= e(translate_category($catStr)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-status" class="field-label"><?= e(t('admin.filter_status_label')) ?></label>
                <select id="admin-filter-status" name="status" class="select-field">
                    <option value=""<?= $currentStatus === '' ? ' selected' : '' ?>><?= e(t('admin.filter_status_all')) ?></option>
                    <option value="upcoming"<?= $currentStatus === 'upcoming' ? ' selected' : '' ?>><?= e(t('admin.filter_status_upcoming')) ?></option>
                    <option value="past"<?= $currentStatus === 'past' ? ' selected' : '' ?>><?= e(t('admin.filter_status_past')) ?></option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-availability" class="field-label"><?= e(t('admin.filter_avail_label')) ?></label>
                <select id="admin-filter-availability" name="availability" class="select-field">
                    <option value=""<?= $currentAvailability === '' ? ' selected' : '' ?>><?= e(t('admin.filter_avail_all')) ?></option>
                    <option value="available"<?= $currentAvailability === 'available' ? ' selected' : '' ?>><?= e(t('admin.filter_avail_open')) ?></option>
                    <option value="full"<?= $currentAvailability === 'full' ? ' selected' : '' ?>><?= e(t('admin.filter_avail_full')) ?></option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-filter-sort" class="field-label"><?= e(t('events.sort_label')) ?></label>
                <select id="admin-filter-sort" name="sort" class="select-field">
                    <option value="date_asc"<?= $currentSort === 'date_asc' ? ' selected' : '' ?>><?= e(t('events.sort_date_asc')) ?></option>
                    <option value="date_desc"<?= $currentSort === 'date_desc' ? ' selected' : '' ?>><?= e(t('events.sort_date_desc')) ?></option>
                    <option value="popular_desc"<?= $currentSort === 'popular_desc' ? ' selected' : '' ?>><?= e(t('admin.sort_popular')) ?></option>
                    <option value="title_asc"<?= $currentSort === 'title_asc' ? ' selected' : '' ?>><?= e(t('events.sort_title_asc')) ?></option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent"><?= e(t('events.apply')) ?></button>
                <a href="index.php?page=admin" class="btn btn--outline"><?= e(t('events.reset')) ?></a>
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
                <h2 class="t-title-3"><?= e(t('admin.empty_filtered_title')) ?></h2>
                <p><?= e(t('admin.empty_filtered_text')) ?></p>
                <a href="index.php?page=admin" class="btn btn--prominent"><?= e(t('events.reset_filters')) ?></a>
            <?php else: ?>
                <h2 class="t-title-3"><?= e(t('admin.empty_title')) ?></h2>
                <p><?= e(t('admin.empty_text')) ?></p>
                <a href="index.php?page=admin_event_create" class="btn btn--prominent"><?= e(t('admin.create_btn')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= e(t('admin.col_event')) ?></th>
                            <th><?= e(t('admin.col_category')) ?></th>
                            <th><?= e(t('admin.col_date')) ?></th>
                            <th><?= e(t('admin.col_regs')) ?></th>
                            <th style="text-align: right;"><?= e(t('admin.col_actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <?php
                            $event = localize_event($event);
                            $eventId = (int) ($event['id'] ?? 0);
                            $registeredCount = (int) ($event['registered_count'] ?? 0);
                            $capacity = (int) ($event['capacity'] ?? 0);
                            $isFull = $registeredCount >= $capacity;
                            $categoryRaw = (string) ($event['category'] ?? '');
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
                                    <span class="badge"><?= e(translate_category($categoryRaw)) ?></span>
                                </td>
                                <td class="t-num">
                                    <?= e(format_event_date((string) ($event['event_date'] ?? ''), true)) ?>
                                    <?php if ($isPast): ?>
                                        <span class="badge badge--muted" style="margin-left: 6px;"><?= e(t('event.status_past')) ?></span>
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
                                        <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--tinted btn--sm"><?= e(t('admin.btn_participants')) ?></a>
                                        <a href="index.php?page=admin_event_edit&amp;id=<?= $eventId ?>" class="btn btn--outline btn--sm"><?= e(t('admin.btn_edit')) ?></a>
                                        <form action="index.php?page=admin_event_delete" method="POST" onsubmit="return confirm('<?= e(t('admin.confirm_delete')) ?>')">
                                            <input type="hidden" name="event_id" value="<?= $eventId ?>">
                                            <button type="submit" class="btn btn--destructive-ghost btn--sm"><?= e(t('admin.btn_delete')) ?></button>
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
