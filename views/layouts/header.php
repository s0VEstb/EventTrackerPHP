<?php

declare(strict_types=1);

// =========================================================================
// Простые вспомогательные функции для шаблонов (views)
// =========================================================================

if (!function_exists('current_nav_page')) {
    function current_nav_page(): string
    {
        $page = trim((string) ($_GET['page'] ?? 'home'));
        if ($page === '') {
            return 'home';
        }
        if (str_starts_with($page, 'admin')) {
            return 'admin';
        }
        return $page;
    }
}

if (!function_exists('nav_current_attr')) {
    function nav_current_attr(string $targetPage): string
    {
        if (current_nav_page() === $targetPage) {
            return ' aria-current="page"';
        }
        return '';
    }
}

if (!function_exists('format_ru_date')) {
    function format_ru_date(?string $rawDate, bool $withYear = false): string
    {
        return format_event_date($rawDate, $withYear);
    }
}

if (!function_exists('format_ru_short_date')) {
    function format_ru_short_date(?string $rawDate): string
    {
        return format_event_short_date($rawDate);
    }
}

if (!function_exists('format_ru_day_month')) {
    /**
     * @return array{day: string, month: string}
     */
    function format_ru_day_month(?string $rawDate): array
    {
        return format_event_day_month($rawDate);
    }
}

if (!function_exists('format_seats_left')) {
    function format_seats_left(int $left): string
    {
        return format_seats_left_i18n($left);
    }
}

if (!function_exists('is_event_past')) {
    /**
     * Проверяет, прошла ли уже дата проведения мероприятия.
     */
    function is_event_past(?string $rawDate): bool
    {
        if ($rawDate === null || trim($rawDate) === '') {
            return false;
        }
        $timestamp = strtotime($rawDate);
        return $timestamp !== false && $timestamp < time();
    }
}

$isLoggedIn = is_array($currentUser ?? null);
$isUserAdmin = $isLoggedIn && (($currentUser['role'] ?? '') === 'admin');
$flashData = is_array($flash ?? null) ? $flash : null;
$activeLang = current_lang();
?>
<!DOCTYPE html>
<html lang="<?= e($activeLang) ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e((string) ($pageTitle ?? 'EventTracker')) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-header glass">
    <div class="container header-inner">
        <a href="index.php?page=home" class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="4"/>
                    <path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
            </span>
            <span>EventTracker</span>
        </a>

        <nav class="nav-links" aria-label="<?= e(t('nav.aria_main')) ?>">
            <a href="index.php?page=home" class="nav-link"<?= nav_current_attr('home') ?>><?= e(t('nav.home')) ?></a>
            <a href="index.php?page=events" class="nav-link"<?= nav_current_attr('events') ?>><?= e(t('nav.events')) ?></a>
            <?php if ($isLoggedIn): ?>
                <a href="index.php?page=my_events" class="nav-link"<?= nav_current_attr('my_events') ?>><?= e(t('nav.my_events')) ?></a>
            <?php endif; ?>
            <?php if ($isUserAdmin): ?>
                <a href="index.php?page=admin" class="nav-link"<?= nav_current_attr('admin') ?>><?= e(t('nav.admin')) ?></a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <div class="lang-switch" role="group" aria-label="<?= e(t('nav.lang_label')) ?>">
                <?php foreach (SUPPORTED_LANGS as $langCode): ?>
                    <a
                        href="<?= e(lang_url($langCode)) ?>"
                        class="lang-link"
                        <?= $activeLang === $langCode ? 'aria-current="true"' : '' ?>
                    ><?= e(strtoupper($langCode)) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if (!$isLoggedIn): ?>
                <a href="index.php?page=login" class="btn btn--plain btn--sm hide-mobile"<?= nav_current_attr('login') ?>><?= e(t('nav.login')) ?></a>
                <a href="index.php?page=register" class="btn btn--prominent btn--sm"<?= nav_current_attr('register') ?>><?= e(t('nav.register')) ?></a>
            <?php else: ?>
                <span class="user-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 20c1.8-4 14.2-4 16 0"/>
                    </svg>
                    <span><?= e((string) ($currentUser['full_name'] ?? '')) ?></span>
                </span>

                <form action="index.php?page=logout" method="POST" class="logout-form">
                    <button type="submit" class="btn btn--outline btn--sm"><?= e(t('nav.logout')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="site-main">
    <div class="container">
        <?php if ($flashData !== null && !empty($flashData['message'])): ?>
            <?php if (($flashData['type'] ?? '') === 'success'): ?>
                <div class="flash flash--success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M8.5 12.5l2.5 2.5 4.5-5"/>
                    </svg>
                    <span><?= e((string) $flashData['message']) ?></span>
                </div>
            <?php else: ?>
                <div class="flash flash--error" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v5M12 16.5h.01"/>
                    </svg>
                    <span><?= e((string) $flashData['message']) ?></span>
                </div>
            <?php endif; ?>
        <?php endif; ?>
