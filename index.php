<?php

declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/events_service.php';
require_once __DIR__ . '/src/registrations_service.php';

function render_error_page(int $status, string $title, string $message): void
{
    http_response_code($status);
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title>'
        . '<link rel="stylesheet" href="css/style.css"></head>'
        . '<body><main class="site-main"><div class="container">'
        . '<div class="empty-state"><h1>' . e($title) . '</h1>'
        . '<p>' . e($message) . '</p>'
        . '<a href="index.php?page=home" class="btn btn--prominent">На главную</a>'
        . '</div></div></main></body></html>';
}

function handle_login(PDO $pdo): void
{
    if (is_logged_in()) {
        redirect('home');
    }

    $errors = [];
    $old = ['email' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $old['email'] = $email;

        $result = login_user($pdo, $email, $password);
        if ($result['ok']) {
            set_flash('success', 'Вы успешно вошли в аккаунт.');
            redirect('home');
        }
        $errors['auth'] = $result['error'] ?? 'Неверный email или пароль.';
    }

    render_view('pages/login.php', [
        'pageTitle' => 'Вход — EventTracker',
        'errors' => $errors,
        'old' => $old,
    ]);
}

function handle_register(PDO $pdo): void
{
    if (is_logged_in()) {
        redirect('home');
    }

    $errors = [];
    $old = ['full_name' => '', 'email' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $old = ['full_name' => $fullName, 'email' => $email];

        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Пароли не совпадают.';
        } else {
            $result = register_user($pdo, $fullName, $email, $password);
            if ($result['ok']) {
                set_flash('success', 'Регистрация завершена. Войдите в аккаунт.');
                redirect('login');
            }
            $errors = $result['errors'];
        }
    }

    render_view('pages/register.php', [
        'pageTitle' => 'Регистрация — EventTracker',
        'errors' => $errors,
        'old' => $old,
    ]);
}

function handle_event_form(PDO $pdo, string $mode): void
{
    require_admin();

    $eventId = $mode === 'edit' ? (int) ($_GET['id'] ?? 0) : 0;
    $existing = $mode === 'edit' ? get_event_by_id($pdo, $eventId) : null;
    if ($mode === 'edit' && $existing === null) {
        set_flash('error', 'Мероприятие не найдено.');
        redirect('admin');
    }

    $event = $existing ?? [
        'title' => '',
        'category' => '',
        'event_date' => '',
        'location' => '',
        'organizer_name' => '',
        'capacity' => 50,
        'description' => '',
        'image_path' => null,
    ];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !empty($event['event_date'])) {
        $ts = strtotime((string) $event['event_date']);
        if ($ts !== false) {
            $event['event_date'] = date('Y-m-d\TH:i', $ts);
        }
    }

    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'category' => trim((string) ($_POST['category'] ?? '')),
            'event_date' => trim((string) ($_POST['event_date'] ?? '')),
            'location' => trim((string) ($_POST['location'] ?? '')),
            'organizer_name' => trim((string) ($_POST['organizer_name'] ?? '')),
            'capacity' => $_POST['capacity'] ?? '',
            'description' => trim((string) ($_POST['description'] ?? '')),
            'image_path' => $existing['image_path'] ?? null,
        ];
        $errors = validate_event_data($input);

        if ($errors === []) {
            $upload = upload_event_image($_FILES['image'] ?? []);
            if ($upload['error'] !== null) {
                $errors['image'] = $upload['error'];
            } else {
                if ($upload['path'] !== null) {
                    $input['image_path'] = $upload['path'];
                }
                if ($mode === 'create') {
                    create_event($pdo, $input, (int) current_user()['id']);
                    set_flash('success', 'Мероприятие успешно создано.');
                } else {
                    update_event($pdo, $eventId, $input);
                    set_flash('success', 'Изменения сохранены.');
                }
                redirect('admin');
            }
        }
        $event = array_merge($event, $input);
    }

    render_view('admin/event_form.php', [
        'pageTitle' => ($mode === 'create' ? 'Создать событие' : 'Редактировать событие') . ' — EventTracker',
        'mode' => $mode,
        'event' => $event,
        'errors' => $errors,
    ]);
}

