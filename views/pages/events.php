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
            <span class="eyebrow">Афиша</span>
            <h1 class="t-title-1">Каталог мероприятий</h1>
        </div>
        <span class="t-footnote t-num">Найдено: <?= count($events) ?></span>
    </div>

    <!-- Форма поиска и фильтрации отправляется через GET, чтобы параметры сохранялись в URL -->
    <form action="index.php" method="GET" class="filter-bar" role="search" aria-label="Поиск и фильтрация мероприятий">
        <input type="hidden" name="page" value="events">
        <div class="filter-grid">
            <div class="form-group">
                <label for="filter-q" class="field-label">Поиск</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    class="field"
                    placeholder="Название, описание или место..."
                    value="<?= e($currentQuery) ?>"
                >
            </div>

            <div class="form-group">
                <label for="filter-category" class="field-label">Категория</label>
                <select id="filter-category" name="category" class="select-field">
                    <option value="">Все категории</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catStr = (string) $cat; ?>
                        <option value="<?= e($catStr) ?>"<?= $currentCategory === $catStr ? ' selected' : '' ?>>
                            <?= e($catStr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="filter-sort" class="field-label">Сортировка</label>
                <select id="filter-sort" name="sort" class="select-field">
                    <option value="date_asc"<?= $currentSort === 'date_asc' ? ' selected' : '' ?>>Сначала ближайшие</option>
                    <option value="date_desc"<?= $currentSort === 'date_desc' ? ' selected' : '' ?>>Сначала поздние</option>
                    <option value="title_asc"<?= $currentSort === 'title_asc' ? ' selected' : '' ?>>По названию (А–Я)</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn--prominent">Применить</button>
                <a href="index.php?page=events" class="btn btn--outline">Сбросить</a>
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
            <h2 class="t-title-3">Мероприятия не найдены</h2>
            <?php if (trim($currentQuery) !== ''): ?>
                <p>По вашему запросу «<?= e($currentQuery) ?>» ничего не нашлось. Попробуйте изменить фильтры или сбросить поиск.</p>
            <?php else: ?>
                <p>По выбранным параметрам событий нет. Попробуйте изменить фильтры или сбросить поиск.</p>
            <?php endif; ?>
            <a href="index.php?page=events" class="btn btn--prominent">Сбросить фильтры</a>
        </div>
    <?php else: ?>
        <div class="event-grid">
            <?php foreach ($events as $event): ?>
                <?php
                $eventId = (int) ($event['id'] ?? 0);
                $registered = (int) ($event['registered_count'] ?? 0);
                $capacity = (int) ($event['capacity'] ?? 0);
                $seatsLeft = max(0, $capacity - $registered);
                $fillPercent = 0;
                if ($capacity > 0) {
                    $fillPercent = min(100, (int) round(($registered / $capacity) * 100));
                }
                $imagePath = trim((string) ($event['image_path'] ?? ''));
                $detailsUrl = 'index.php?page=event_details&id=' . $eventId;
                $isPast = is_event_past((string) ($event['event_date'] ?? ''));
                ?>
                <article class="event-card">
                    <?php if ($imagePath !== ''): ?>
                        <a href="<?= e($detailsUrl) ?>" class="event-cover" aria-label="<?= e((string) ($event['title'] ?? '')) ?>">
                            <img src="<?= e($imagePath) ?>" alt="<?= e((string) ($event['title'] ?? '')) ?>" loading="lazy">
                        </a>
                    <?php else: ?>
                        <a href="<?= e($detailsUrl) ?>" class="event-cover event-cover--placeholder" aria-label="<?= e((string) ($event['title'] ?? '')) ?>">
                            <span class="placeholder-tag"><?= e((string) ($event['category'] ?? '')) ?></span>
                            <span class="placeholder-date t-num"><?= e(format_ru_short_date((string) ($event['event_date'] ?? ''))) ?></span>
                        </a>
                    <?php endif; ?>

                    <div class="event-body">
                        <div class="event-meta">
                            <span class="badge"><?= e((string) ($event['category'] ?? '')) ?></span>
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
                                <?= $registered ?> / <?= $capacity ?> участников
                            </span>
                        </div>

                        <div class="capacity-bar" aria-hidden="true">
                            <div class="capacity-bar__fill" style="width: <?= $fillPercent ?>%;"></div>
                        </div>

                        <div class="event-footer">
                            <?php if ($isPast): ?>
                                <span class="badge badge--muted">Завершено</span>
                            <?php elseif ($seatsLeft <= 0): ?>
                                <span class="badge badge--danger">Мест нет</span>
                            <?php else: ?>
                                <span class="t-footnote"><?= e(format_seats_left($seatsLeft)) ?></span>
                            <?php endif; ?>
                            <a href="<?= e($detailsUrl) ?>" class="btn btn--tinted btn--sm">Подробнее</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
