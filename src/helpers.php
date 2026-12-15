<?php

declare(strict_types=1);

/**
 * Escapes HTML special characters to prevent XSS in view output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirects to index.php?page=... with optional query parameters and exits.
 */
function redirect(string $page, array $params = []): never
{
    $query = http_build_query(array_merge(['page' => $page], $params));
    header('Location: index.php?' . $query);
    exit;
}

/**
 * Stores a one-time flash notification ('success' or 'error') in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type === 'success' ? 'success' : 'error',
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash notification from session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if (!isset($flash['type'], $flash['message'])) {
        return null;
    }

    return [
        'type' => $flash['type'] === 'success' ? 'success' : 'error',
        'message' => (string) $flash['message'],
    ];
}

/**
 * Validates and stores an uploaded event poster (JPG/PNG/WebP, max 2 MB).
 *
 * @return array{path: ?string, error: ?string}
 */
function upload_event_image(array $file): array
{
    $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Не удалось загрузить файл изображения.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Размер изображения не должен превышать 2 МБ.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['path' => null, 'error' => 'Некорректный загруженный файл.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpName) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['path' => null, 'error' => 'Допустимы только изображения JPG, PNG или WebP.'];
    }

    $uploadDir = dirname(__DIR__) . '/uploads/events';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['path' => null, 'error' => 'Не удалось подготовить каталог для загрузки.'];
    }

    $filename = 'event_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destination = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($tmpName, $destination)) {
        return ['path' => null, 'error' => 'Ошибка при сохранении файла на сервере.'];
    }

    return ['path' => 'uploads/events/' . $filename, 'error' => null];
}

/**
 * Renders a view wrapped in header and footer layouts with shared variables.
 */
function render_view(string $viewPath, array $data = []): void
{
    $normalized = ltrim(str_replace('\\', '/', $viewPath), '/');
    if (str_starts_with($normalized, 'views/')) {
        $normalized = substr($normalized, 6);
    }
    if ($normalized === '' || str_contains($normalized, '..')) {
        http_response_code(400);
        echo 'Invalid view path.';
        return;
    }

    $viewsRoot = dirname(__DIR__) . '/views';
    $headerFile = $viewsRoot . '/layouts/header.php';
    $viewFile = $viewsRoot . '/' . $normalized;
    $footerFile = $viewsRoot . '/layouts/footer.php';

    if (!is_file($headerFile) || !is_file($viewFile) || !is_file($footerFile)) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="ru"><meta charset="UTF-8"><body><p>Шаблон страницы не найден: '
            . e($normalized) . '.</p></body></html>';
        return;
    }

    $shared = [
        'pageTitle' => $data['pageTitle'] ?? 'EventTracker',
        'currentUser' => array_key_exists('currentUser', $data)
            ? $data['currentUser']
            : (function_exists('current_user') ? current_user() : null),
        'flash' => array_key_exists('flash', $data) ? $data['flash'] : get_flash(),
    ];

    $vars = array_merge($shared, $data);
    (static function (string $__header, string $__view, string $__footer, array $__vars): void {
        extract($__vars, EXTR_SKIP);
        require $__header;
        require $__view;
        require $__footer;
    })($headerFile, $viewFile, $footerFile, $vars);
}
