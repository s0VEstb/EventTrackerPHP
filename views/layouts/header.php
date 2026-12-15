<?php

declare(strict_types=1);

// =========================================================================
// Простые вспомогательные функции для шаблонов (views)
// =========================================================================

if (!function_exists('current_nav_page')) {
    /**
     * Определяет текущую страницу для подсветки активного пункта меню.
     */
    function current_nav_page(): string
    {
        $page = trim((string) ($_GET['page'] ?? 'home'));
        if ($page === '') {
            return 'home';
        }
        // Любые админские маршруты (admin_event_create, admin_registrations и т.д.) подсвечивают пункт "admin".
        if (str_starts_with($page, 'admin')) {
            return 'admin';
        }
        return $page;
    }
}

if (!function_exists('nav_current_attr')) {
    /**
     * Возвращает aria-current="page", если ссылка ведёт на текущую открытую страницу.
     */
    function nav_current_attr(string $targetPage): string
    {
        if (current_nav_page() === $targetPage) {
            return ' aria-current="page"';
        }
        return '';
    }
}

if (!function_exists('format_ru_date')) {
    /**
     * Переводит дату из формата MySQL (Y-m-d H:i:s) в локализованный вид.
     */
    function format_ru_date(?string $rawDate, bool $withYear = false): string
    {
        if ($rawDate === null || trim($rawDate) === '') {
            return '';
        }

        $timestamp = strtotime($rawDate);
        if ($timestamp === false) {
            return $rawDate;
        }

        $day = date('d', $timestamp);
        $monthNum = (int) date('n', $timestamp);
        $month = t('month_' . $monthNum);
        $time = date('H:i', $timestamp);

        if ($withYear) {
            $year = date('Y', $timestamp);
            return $day . ' ' . $month . ' ' . $year . ', ' . $time;
        }

        return $day . ' ' . $month . ', ' . $time;
    }
}

if (!function_exists('format_ru_short_date')) {
    /**
     * Возвращает короткую дату без времени (например, "18 дек") для обложек-заглушек.
     */
    function format_ru_short_date(?string $rawDate): string
    {
        if ($rawDate === null || trim($rawDate) === '') {
            return '';
        }

        $timestamp = strtotime($rawDate);
        if ($timestamp === false) {
            return $rawDate;
        }

        $day = date('d', $timestamp);
        $monthNum = (int) date('n', $timestamp);
        $month = t('month_' . $monthNum);

        return $day . ' ' . $month;
    }
}

if (!function_exists('format_ru_day_month')) {
    /**
     * Возвращает число и месяц заглавными буквами для блока даты в личном кабинете.
     *
     * @return array{day: string, month: string}
     */
    function format_ru_day_month(?string $rawDate): array
    {
        if ($rawDate === null || trim($rawDate) === '') {
            return ['day' => '--', 'month' => '---'];
        }

        $timestamp = strtotime($rawDate);
        if ($timestamp === false) {
            return ['day' => '--', 'month' => '---'];
        }

        $day = date('d', $timestamp);
        $monthNum = (int) date('n', $timestamp);
        $month = t('month_upper_' . $monthNum);

        return ['day' => $day, 'month' => $month];
    }
}

if (!function_exists('format_seats_left')) {
    /**
     * Возвращает локализованную строку оставшихся мест.
     */
    function format_seats_left(int $left): string
    {
        if ($left <= 0) {
            return t('seats_none');
        }

        if (current_lang() === 'ru') {
            $mod10 = $left % 10;
            $mod100 = $left % 100;

            if ($mod10 === 1 && $mod100 !== 11) {
                return t('seats_left_one', ['count' => $left]);
            }
            if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
                return t('seats_left_few', ['count' => $left]);
            }

            return t('seats_left_many', ['count' => $left]);
        }

        if ($left === 1) {
            return t('seats_left_one', ['count' => $left]);
        }

        return t('seats_left_other', ['count' => $left]);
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

// Подготавливаем переменные шапки
$isLoggedIn = is_array($currentUser ?? null);
$isUserAdmin = $isLoggedIn && (($currentUser['role'] ?? '') === 'admin');
$flashData = is_array($flash ?? null) ? $flash : null;
$activeLang = current_lang();
$languages = supported_languages();
?>
<!DOCTYPE html>
<html lang="<?= e($activeLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e((string) ($pageTitle ?? t('site_name'))) ?></title>
    <script>
        (function () {
            var savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'light' || savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', savedTheme);
            } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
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
            <span><?= e(t('site_name')) ?></span>
        </a>

        <nav class="nav-links" aria-label="<?= e(t('nav_aria')) ?>">
            <a href="index.php?page=home" class="nav-link"<?= nav_current_attr('home') ?>><?= e(t('nav_home')) ?></a>
            <a href="index.php?page=events" class="nav-link"<?= nav_current_attr('events') ?>><?= e(t('nav_events')) ?></a>
            <?php if ($isLoggedIn): ?>
                <a href="index.php?page=my_events" class="nav-link"<?= nav_current_attr('my_events') ?>><?= e(t('nav_my_events')) ?></a>
            <?php endif; ?>
            <?php if ($isUserAdmin): ?>
                <a href="index.php?page=admin" class="nav-link"<?= nav_current_attr('admin') ?>><?= e(t('nav_admin')) ?></a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <div class="nav-controls">
                <select id="lang-switcher" class="lang-select" aria-label="<?= e(t('lang_label')) ?>">
                    <?php foreach ($languages as $code => $label): ?>
                        <option value="<?= e($code) ?>"<?= $activeLang === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <button
                    type="button"
                    id="theme-toggle"
                    class="icon-btn"
                    aria-label="<?= e(t('theme_toggle_label')) ?>"
                    title="<?= e(t('theme_toggle_label')) ?>"
                >
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>
            </div>

            <?php if (!$isLoggedIn): ?>
                <a href="index.php?page=login" class="btn btn--plain btn--sm hide-mobile"<?= nav_current_attr('login') ?>><?= e(t('nav_login')) ?></a>
                <a href="index.php?page=register" class="btn btn--prominent btn--sm"<?= nav_current_attr('register') ?>><?= e(t('nav_register')) ?></a>
            <?php else: ?>
                <span class="user-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 20c1.8-4 14.2-4 16 0"/>
                    </svg>
                    <span><?= e((string) ($currentUser['full_name'] ?? '')) ?></span>
                </span>

                <form action="index.php?page=logout" method="POST" class="logout-form">
                    <button type="submit" class="btn btn--outline btn--sm"><?= e(t('nav_logout')) ?></button>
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
