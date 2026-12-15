<?php

declare(strict_types=1);

$events = is_array($events ?? null) ? $events : [];
$categories = is_array($categories ?? null) ? $categories : [];
$filters = is_array($filters ?? null) ? $filters : [];

$currentQuery = (string) ($filters['q'] ?? '');
$currentCategory = (string) ($filters['category'] ?? '');
$currentSort = (string) ($filters['sort'] ?? 'date_asc');
?>
<section class="page-enter">
    <div class="section-header">
        <div>
            <span class="eyebrow"><?= e(t('events.eyebrow')) ?></span>
            <h1 class="t-title-1"><?= e(t('events.title')) ?></h1>
        </div>
        <span class="t-footnote t-num"><?= e(t('events.found', ['count' => count($events)])) ?></span>
    </div>

    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="<?= e(t('events.search_aria')) ?>">
        <input type="hidden" name="page" value="events">
        <div class="filter-grid">
            <div class="form-group">
                <label for="filter-q" class="field-label"><?= e(t('events.search_label')) ?></label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="<?= e(t('events.search_placeholder')) ?>"
                    value="<?= e($currentQuery) ?>"
                >
            </div>

            <div class="form-group">
                <label for="filter-category" class="field-label"><?= e(t('events.category_label')) ?></label>
                <select id="filter-category" name="category" class="select-field">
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
                <label for="filter-sort" class="field-label"><?= e(t('events.sort_label')) ?></label>
                <select id="filter-sort" name="sort" class="select-field">
                    <option value="date_asc"<?= $currentSort === 'date_asc' ? ' selected' : '' ?>><?= e(t('events.sort_date_asc')) ?></option>
                    <option value="date_desc"<?= $currentSort === 'date_desc' ? ' selected' : '' ?>><?= e(t('events.sort_date_desc')) ?></option>
                    <option value="title_asc"<?= $currentSort === 'title_asc' ? ' selected' : '' ?>><?= e(t('events.sort_title_asc')) ?></option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent"><?= e(t('events.apply')) ?></button>
                <a href="index.php?page=events" class="btn btn--outline"><?= e(t('events.reset')) ?></a>
            </div>
        </div>
    </form>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="M21 21l-4.35-4.35"/>
                </svg>
            </div>
            <h2 class="t-title-3"><?= e(t('events.empty_title')) ?></h2>
            <?php if (trim($currentQuery) !== ''): ?>
                <p><?= e(t('events.empty_query', ['q' => $currentQuery])) ?></p>
            <?php else: ?>
                <p><?= e(t('events.empty_default')) ?></p>
            <?php endif; ?>
            <a href="index.php?page=events" class="btn btn--prominent"><?= e(t('events.reset_filters')) ?></a>
        </div>
    <?php else: ?>
        <div class="event-grid">
            <?php foreach ($events as $event): ?>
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

                        <h2 class="event-title">
                            <a href="<?= e($detailsUrl) ?>"><?= e((string) ($event['title'] ?? '')) ?></a>
                        </h2>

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
