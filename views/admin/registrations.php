<?php
declare(strict_types=1);

$event = is_array($event ?? null) ? localize_event($event) : [];
$registrations = is_array($registrations ?? null) ? $registrations : [];
$filters = is_array($filters ?? null) ? $filters : [];

$eventId = (int) ($event['id'] ?? 0);
$capacity = (int) ($event['capacity'] ?? 0);
$totalRegistered = (int) ($event['registered_count'] ?? count($registrations));
$currentQ = (string) ($filters['q'] ?? '');
$currentSort = (string) ($filters['sort'] ?? 'newest');
$hasActiveFilters = $currentQ !== '' || $currentSort !== 'newest';

$metaParts = [];
if (!empty($event['event_date'])) {
    $metaParts[] = format_event_date((string) $event['event_date'], true);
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
        <?= e(t('form.back')) ?>
    </a>

    <div class="section-header">
        <div>
            <span class="eyebrow"><?= e(t('regs.eyebrow')) ?></span>
            <h1 class="t-title-1"><?= e((string) ($event['title'] ?? '')) ?></h1>
            <p class="t-subhead" style="margin-top: 4px;">
                <?php if (!empty($metaParts)): ?>
                    <?= e(implode(' · ', $metaParts)) ?> ·
                <?php endif; ?>
                <?= e(t('regs.count_line')) ?>
                <span class="t-num"><?= $totalRegistered ?> / <?= $capacity ?></span>
                <?php if ($hasActiveFilters): ?>
                    · <?= e(t('regs.found')) ?> <span class="t-num"><?= count($registrations) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($eventId > 0): ?>
            <a href="index.php?page=event_details&amp;id=<?= $eventId ?>" class="btn btn--outline"><?= e(t('regs.open_event')) ?></a>
        <?php endif; ?>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="<?= e(t('regs.filter_aria')) ?>">
        <input type="hidden" name="page" value="admin_registrations">
        <input type="hidden" name="id" value="<?= $eventId ?>">
        <div class="filter-grid filter-grid--compact">
            <div class="form-group">
                <label for="reg-filter-q" class="field-label"><?= e(t('regs.filter_q_label')) ?></label>
                <input
                    id="reg-filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="<?= e(t('regs.filter_q_ph')) ?>"
                    value="<?= e($currentQ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="reg-filter-sort" class="field-label"><?= e(t('events.sort_label')) ?></label>
                <select id="reg-filter-sort" name="sort" class="select-field">
                    <option value="newest"<?= $currentSort === 'newest' ? ' selected' : '' ?>><?= e(t('regs.sort_newest')) ?></option>
                    <option value="oldest"<?= $currentSort === 'oldest' ? ' selected' : '' ?>><?= e(t('regs.sort_oldest')) ?></option>
                    <option value="name_asc"<?= $currentSort === 'name_asc' ? ' selected' : '' ?>><?= e(t('regs.sort_name_asc')) ?></option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent"><?= e(t('regs.search_btn')) ?></button>
                <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--outline"><?= e(t('events.reset')) ?></a>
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
                <h2 class="t-title-3"><?= e(t('regs.empty_filtered_title')) ?></h2>
                <p><?= e(t('regs.empty_filtered_text')) ?></p>
                <a href="index.php?page=admin_registrations&amp;id=<?= $eventId ?>" class="btn btn--prominent"><?= e(t('regs.reset_filter')) ?></a>
            <?php else: ?>
                <h2 class="t-title-3"><?= e(t('regs.empty_title')) ?></h2>
                <p><?= e(t('regs.empty_text')) ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= e(t('regs.col_user')) ?></th>
                            <th><?= e(t('regs.col_email')) ?></th>
                            <th><?= e(t('regs.col_date')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrations as $index => $registration): ?>
                            <tr>
                                <td class="t-num"><?= $index + 1 ?></td>
                                <td class="cell-primary"><?= e((string) ($registration['full_name'] ?? '')) ?></td>
                                <td><?= e((string) ($registration['email'] ?? '')) ?></td>
                                <td class="t-num"><?= e(format_event_date((string) ($registration['registered_at'] ?? ''), true)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
