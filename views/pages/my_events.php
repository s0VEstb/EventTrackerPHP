<?php

declare(strict_types=1);

$myEvents = is_array($myEvents ?? null) ? $myEvents : [];
?>
<section class="page-enter">
    <div class="section-header">
        <div>
            <span class="eyebrow"><?= e(t('my.eyebrow')) ?></span>
            <h1 class="t-title-1"><?= e(t('my.title')) ?></h1>
        </div>
        <a href="index.php?page=events" class="btn btn--outline"><?= e(t('my.find_more')) ?></a>
    </div>

    <?php if (empty($myEvents)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="4"/>
                    <path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
            </div>
            <h2 class="t-title-3"><?= e(t('my.empty_title')) ?></h2>
            <p><?= e(t('my.empty_text')) ?></p>
            <a href="index.php?page=events" class="btn btn--prominent"><?= e(t('my.empty_cta')) ?></a>
        </div>
    <?php else: ?>
        <div class="ticket-list">
            <?php foreach ($myEvents as $event): ?>
                <?php
                $event = localize_event($event);
                $eventId = (int) ($event['id'] ?? 0);
                $dayMonth = format_ru_day_month((string) ($event['event_date'] ?? ''));
                $detailsUrl = 'index.php?page=event_details&id=' . $eventId;
                $timeStamp = strtotime((string) ($event['event_date'] ?? ''));
                $timeOnly = $timeStamp !== false ? date('H:i', $timeStamp) : '';
                $categoryRaw = (string) ($event['category'] ?? '');
                $isPast = is_event_past((string) ($event['event_date'] ?? ''));
                ?>
                <div class="ticket-row">
                    <div class="ticket-main">
                        <div class="date-box" aria-hidden="true">
                            <span class="date-box__day"><?= e($dayMonth['day']) ?></span>
                            <span class="date-box__month"><?= e($dayMonth['month']) ?></span>
                        </div>

                        <div class="ticket-info">
                            <h2 class="ticket-title">
                                <a href="<?= e($detailsUrl) ?>"><?= e((string) ($event['title'] ?? '')) ?></a>
                            </h2>
                            <div class="ticket-meta">
                                <span class="badge"><?= e(translate_category($categoryRaw)) ?></span>
                                <span>
                                    <?php if ($timeOnly !== ''): ?>
                                        <?= e($timeOnly) ?> ·
                                    <?php endif; ?>
                                    <?= e((string) ($event['location'] ?? '')) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="ticket-actions">
                        <a href="<?= e($detailsUrl) ?>" class="btn btn--tinted btn--sm"><?= e(t('my.details_btn')) ?></a>
                        <?php if ($isPast): ?>
                            <span class="badge badge--muted"><?= e(t('my.status_past')) ?></span>
                        <?php else: ?>
                            <form action="index.php?page=cancel_registration" method="POST">
                                <input type="hidden" name="event_id" value="<?= $eventId ?>">
                                <button type="submit" class="btn btn--destructive-ghost btn--sm"><?= e(t('my.cancel_btn')) ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
