<?php

declare(strict_types=1);

$event = is_array($event ?? null) ? localize_event($event) : [];
$isRegistered = (bool) ($isRegistered ?? false);
$isLoggedIn = is_array($currentUser ?? null);

$eventId = (int) ($event['id'] ?? 0);
$registered = (int) ($event['registered_count'] ?? 0);
$capacity = (int) ($event['capacity'] ?? 0);
$seatsLeft = max(0, $capacity - $registered);
$isFull = $seatsLeft <= 0;
$isPast = is_event_past((string) ($event['event_date'] ?? ''));
$imagePath = trim((string) ($event['image_path'] ?? ''));
$categoryRaw = (string) ($event['category'] ?? '');
?>
<section class="page-enter">
    <a href="index.php?page=events" class="back-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
        <?= e(t('details.back')) ?>
    </a>

    <div class="detail-layout">
        <div>
            <?php if ($imagePath !== ''): ?>
                <div class="detail-cover">
                    <img src="<?= e($imagePath) ?>" alt="<?= e((string) ($event['title'] ?? '')) ?>">
                </div>
            <?php else: ?>
                <div class="detail-cover event-cover--placeholder">
                    <span class="placeholder-tag"><?= e(translate_category($categoryRaw)) ?></span>
                    <span class="placeholder-date t-num"><?= e(format_ru_short_date((string) ($event['event_date'] ?? ''))) ?></span>
                </div>
            <?php endif; ?>

            <div class="event-meta" style="margin-bottom: var(--space-3);">
                <span class="badge"><?= e(translate_category($categoryRaw)) ?></span>
                <span class="event-date"><?= e(format_ru_date((string) ($event['event_date'] ?? ''), true)) ?></span>
            </div>

            <h1 class="t-title-1" style="margin-bottom: var(--space-4);"><?= e((string) ($event['title'] ?? '')) ?></h1>

            <div class="detail-prose">
                <p><?= nl2br(e((string) ($event['description'] ?? ''))) ?></p>
            </div>
        </div>

        <aside class="detail-sidebar" aria-label="<?= e(t('details.sidebar_aria')) ?>">
            <div class="info-list">
                <div class="info-row">
                    <span class="info-row__label"><?= e(t('details.date_time')) ?></span>
                    <span class="info-row__value"><?= e(format_ru_date((string) ($event['event_date'] ?? ''), true)) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-row__label"><?= e(t('details.location')) ?></span>
                    <span class="info-row__value"><?= e((string) ($event['location'] ?? '')) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-row__label"><?= e(t('details.organizer')) ?></span>
                    <span class="info-row__value"><?= e((string) ($event['organizer_name'] ?? '')) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-row__label"><?= e(t('details.participants')) ?></span>
                    <span class="info-row__value">
                        <?= $registered ?> / <?= $capacity ?>
                    </span>
                </div>
            </div>

            <div class="card">
                <?php if ($isPast && $isLoggedIn && $isRegistered): ?>
                    <span class="status-pill status-pill--registered">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                        <?= e(t('details.past_registered_badge')) ?>
                    </span>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);"><?= e(t('details.past_registered_text')) ?></p>
                    <button type="button" class="btn btn--tinted btn--block" disabled><?= e(t('details.past_btn')) ?></button>

                <?php elseif ($isPast): ?>
                    <span class="badge badge--muted" style="margin-bottom: var(--space-3);"><?= e(t('details.past_badge')) ?></span>
                    <h2 class="t-title-3" style="margin-bottom: 6px;"><?= e(t('details.past_title')) ?></h2>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);"><?= e(t('details.past_text')) ?></p>
                    <button type="button" class="btn btn--tinted btn--block" disabled><?= e(t('details.past_btn')) ?></button>

                <?php elseif (!$isLoggedIn): ?>
                    <?php if ($isFull): ?>
                        <span class="status-pill status-pill--full">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M9 9l6 6M15 9l-6 6"/>
                            </svg>
                            <?= e(t('details.closed_badge')) ?>
                        </span>
                        <p class="t-subhead" style="margin-bottom: var(--space-4);"><?= e(t('details.closed_text', ['capacity' => $capacity])) ?></p>
                        <button type="button" class="btn btn--tinted btn--block" disabled><?= e(t('details.closed_btn')) ?></button>
                    <?php else: ?>
                        <h2 class="t-title-3" style="margin-bottom: 6px;"><?= e(t('details.guest_title')) ?></h2>
                        <p class="t-subhead" style="margin-bottom: var(--space-4);">
                            <?= e(t('details.guest_text_limited', ['seats' => format_seats_left($seatsLeft)])) ?>
                        </p>
                        <a href="index.php?page=login" class="btn btn--prominent btn--block"><?= e(t('details.guest_btn')) ?></a>
                    <?php endif; ?>

                <?php elseif ($isRegistered): ?>
                    <span class="status-pill status-pill--registered">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                        <?= e(t('details.registered_badge')) ?>
                    </span>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);"><?= e(t('details.registered_text')) ?></p>
                    <form action="index.php?page=cancel_registration" method="POST">
                        <input type="hidden" name="event_id" value="<?= $eventId ?>">
                        <button type="submit" class="btn btn--destructive-ghost btn--block"><?= e(t('details.cancel_btn')) ?></button>
                    </form>

                <?php elseif ($isFull): ?>
                    <span class="status-pill status-pill--full">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M9 9l6 6M15 9l-6 6"/>
                        </svg>
                        <?= e(t('details.closed_badge')) ?>
                    </span>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);"><?= e(t('details.closed_text', ['capacity' => $capacity])) ?></p>
                    <button type="button" class="btn btn--tinted btn--block" disabled><?= e(t('details.closed_btn')) ?></button>

                <?php else: ?>
                    <h2 class="t-title-3" style="margin-bottom: 6px;"><?= e(t('details.open_title')) ?></h2>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);">
                        <?= e(t('details.open_text_limited', ['seats' => format_seats_left($seatsLeft)])) ?>
                    </p>
                    <form action="index.php?page=register_event" method="POST">
                        <input type="hidden" name="event_id" value="<?= $eventId ?>">
                        <button type="submit" class="btn btn--prominent btn--block"><?= e(t('details.register_btn')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
