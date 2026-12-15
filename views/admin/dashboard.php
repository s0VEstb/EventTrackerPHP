<?php
declare(strict_types=1);

$events = is_array($events ?? null) ? $events : [];

$totalEvents = count($events);
$totalRegistered = 0;
$totalCapacity = 0;
$hasUnlimited = false;
foreach ($events as $item) {
    $totalRegistered += (int) ($item['registered_count'] ?? 0);
    $cap = (int) ($item['capacity'] ?? 0);
    if ($cap === 0) {
        $hasUnlimited = true;
    } else {
        $totalCapacity += $cap;
    }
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
            <div class="stat-card__value"><?= $totalCapacity ?><?= $hasUnlimited ? ' + ∞' : '' ?></div>
            <div class="stat-card__label"><?= e(t('admin.stat_cap')) ?></div>
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="4"/>
                    <path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
            </div>
            <h2 class="t-title-3"><?= e(t('admin.empty_title')) ?></h2>
            <p><?= e(t('admin.empty_text')) ?></p>
            <a href="index.php?page=admin_event_create" class="btn btn--prominent"><?= e(t('admin.create_btn')) ?></a>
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
                            $isUnlimited = $capacity === 0;
                            $isFull = !$isUnlimited && $registeredCount >= $capacity;
                            $categoryRaw = (string) ($event['category'] ?? '');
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
                                <td class="t-num"><?= e(format_event_date((string) ($event['event_date'] ?? ''), true)) ?></td>
                                <td class="t-num">
                                    <?php if ($isUnlimited): ?>
                                        <span class="badge badge--success"><?= $registeredCount ?> / ∞</span>
                                    <?php elseif ($isFull): ?>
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
