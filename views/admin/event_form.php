<?php

declare(strict_types=1);

$isEdit = ($mode ?? 'create') === 'edit';
$event = is_array($event ?? null) ? $event : [];
$errors = is_array($errors ?? null) ? $errors : [];

$eventId = (int) ($event['id'] ?? 0);
$actionUrl = $isEdit
    ? 'index.php?page=admin_event_edit&id=' . $eventId
    : 'index.php?page=admin_event_create';

$rawDate = (string) ($event['event_date'] ?? '');
$formattedDate = '';
if ($rawDate !== '') {
    $timestamp = strtotime($rawDate);
    $formattedDate = $timestamp !== false ? date('Y-m-d\TH:i', $timestamp) : $rawDate;
}

$capacityValue = array_key_exists('capacity', $event)
    ? (string) $event['capacity']
    : ($isEdit ? '' : '50');

$fieldClass = static function (string $base, string $key) use ($errors): string {
    return isset($errors[$key]) ? $base . ' field--invalid' : $base;
};
?>
<section class="page-enter">
    <a href="index.php?page=admin" class="back-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
        <?= e(t('admin_back')) ?>
    </a>

    <div class="form-card">
        <span class="eyebrow"><?= e($isEdit ? t('event_form_edit_eyebrow') : t('event_form_create_eyebrow')) ?></span>
        <h1 class="t-title-1" style="margin-bottom: var(--space-5);">
            <?= e($isEdit ? t('event_form_edit_title') : t('event_form_create_title')) ?>
        </h1>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <div class="form-errors__title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v5M12 16.5h.01"/>
                    </svg>
                    <?= e(t('form_error_title')) ?>
                </div>
                <ul>
                    <?php foreach ($errors as $errorMessage): ?>
                        <li><?= e((string) $errorMessage) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= e($actionUrl) ?>" method="POST" enctype="multipart/form-data" class="form-grid">
            <div class="form-group">
                <label for="ev-title" class="field-label"><?= e(t('event_field_title')) ?></label>
                <input
                    id="ev-title"
                    type="text"
                    name="title"
                    class="<?= $fieldClass('field', 'title') ?>"
                    maxlength="180"
                    placeholder="<?= e(t('event_field_title_placeholder')) ?>"
                    value="<?= e((string) ($event['title'] ?? '')) ?>"
                    <?= isset($errors['title']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <?php if (isset($errors['title'])): ?>
                    <span class="field-error"><?= e((string) $errors['title']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="ev-category" class="field-label"><?= e(t('event_field_category')) ?></label>
                    <input
                        id="ev-category"
                        type="text"
                        name="category"
                        class="<?= $fieldClass('field', 'category') ?>"
                        maxlength="80"
                        list="event-categories"
                        placeholder="<?= e(t('event_field_category_placeholder')) ?>"
                        value="<?= e((string) ($event['category'] ?? '')) ?>"
                        <?= isset($errors['category']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <datalist id="event-categories">
                        <option value="Разработка"></option>
                        <option value="Дизайн"></option>
                        <option value="Хакатон"></option>
                        <option value="Карьера"></option>
                        <option value="Воркшоп"></option>
                        <option value="Митап"></option>
                    </datalist>
                    <?php if (isset($errors['category'])): ?>
                        <span class="field-error"><?= e((string) $errors['category']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="ev-date" class="field-label"><?= e(t('event_field_date')) ?></label>
                    <input
                        id="ev-date"
                        type="datetime-local"
                        name="event_date"
                        class="<?= $fieldClass('field', 'event_date') ?>"
                        value="<?= e($formattedDate) ?>"
                        <?= isset($errors['event_date']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['event_date'])): ?>
                        <span class="field-error"><?= e((string) $errors['event_date']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="ev-location" class="field-label"><?= e(t('event_field_location')) ?></label>
                    <input
                        id="ev-location"
                        type="text"
                        name="location"
                        class="<?= $fieldClass('field', 'location') ?>"
                        maxlength="255"
                        placeholder="<?= e(t('event_field_location_placeholder')) ?>"
                        value="<?= e((string) ($event['location'] ?? '')) ?>"
                        <?= isset($errors['location']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['location'])): ?>
                        <span class="field-error"><?= e((string) $errors['location']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="ev-organizer" class="field-label"><?= e(t('event_field_organizer')) ?></label>
                    <input
                        id="ev-organizer"
                        type="text"
                        name="organizer_name"
                        class="<?= $fieldClass('field', 'organizer_name') ?>"
                        maxlength="150"
                        placeholder="<?= e(t('event_field_organizer_placeholder')) ?>"
                        value="<?= e((string) ($event['organizer_name'] ?? '')) ?>"
                        <?= isset($errors['organizer_name']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['organizer_name'])): ?>
                        <span class="field-error"><?= e((string) $errors['organizer_name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group" style="max-width: 240px;">
                <label for="ev-capacity" class="field-label"><?= e(t('event_field_capacity')) ?></label>
                <input
                    id="ev-capacity"
                    type="number"
                    name="capacity"
                    class="<?= $fieldClass('field', 'capacity') ?>"
                    min="1"
                    max="100000"
                    value="<?= e($capacityValue) ?>"
                    <?= isset($errors['capacity']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <?php if (isset($errors['capacity'])): ?>
                    <span class="field-error"><?= e((string) $errors['capacity']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="ev-description" class="field-label"><?= e(t('event_field_description')) ?></label>
                <textarea
                    id="ev-description"
                    name="description"
                    class="<?= $fieldClass('textarea-field', 'description') ?>"
                    placeholder="<?= e(t('event_field_description_placeholder')) ?>"
                    <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>
                    required
                ><?= e((string) ($event['description'] ?? '')) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <span class="field-error"><?= e((string) $errors['description']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="ev-image" class="field-label"><?= e(t('event_field_image')) ?></label>

                <?php if ($isEdit && !empty($event['image_path'])): ?>
                    <div class="current-poster">
                        <div class="current-poster__thumb">
                            <img
                                src="<?= e((string) $event['image_path']) ?>"
                                alt="<?= e(t('event_current_poster_alt')) ?>"
                                style="width: 100%; height: 100%; object-fit: cover;"
                            >
                        </div>
                        <div>
                            <div class="cell-primary"><?= e(t('event_current_poster_title')) ?></div>
                            <div class="cell-sub"><?= e(t('event_current_poster_hint')) ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="file-upload">
                    <input
                        id="ev-image"
                        type="file"
                        name="image"
                        accept="image/jpeg,image/png,image/webp"
                        <?= isset($errors['image']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="field-hint" style="margin: 6px 0 0;"><?= e(t('event_image_hint')) ?></p>
                </div>
                <?php if (isset($errors['image'])): ?>
                    <span class="field-error"><?= e((string) $errors['image']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--prominent">
                    <?= e($isEdit ? t('event_form_save') : t('event_form_publish')) ?>
                </button>
                <a href="index.php?page=admin" class="btn btn--outline"><?= e(t('event_form_cancel')) ?></a>
            </div>
        </form>
    </div>
</section>
