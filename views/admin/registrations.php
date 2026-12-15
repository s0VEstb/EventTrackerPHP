<?php
declare(strict_types=1);

$event = is_array($event ?? null) ? localize_event($event) : [];
$registrations = is_array($registrations ?? null) ? $registrations : [];

$eventId = (int) ($event['id'] ?? 0);
$capacity = (int) ($event['capacity'] ?? 0);
$isUnlimited = $capacity === 0;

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
                <span class="t-num"><?= count($registrations) ?> / <?= $isUnlimited ? '∞' : $capacity ?></span>
            </p>
        </div>
        <?php if ($eventId > 0): ?>
            <a href="index.php?page=event_details&amp;id=<?= $eventId ?>" class="btn btn--outline"><?= e(t('regs.open_event')) ?></a>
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
            <h2 class="t-title-3"><?= e(t('regs.empty_title')) ?></h2>
            <p><?= e(t('regs.empty_text')) ?></p>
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
