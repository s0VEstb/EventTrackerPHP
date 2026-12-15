<?php

declare(strict_types=1);

$event = is_array($event ?? null) ? $event : [];
$isRegistered = (bool) ($isRegistered ?? false);
$isLoggedIn = is_array($currentUser ?? null);

$eventId = (int) ($event['id'] ?? 0);
$registered = (int) ($event['registered_count'] ?? 0);
$capacity = (int) ($event['capacity'] ?? 0);
$seatsLeft = max(0, $capacity - $registered);
$isFull = $seatsLeft <= 0;
$isPast = is_event_past((string) ($event['event_date'] ?? ''));
$imagePath = trim((string) ($event['image_path'] ?? ''));
?>
<section class="page-enter">
    <a href="index.php?page=events" class="back-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
        Назад к каталогу
    </a>

    <div class="detail-layout">
        <div>
            <?php if ($imagePath !== ''): ?>
                <div class="detail-cover">
                    <img src="<?= e($imagePath) ?>" alt="<?= e((string) ($event['title'] ?? 'Постер мероприятия')) ?>">
                </div>
            <?php else: ?>
                <div class="detail-cover event-cover--placeholder">
                    <span class="placeholder-tag"><?= e((string) ($event['category'] ?? '')) ?></span>
                    <span class="placeholder-date t-num"><?= e(format_ru_short_date((string) ($event['event_date'] ?? ''))) ?></span>
                </div>
            <?php endif; ?>

            <div class="event-meta" style="margin-bottom: var(--space-3);">
                <span class="badge"><?= e((string) ($event['category'] ?? '')) ?></span>
                <span class="event-date"><?= e(format_ru_date((string) ($event['event_date'] ?? ''), true)) ?></span>
            </div>

            <h1 class="t-title-1" style="margin-bottom: var(--space-4);"><?= e((string) ($event['title'] ?? '')) ?></h1>

            <div class="detail-prose">
                <p><?= nl2br(e((string) ($event['description'] ?? ''))) ?></p>
            </div>
        </div>

        <aside class="detail-sidebar" aria-label="Детали и запись">
            <div class="info-list">
                <div class="info-row">
                    <span class="info-row__label">Дата и время</span>
                    <span class="info-row__value"><?= e(format_ru_date((string) ($event['event_date'] ?? ''), true)) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-row__label">Место</span>
                    <span class="info-row__value"><?= e((string) ($event['location'] ?? '')) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-row__label">Организатор</span>
                    <span class="info-row__value"><?= e((string) ($event['organizer_name'] ?? '')) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-row__label">Участники</span>
                    <span class="info-row__value"><?= $registered ?> / <?= $capacity ?></span>
                </div>
            </div>

            <div class="card">
                <?php if ($isPast && $isLoggedIn && $isRegistered): ?>
                    <span class="status-pill status-pill--registered">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                        Вы участвовали в этом событии
                    </span>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);">Мероприятие уже прошло, изменение записи недоступно.</p>
                    <button type="button" class="btn btn--tinted btn--block" disabled>Мероприятие завершено</button>

                <?php elseif ($isPast): ?>
                    <span class="badge badge--muted" style="margin-bottom: var(--space-3);">Мероприятие завершено</span>
                    <h2 class="t-title-3" style="margin-bottom: 6px;">Регистрация закрыта</h2>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);">Это событие уже прошло, запись на него недоступна.</p>
                    <button type="button" class="btn btn--tinted btn--block" disabled>Мероприятие завершено</button>

                <?php elseif (!$isLoggedIn): ?>
                    <?php if ($isFull): ?>
                        <span class="status-pill status-pill--full">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M9 9l6 6M15 9l-6 6"/>
                            </svg>
                            Свободных мест нет
                        </span>
                        <p class="t-subhead" style="margin-bottom: var(--space-4);">Достигнут лимит в <?= $capacity ?> участников.</p>
                        <button type="button" class="btn btn--tinted btn--block" disabled>Запись закрыта</button>
                    <?php else: ?>
                        <h2 class="t-title-3" style="margin-bottom: 6px;">Запись на событие</h2>
                        <p class="t-subhead" style="margin-bottom: var(--space-4);">
                            Войдите в аккаунт, чтобы забронировать место. <?= e(format_seats_left($seatsLeft)) ?>.
                        </p>
                        <a href="index.php?page=login" class="btn btn--prominent btn--block">Войти для записи</a>
                    <?php endif; ?>

                <?php elseif ($isRegistered): ?>
                    <span class="status-pill status-pill--registered">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                        Вы записаны на это событие
                    </span>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);">Событие добавлено в ваш личный кабинет «Мои записи».</p>
                    <form action="index.php?page=cancel_registration" method="POST">
                        <input type="hidden" name="event_id" value="<?= $eventId ?>">
                        <button type="submit" class="btn btn--destructive-ghost btn--block">Отменить запись</button>
                    </form>

                <?php elseif ($isFull): ?>
                    <span class="status-pill status-pill--full">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M9 9l6 6M15 9l-6 6"/>
                        </svg>
                        Свободных мест нет
                    </span>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);">Достигнут лимит в <?= $capacity ?> участников.</p>
                    <button type="button" class="btn btn--tinted btn--block" disabled>Запись закрыта</button>

                <?php else: ?>
                    <h2 class="t-title-3" style="margin-bottom: 6px;">Участие открыто</h2>
                    <p class="t-subhead" style="margin-bottom: var(--space-4);">
                        <?= e(format_seats_left($seatsLeft)) ?>. Место закрепляется за вашим профилем мгновенно.
                    </p>
                    <form action="index.php?page=register_event" method="POST">
                        <input type="hidden" name="event_id" value="<?= $eventId ?>">
                        <button type="submit" class="btn btn--prominent btn--block">Записаться на событие</button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
