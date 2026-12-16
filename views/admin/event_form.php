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

$minDateAttr = date('Y-m-d\TH:i', ((int) ceil(time() / 60) * 60) + 3600);
$enforceFutureMin = !$isEdit || !function_exists('is_event_past') || !is_event_past($rawDate);

$kyFields = ['title_ky', 'location_ky', 'organizer_name_ky', 'description_ky'];
$trFields = ['title_tr', 'location_tr', 'organizer_name_tr', 'description_tr'];
$hasKy = false;
$hasTr = false;
$hasKyErrors = false;
$hasTrErrors = false;
foreach ($kyFields as $f) {
    if (trim((string) ($event[$f] ?? '')) !== '') {
        $hasKy = true;
    }
    if (isset($errors[$f])) {
        $hasKyErrors = true;
    }
}
foreach ($trFields as $f) {
    if (trim((string) ($event[$f] ?? '')) !== '') {
        $hasTr = true;
    }
    if (isset($errors[$f])) {
        $hasTrErrors = true;
    }
}
$hasTranslationErrors = $hasKyErrors || $hasTrErrors;
$activeTransLang = ($hasTrErrors && !$hasKyErrors) ? 'tr' : 'ky';
$filledLangs = array_values(array_filter([$hasKy ? 'KY' : '', $hasTr ? 'TR' : '']));
$summaryStatus = $filledLangs !== [] ? implode(' · ', $filledLangs) . ' ✓' : t('form.translations_badge');

