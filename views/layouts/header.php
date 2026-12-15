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
     * Переводит дату из формата MySQL (Y-m-d H:i:s) в читаемый вид: "18 дек, 18:30" или "18 дек 2026, 18:30".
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

        $months = [
            1 => 'янв',
            2 => 'фев',
            3 => 'мар',
            4 => 'апр',
            5 => 'май',
            6 => 'июн',
            7 => 'июл',
            8 => 'авг',
            9 => 'сен',
            10 => 'окт',
            11 => 'ноя',
            12 => 'дек',
        ];

        $day = date('d', $timestamp);
        $monthNum = (int) date('n', $timestamp);
        $month = $months[$monthNum] ?? date('m', $timestamp);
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

        $months = [
            1 => 'янв',
            2 => 'фев',
            3 => 'мар',
            4 => 'апр',
            5 => 'май',
            6 => 'июн',
            7 => 'июл',
            8 => 'авг',
            9 => 'сен',
            10 => 'окт',
            11 => 'ноя',
            12 => 'дек',
        ];

        $day = date('d', $timestamp);
        $monthNum = (int) date('n', $timestamp);
        $month = $months[$monthNum] ?? date('m', $timestamp);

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

        $monthsUpper = [
            1 => 'ЯНВ',
            2 => 'ФЕВ',
            3 => 'МАР',
            4 => 'АПР',
            5 => 'МАЙ',
            6 => 'ИЮН',
            7 => 'ИЮЛ',
            8 => 'АВГ',
            9 => 'СЕН',
            10 => 'ОКТ',
            11 => 'НОЯ',
            12 => 'ДЕК',
        ];

        $day = date('d', $timestamp);
        $monthNum = (int) date('n', $timestamp);
        $month = $monthsUpper[$monthNum] ?? date('m', $timestamp);

        return ['day' => $day, 'month' => $month];
    }
}

if (!function_exists('format_seats_left')) {
    /**
     * Подбирает правильное окончание слова "место" (1 место, 2 места, 5 мест).
     */
    function format_seats_left(int $left): string
    {
        if ($left <= 0) {
            return 'Мест нет';
        }

        $mod10 = $left % 10;
        $mod100 = $left % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return 'Осталось ' . $left . ' место';
        }
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'Осталось ' . $left . ' места';
        }

        return 'Осталось ' . $left . ' мест';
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
?>
<!DOCTYPE html>
<html lang="ru">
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

        <nav class="nav-links" aria-label="Основная навигация">
            <a href="index.php?page=home" class="nav-link"<?= nav_current_attr('home') ?>>Главная</a>
            <a href="index.php?page=events" class="nav-link"<?= nav_current_attr('events') ?>>Мероприятия</a>
            <?php if ($isLoggedIn): ?>
                <a href="index.php?page=my_events" class="nav-link"<?= nav_current_attr('my_events') ?>>Мои записи</a>
            <?php endif; ?>
            <?php if ($isUserAdmin): ?>
                <a href="index.php?page=admin" class="nav-link"<?= nav_current_attr('admin') ?>>Админ-панель</a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <?php if (!$isLoggedIn): ?>
                <a href="index.php?page=login" class="btn btn--plain btn--sm hide-mobile"<?= nav_current_attr('login') ?>>Войти</a>
                <a href="index.php?page=register" class="btn btn--prominent btn--sm"<?= nav_current_attr('register') ?>>Регистрация</a>
            <?php else: ?>
                <span class="user-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 20c1.8-4 14.2-4 16 0"/>
                    </svg>
                    <span><?= e((string) ($currentUser['full_name'] ?? '')) ?></span>
                </span>

                <form action="index.php?page=logout" method="POST" class="logout-form">
                    <button type="submit" class="btn btn--outline btn--sm">Выйти</button>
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
