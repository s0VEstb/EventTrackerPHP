<?php

declare(strict_types=1);

/**
 * Список поддерживаемых языков интерфейса: код => короткая метка для селектора.
 *
 * @return array<string, string>
 */
function supported_languages(): array
{
    return [
        'ru' => 'RU',
        'ky' => 'KY',
        'tr' => 'TR',
        'en' => 'EN',
    ];
}

/**
 * Возвращает текущий выбранный язык (из сессии, cookie или 'ru' по умолчанию).
 */
function current_lang(): string
{
    $allowed = supported_languages();

    $sessionLang = $_SESSION['lang'] ?? '';
    if (is_string($sessionLang) && isset($allowed[$sessionLang])) {
        return $sessionLang;
    }

    $cookieLang = $_COOKIE['et_lang'] ?? '';
    if (is_string($cookieLang) && isset($allowed[$cookieLang])) {
        return $cookieLang;
    }

    return 'ru';
}

/**
 * Переключает язык по GET-параметру ?set_lang=..., сохраняет в сессию и cookie,
 * затем делает чистый редирект без параметра set_lang в URL.
 */
function init_language(): void
{
    if (!isset($_GET['set_lang'])) {
        return;
    }

    $requested = strtolower(trim((string) $_GET['set_lang']));
    $allowed = supported_languages();
    if (isset($allowed[$requested])) {
        $_SESSION['lang'] = $requested;
        if (!headers_sent()) {
            setcookie('et_lang', $requested, [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }

    // Сохраняем текущую страницу и остальные GET-фильтры, убирая только set_lang
    $params = $_GET;
    unset($params['set_lang']);
    if (!isset($params['page']) || $params['page'] === '') {
        $params['page'] = 'home';
    }

    if (!headers_sent()) {
        header('Location: index.php?' . http_build_query($params));
        exit;
    }
}

/**
 * Возвращает перевод строки по ключу из файла lang/{lang}.php
 * и подставляет параметры вида {name}.
 *
 * @param array<string, string|int> $params
 */
function t(string $key, array $params = []): string
{
    static $cache = [];

    $lang = current_lang();
    if (!isset($cache[$lang])) {
        $langFile = dirname(__DIR__) . '/lang/' . $lang . '.php';
        $fallbackFile = dirname(__DIR__) . '/lang/ru.php';

        $fallback = is_file($fallbackFile) ? require $fallbackFile : [];
        $loaded = ($lang !== 'ru' && is_file($langFile)) ? require $langFile : $fallback;

        $cache[$lang] = array_merge(
            is_array($fallback) ? $fallback : [],
            is_array($loaded) ? $loaded : []
        );
    }

    $text = (string) ($cache[$lang][$key] ?? $key);

    if ($params !== []) {
        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }
        $text = strtr($text, $replacements);
    }

    return $text;
}
