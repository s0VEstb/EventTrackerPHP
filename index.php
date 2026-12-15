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

init_language();

function render_error_page(int $status, string $title, string $message): void
{
    http_response_code($status);
    echo '<!DOCTYPE html><html lang="' . e(current_lang()) . '"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title>'
        . '<link rel="stylesheet" href="css/style.css"></head>'
        . '<body><main class="site-main"><div class="container">'
        . '<div class="empty-state"><h1>' . e($title) . '</h1>'
        . '<p>' . e($message) . '</p>'
        . '<a href="index.php?page=home" class="btn btn--prominent">' . e(t('error_back_home')) . '</a>'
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
            set_flash('success', t('flash_login_success'));
            redirect('home');
        }
        $errors['auth'] = $result['error'] ?? t('err_login_fallback');
    }

    render_view('pages/login.php', [
        'pageTitle' => t('title_login'),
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
            $errors['password_confirm'] = t('err_password_mismatch');
        } else {
            $result = register_user($pdo, $fullName, $email, $password);
            if ($result['ok']) {
                set_flash('success', t('flash_register_success'));
                redirect('login');
            }
            $errors = $result['errors'];
        }
    }

    render_view('pages/register.php', [
        'pageTitle' => t('title_register'),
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
        set_flash('error', t('flash_event_not_found'));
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
                    set_flash('success', t('flash_event_created'));
                } else {
                    update_event($pdo, $eventId, $input);
                    set_flash('success', t('flash_event_updated'));
                }
                redirect('admin');
            }
        }
        $event = array_merge($event, $input);
    }

    render_view('admin/event_form.php', [
        'pageTitle' => $mode === 'create' ? t('title_admin_create') : t('title_admin_edit'),
        'mode' => $mode,
        'event' => $event,
        'errors' => $errors,
    ]);
}

function handle_post_action(PDO $pdo, string $page): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        set_flash('error', t('flash_invalid_method'));
        redirect('home');
    }

    if ($page === 'logout') {
        require_auth();
        logout_user();
        set_flash('success', t('flash_logout_success'));
        redirect('home');
    }

    if ($page === 'register_event') {
        require_auth();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        if ($eventId <= 0) {
            set_flash('error', t('flash_event_not_found'));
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
        set_flash($ok ? 'success' : 'error', $ok ? t('flash_cancel_success') : t('flash_cancel_error'));
        redirect('my_events');
    }

    if ($page === 'admin_event_delete') {
        require_admin();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $ok = delete_event($pdo, $eventId);
        set_flash($ok ? 'success' : 'error', $ok ? t('flash_event_deleted') : t('flash_event_not_found'));
        redirect('admin');
    }
}

function dispatch(PDO $pdo, string $page): void
{
    switch ($page) {
        case 'home':
            render_view('pages/home.php', [
                'pageTitle' => t('title_home'),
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
                'pageTitle' => t('title_events'),
                'events' => get_events($pdo, $filters),
                'categories' => get_event_categories($pdo),
                'filters' => $filters,
            ]);
            return;

        case 'event_details':
            $id = (int) ($_GET['id'] ?? 0);
            $event = get_event_by_id($pdo, $id);
            if ($event === null) {
                set_flash('error', t('flash_event_not_found'));
                redirect('events');
            }
            $user = current_user();
            render_view('pages/event_details.php', [
                'pageTitle' => t('title_event_details', ['title' => (string) $event['title']]),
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
                'pageTitle' => t('title_my_events'),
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
                'pageTitle' => t('title_admin'),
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
                set_flash('error', t('flash_event_not_found'));
                redirect('admin');
            }
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'sort' => trim((string) ($_GET['sort'] ?? 'newest')),
            ];
            render_view('admin/registrations.php', [
                'pageTitle' => t('title_admin_registrations', ['title' => (string) $event['title']]),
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
            render_error_page(404, t('error_404_title'), t('error_404_message'));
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
    render_error_page(500, t('error_500_title'), t('error_500_message'));
}
