<?php

declare(strict_types=1);

$upcomingEvents = is_array($upcomingEvents ?? null) ? $upcomingEvents : [];
$isLoggedIn = is_array($currentUser ?? null);
?>
<div class="page-enter">
    <section class="hero">
        <div class="hero-inner">
            <span class="eyebrow"><?= e(t('home.eyebrow')) ?></span>
            <h1 class="t-large-title"><?= e(t('home.hero_title')) ?></h1>
            <p class="hero-subtitle"><?= e(t('home.hero_subtitle')) ?></p>
            <div class="hero-actions">
                <a href="index.php?page=events" class="btn btn--prominent"><?= e(t('home.cta_catalog')) ?></a>
                <?php if (!$isLoggedIn): ?>
                    <a href="index.php?page=register" class="btn btn--outline"><?= e(t('home.cta_register')) ?></a>
                <?php else: ?>
                    <a href="index.php?page=my_events" class="btn btn--outline"><?= e(t('nav.my_events')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section aria-labelledby="upcoming-heading">
        <div class="section-header">
            <div>
                <span class="eyebrow"><?= e(t('home.upcoming_eyebrow')) ?></span>
                <h2 id="upcoming-heading" class="t-title-2"><?= e(t('home.upcoming_title')) ?></h2>
            </div>
            <a href="index.php?page=events" class="btn btn--plain"><?= e(t('home.all_events')) ?></a>
        </div>

        <?php if (empty($upcomingEvents)): ?>
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="4"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                </div>
                <h3 class="t-title-3"><?= e(t('home.empty_title')) ?></h3>
                <p><?= e(t('home.empty_text')) ?></p>
                <a href="index.php?page=events" class="btn btn--prominent"><?= e(t('home.empty_cta')) ?></a>
            </div>
        <?php else: ?>
            <div class="event-grid">
                <?php foreach ($upcomingEvents as $event): ?>
                    <?php
                    $event = localize_event($event);
                    $eventId = (int) ($event['id'] ?? 0);
                    $registered = (int) ($event['registered_count'] ?? 0);
                    $capacity = (int) ($event['capacity'] ?? 0);
                    $isUnlimited = $capacity === 0;
                    $seatsLeft = $isUnlimited ? 1 : max(0, $capacity - $registered);
                    $fillPercent = (!$isUnlimited && $capacity > 0)
                        ? min(100, (int) round(($registered / $capacity) * 100))
                        : 0;
                    $imagePath = trim((string) ($event['image_path'] ?? ''));
                    $detailsUrl = 'index.php?page=event_details&id=' . $eventId;
                    $categoryRaw = (string) ($event['category'] ?? '');
                    ?>
                    <article class="event-card">
                        <?php if ($imagePath !== ''): ?>
                            <a href="<?= e($detailsUrl) ?>" class="event-cover" aria-label="<?= e((string) ($event['title'] ?? '')) ?>">
                                <img src="<?= e($imagePath) ?>" alt="<?= e((string) ($event['title'] ?? '')) ?>" loading="lazy">
                            </a>
                        <?php else: ?>
                            <a href="<?= e($detailsUrl) ?>" class="event-cover event-cover--placeholder" aria-label="<?= e((string) ($event['title'] ?? '')) ?>">
                                <span class="placeholder-tag"><?= e(translate_category($categoryRaw)) ?></span>
                                <span class="placeholder-date t-num"><?= e(format_ru_short_date((string) ($event['event_date'] ?? ''))) ?></span>
                            </a>
                        <?php endif; ?>

                        <div class="event-body">
                            <div class="event-meta">
                                <span class="badge"><?= e(translate_category($categoryRaw)) ?></span>
                                <span class="event-date"><?= e(format_ru_date((string) ($event['event_date'] ?? ''))) ?></span>
                            </div>

                            <h3 class="event-title">
                                <a href="<?= e($detailsUrl) ?>"><?= e((string) ($event['title'] ?? '')) ?></a>
                            </h3>

                            <p class="event-desc"><?= e((string) ($event['description'] ?? '')) ?></p>

                            <div class="event-details-mini">
                                <span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/>
                                        <circle cx="12" cy="10" r="2.5"/>
                                    </svg>
                                    <?= e((string) ($event['location'] ?? '')) ?>
                                </span>
                                <span class="t-num">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                    <?php if ($isUnlimited): ?>
                                        <?= e(t('event.participants_unlimited', ['registered' => $registered])) ?>
                                    <?php else: ?>
                                        <?= e(t('event.participants_count', ['registered' => $registered, 'capacity' => $capacity])) ?>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <?php if (!$isUnlimited): ?>
                                <div class="capacity-bar" aria-hidden="true">
                                    <div class="capacity-bar__fill" style="width: <?= $fillPercent ?>%;"></div>
                                </div>
                            <?php endif; ?>

                            <div class="event-footer">
                                <?php if ($isUnlimited): ?>
                                    <span class="badge badge--success"><?= e(t('event.unlimited_open')) ?></span>
                                <?php elseif ($seatsLeft <= 0): ?>
                                    <span class="badge badge--danger"><?= e(t('event.seats_none')) ?></span>
                                <?php else: ?>
                                    <span class="t-footnote"><?= e(format_seats_left($seatsLeft)) ?></span>
                                <?php endif; ?>
                                <a href="<?= e($detailsUrl) ?>" class="btn btn--tinted btn--sm"><?= e(t('event.details_btn')) ?></a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