$translationConfigs = [
    'ky' => [
        'heading' => 'form.translations_ky_heading',
        'hasData' => $hasKy,
        'titlePh' => 'Мисалы: PHP 8 жана PDO боюнча воркшоп',
        'locPh' => '304-аудитория, Башкы корпус',
        'orgPh' => 'Кафедра / Студклуб',
        'descPh' => 'Программа, спикерлер жана кошумча маалымат...',
    ],
    'tr' => [
        'heading' => 'form.translations_tr_heading',
        'hasData' => $hasTr,
        'titlePh' => 'Örn: PHP 8 ve PDO Atölyesi',
        'locPh' => 'Derslik 304, Ana Bina',
        'orgPh' => 'Bölüm / Öğrenci Kulübü',
        'descPh' => 'Program, konuşmacılar ve katılım detayları...',
    ],
];
?>
<section class="page-enter">
    <a href="index.php?page=admin" class="back-link">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 18l-6-6 6-6"/>
        </svg>
        <?= e(t('form.back')) ?>
    </a>

    <div class="form-card">
        <span class="eyebrow"><?= e(t($isEdit ? 'form.eyebrow_edit' : 'form.eyebrow_create')) ?></span>
        <h1 class="t-title-1" style="margin-bottom: var(--space-5);">
            <?= e(t($isEdit ? 'form.title_edit' : 'form.title_create')) ?>
        </h1>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <div class="form-errors__title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v5M12 16.5h.01"/>
                    </svg>
                    <?= e(t('form.err_title')) ?>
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
                <label for="ev-title" class="field-label"><?= e(t('form.name')) ?></label>
                <input
                    id="ev-title"
                    type="text"
                    name="title"
                    class="<?= $fieldClass('field', 'title') ?>"
                    maxlength="180"
                    placeholder="<?= e(t('form.name_ph')) ?>"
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
                    <label for="ev-category" class="field-label"><?= e(t('form.category')) ?></label>
                    <input
                        id="ev-category"
                        type="text"
                        name="category"
                        class="<?= $fieldClass('field', 'category') ?>"
                        maxlength="80"
                        list="event-categories"
                        placeholder="<?= e(t('form.category_ph')) ?>"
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
                    <label for="ev-date" class="field-label"><?= e(t('form.date')) ?></label>
                    <input
                        id="ev-date"
                        type="datetime-local"
                        name="event_date"
                        class="<?= $fieldClass('field', 'event_date') ?>"
                        <?= $enforceFutureMin ? 'min="' . e($minDateAttr) . '"' : '' ?>
                        value="<?= e($formattedDate) ?>"
                        <?= isset($errors['event_date']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <p class="field-hint" style="margin: 4px 0 0;"><?= e(t('form.date_hint')) ?></p>
                    <?php if (isset($errors['event_date'])): ?>
                        <span class="field-error"><?= e((string) $errors['event_date']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="ev-location" class="field-label"><?= e(t('form.location')) ?></label>
                    <input
                        id="ev-location"
                        type="text"
                        name="location"
                        class="<?= $fieldClass('field', 'location') ?>"
                        maxlength="255"
                        placeholder="<?= e(t('form.location_ph')) ?>"
                        value="<?= e((string) ($event['location'] ?? '')) ?>"
                        <?= isset($errors['location']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['location'])): ?>
                        <span class="field-error"><?= e((string) $errors['location']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="ev-organizer" class="field-label"><?= e(t('form.organizer')) ?></label>
                    <input
                        id="ev-organizer"
                        type="text"
                        name="organizer_name"
                        class="<?= $fieldClass('field', 'organizer_name') ?>"
                        maxlength="150"
                        placeholder="<?= e(t('form.organizer_ph')) ?>"
                        value="<?= e((string) ($event['organizer_name'] ?? '')) ?>"
                        <?= isset($errors['organizer_name']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['organizer_name'])): ?>
                        <span class="field-error"><?= e((string) $errors['organizer_name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group" style="max-width: 320px;">
                <label for="ev-capacity" class="field-label"><?= e(t('form.capacity')) ?></label>
                <input
                    id="ev-capacity"
                    type="number"
                    name="capacity"
                    class="<?= $fieldClass('field', 'capacity') ?>"
                    min="20"
                    max="100000"
                    value="<?= e($capacityValue) ?>"
                    <?= isset($errors['capacity']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-hint" style="margin: 4px 0 0;"><?= e(t('form.capacity_hint')) ?></p>
                <?php if (isset($errors['capacity'])): ?>
                    <span class="field-error"><?= e((string) $errors['capacity']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="ev-description" class="field-label"><?= e(t('form.description')) ?></label>
                <textarea
                    id="ev-description"
                    name="description"
                    class="<?= $fieldClass('textarea-field', 'description') ?>"
                    placeholder="<?= e(t('form.description_ph')) ?>"
                    <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>
                    required
                ><?= e((string) ($event['description'] ?? '')) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <span class="field-error"><?= e((string) $errors['description']) ?></span>
                <?php endif; ?>
            </div>

            <details class="translations-bar"<?= $hasTranslationErrors ? ' open' : '' ?>>
                <summary class="translations-bar__summary">
                    <span class="translations-bar__label"><?= e(t('form.translations_toggle')) ?></span>
                    <span class="translations-bar__meta">
                        <span
                            class="translations-bar__status<?= $filledLangs !== [] ? ' is-filled' : '' ?>"
                            data-trans-summary
                            data-empty-label="<?= e(t('form.translations_badge')) ?>"
                        ><?= e($summaryStatus) ?></span>
                        <svg class="translations-bar__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </span>
                </summary>

                <div class="translations-bar__content">
                    <div class="translations-bar__head">
                        <div class="lang-tabs" role="tablist" aria-label="<?= e(t('form.translations_tabs_aria')) ?>">
                            <?php foreach ($translationConfigs as $tLang => $cfg): ?>
                                <button
                                    type="button"
                                    class="lang-tab"
                                    role="tab"
                                    id="trans-tab-<?= e($tLang) ?>"
                                    data-trans-tab="<?= e($tLang) ?>"
                                    aria-selected="<?= $tLang === $activeTransLang ? 'true' : 'false' ?>"
                                    aria-controls="trans-pane-<?= e($tLang) ?>"
                                >
                                    <span><?= e(t($cfg['heading'])) ?></span>
                                    <span class="lang-tab__dot"<?= $cfg['hasData'] ? '' : ' hidden' ?>></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <p class="translations-bar__hint"><?= e(t('form.translations_hint')) ?></p>
                    </div>

                    <?php foreach ($translationConfigs as $tLang => $cfg): ?>
                        <?php
                        $tTitleKey = 'title_' . $tLang;
                        $tLocKey = 'location_' . $tLang;
                        $tOrgKey = 'organizer_name_' . $tLang;
                        $tDescKey = 'description_' . $tLang;
                        ?>
                        <div
                            id="trans-pane-<?= e($tLang) ?>"
                            class="translation-pane"
                            role="tabpanel"
                            aria-labelledby="trans-tab-<?= e($tLang) ?>"
                            data-trans-pane="<?= e($tLang) ?>"
                            <?= $tLang !== $activeTransLang ? 'hidden' : '' ?>
                        >
                            <div class="form-group">
                                <label for="ev-<?= e($tTitleKey) ?>" class="field-label"><?= e(t('form.name')) ?></label>
                                <input
                                    id="ev-<?= e($tTitleKey) ?>"
                                    type="text"
                                    name="<?= e($tTitleKey) ?>"
                                    class="<?= $fieldClass('field', $tTitleKey) ?>"
                                    maxlength="180"
                                    placeholder="<?= e($cfg['titlePh']) ?>"
                                    value="<?= e((string) ($event[$tTitleKey] ?? '')) ?>"
                                >
                                <?php if (isset($errors[$tTitleKey])): ?>
                                    <span class="field-error"><?= e((string) $errors[$tTitleKey]) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label for="ev-<?= e($tLocKey) ?>" class="field-label"><?= e(t('form.location')) ?></label>
                                    <input
                                        id="ev-<?= e($tLocKey) ?>"
                                        type="text"
                                        name="<?= e($tLocKey) ?>"
                                        class="<?= $fieldClass('field', $tLocKey) ?>"
                                        maxlength="255"
                                        placeholder="<?= e($cfg['locPh']) ?>"
                                        value="<?= e((string) ($event[$tLocKey] ?? '')) ?>"
                                    >
                                    <?php if (isset($errors[$tLocKey])): ?>
                                        <span class="field-error"><?= e((string) $errors[$tLocKey]) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group">
                                    <label for="ev-<?= e($tOrgKey) ?>" class="field-label"><?= e(t('form.organizer')) ?></label>
                                    <input
                                        id="ev-<?= e($tOrgKey) ?>"
                                        type="text"
                                        name="<?= e($tOrgKey) ?>"
                                        class="<?= $fieldClass('field', $tOrgKey) ?>"
                                        maxlength="150"
                                        placeholder="<?= e($cfg['orgPh']) ?>"
                                        value="<?= e((string) ($event[$tOrgKey] ?? '')) ?>"
                                    >
                                    <?php if (isset($errors[$tOrgKey])): ?>
                                        <span class="field-error"><?= e((string) $errors[$tOrgKey]) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="ev-<?= e($tDescKey) ?>" class="field-label"><?= e(t('form.description')) ?></label>
                                <textarea
                                    id="ev-<?= e($tDescKey) ?>"
                                    name="<?= e($tDescKey) ?>"
                                    class="<?= $fieldClass('textarea-field textarea-field--compact', $tDescKey) ?>"
                                    placeholder="<?= e($cfg['descPh']) ?>"
                                ><?= e((string) ($event[$tDescKey] ?? '')) ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>

            <div class="form-group">
                <label for="ev-image" class="field-label"><?= e(t('form.poster')) ?></label>

                <?php if ($isEdit && !empty($event['image_path'])): ?>
                    <div class="current-poster">
                        <div class="current-poster__thumb">
                            <img
                                src="<?= e((string) $event['image_path']) ?>"
                                alt="<?= e(t('form.poster_alt')) ?>"
                                style="width: 100%; height: 100%; object-fit: cover;"
                            >
                        </div>
                        <div>
                            <div class="cell-primary"><?= e(t('form.poster_loaded')) ?></div>
                            <div class="cell-sub"><?= e(t('form.poster_keep')) ?></div>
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
                    <p class="field-hint" style="margin: 6px 0 0;"><?= e(t('form.poster_hint')) ?></p>
                </div>
                <?php if (isset($errors['image'])): ?>
                    <span class="field-error"><?= e((string) $errors['image']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--prominent">
                    <?= e(t($isEdit ? 'form.submit_edit' : 'form.submit_create')) ?>
                </button>
                <a href="index.php?page=admin" class="btn btn--outline"><?= e(t('form.cancel')) ?></a>
            </div>
        </form>
    </div>
</section>
<script>
(() => {
    const bar = document.querySelector('.translations-bar');
    if (!bar) return;
    const tabs = bar.querySelectorAll('[data-trans-tab]');
    const panes = bar.querySelectorAll('[data-trans-pane]');
    const summaryEl = bar.querySelector('[data-trans-summary]');
    const emptyLabel = summaryEl ? summaryEl.getAttribute('data-empty-label') || '' : '';

    const updateStatus = () => {
        const filled = [];
        panes.forEach((pane) => {
            const lang = pane.getAttribute('data-trans-pane');
            const hasVal = Array.from(pane.querySelectorAll('input, textarea')).some((el) => el.value.trim() !== '');
            const tab = bar.querySelector(`[data-trans-tab="${lang}"] .lang-tab__dot`);
            if (tab) tab.hidden = !hasVal;
            if (hasVal && lang) filled.push(lang.toUpperCase());
        });
        if (summaryEl) {
            summaryEl.textContent = filled.length ? `${filled.join(' · ')} ✓` : emptyLabel;
            summaryEl.classList.toggle('is-filled', filled.length > 0);
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.getAttribute('data-trans-tab');
            tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
            panes.forEach((p) => { p.hidden = p.getAttribute('data-trans-pane') !== target; });
        });
    });

    bar.addEventListener('input', updateStatus);
})();
</script>