function handle_post_action(PDO $pdo, string $page): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        set_flash('error', 'Недопустимый метод запроса.');
        redirect('home');
    }

    if ($page === 'logout') {
        require_auth();
        logout_user();
        set_flash('success', 'Вы вышли из аккаунта.');
        redirect('home');
    }

    if ($page === 'register_event') {
        require_auth();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        if ($eventId <= 0) {
            set_flash('error', 'Мероприятие не найдено.');
            redirect('events');
        }
        $result = register_for_event($pdo, (int) current_user()['id'], $eventId);
        set_flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('event_details', ['id' => $eventId]);
    }

    if ($page === 'cancel_registration') {
        require_auth();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $ok = cancel_registration($pdo, (int) current_user()['id'], $eventId);
        set_flash($ok ? 'success' : 'error', $ok ? 'Запись отменена.' : 'Запись не найдена.');
        redirect('my_events');
    }

    if ($page === 'admin_event_delete') {
        require_admin();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $ok = delete_event($pdo, $eventId);
        set_flash($ok ? 'success' : 'error', $ok ? 'Мероприятие удалено.' : 'Мероприятие не найдено.');
        redirect('admin');
    }
}

function dispatch(PDO $pdo, string $page): void
{
    switch ($page) {
        case 'home':
            render_view('pages/home.php', [
                'pageTitle' => 'Главная — EventTracker',
                'upcomingEvents' => get_events($pdo, ['upcoming_only' => true, 'limit' => 6]),
            ]);
            return;

        case 'events':
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'category' => trim((string) ($_GET['category'] ?? '')),
                'sort' => trim((string) ($_GET['sort'] ?? 'date_asc')),
            ];
            render_view('pages/events.php', [
                'pageTitle' => 'Каталог мероприятий — EventTracker',
                'events' => get_events($pdo, $filters),
                'categories' => get_event_categories($pdo),
                'filters' => $filters,
            ]);
            return;

        case 'event_details':
            $id = (int) ($_GET['id'] ?? 0);
            $event = get_event_by_id($pdo, $id);
            if ($event === null) {
                set_flash('error', 'Мероприятие не найдено.');
                redirect('events');
            }
            $user = current_user();
            render_view('pages/event_details.php', [
                'pageTitle' => $event['title'] . ' — EventTracker',
                'event' => $event,
                'isRegistered' => $user !== null && is_user_registered($pdo, (int) $user['id'], $id),
            ]);
            return;

        case 'login':
            handle_login($pdo);
            return;

        case 'register':
            handle_register($pdo);
            return;

        case 'my_events':
            require_auth();
            render_view('pages/my_events.php', [
                'pageTitle' => 'Мои записи — EventTracker',
                'myEvents' => get_user_registrations($pdo, (int) current_user()['id']),
            ]);
            return;

        case 'admin':
            require_admin();
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'category' => trim((string) ($_GET['category'] ?? '')),
                'status' => trim((string) ($_GET['status'] ?? '')),
                'availability' => trim((string) ($_GET['availability'] ?? '')),
                'sort' => trim((string) ($_GET['sort'] ?? 'date_asc')),
            ];
            render_view('admin/dashboard.php', [
                'pageTitle' => 'Админ-панель — EventTracker',
                'events' => get_events($pdo, $filters),
                'categories' => get_event_categories($pdo),
                'filters' => $filters,
            ]);
            return;

        case 'admin_event_create':
            handle_event_form($pdo, 'create');
            return;

        case 'admin_event_edit':
            handle_event_form($pdo, 'edit');
            return;

        case 'admin_registrations':
            require_admin();
            $id = (int) ($_GET['id'] ?? 0);
            $event = get_event_by_id($pdo, $id);
            if ($event === null) {
                set_flash('error', 'Мероприятие не найдено.');
                redirect('admin');
            }
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'sort' => trim((string) ($_GET['sort'] ?? 'newest')),
            ];
            render_view('admin/registrations.php', [
                'pageTitle' => 'Участники: ' . $event['title'] . ' — EventTracker',
                'event' => $event,
                'registrations' => get_event_registrations($pdo, $id, $filters),
                'filters' => $filters,
            ]);
            return;

        case 'logout':
        case 'register_event':
        case 'cancel_registration':
        case 'admin_event_delete':
            handle_post_action($pdo, $page);
            return;

        default:
            render_error_page(404, 'Страница не найдена (404)', 'Запрошенный маршрут не существует.');
            return;
    }
}

try {
    /** @var PDO $pdo */
    $pdo = require __DIR__ . '/config/database.php';
    $page = trim((string) ($_GET['page'] ?? 'home'));
    if ($page === '') {
        $page = 'home';
    }
    dispatch($pdo, $page);
} catch (Throwable $e) {
    error_log('[EventTracker] ' . $e->getMessage());
    render_error_page(500, 'Внутренняя ошибка сервера', 'Не удалось обработать запрос. Проверьте подключение к базе данных.');
}
