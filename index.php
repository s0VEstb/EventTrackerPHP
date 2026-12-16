<?php

declare(strict_types=1);

$appTz = getenv('TZ');
date_default_timezone_set(
    is_string($appTz) && $appTz !== '' && in_array($appTz, timezone_identifiers_list(), true)
        ? $appTz
        : 'Asia/Bishkek'
);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/i18n.php';
init_lang();
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/events_service.php';
require_once __DIR__ . '/src/registrations_service.php';

function render_error_page(int $status, string $title, string $message): void
{
    http_response_code($status);
    $lang = function_exists('current_lang') ? current_lang() : 'ru';
    $homeLabel = function_exists('t') ? t('nav.home') : 'На главную';
    echo '<!DOCTYPE html><html lang="' . e($lang) . '" data-theme="light"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title>'
        . '<link rel="stylesheet" href="css/style.css"></head>'
        . '<body><main class="site-main"><div class="container">'
        . '<div class="empty-state"><h1>' . e($title) . '</h1>'
        . '<p>' . e($message) . '</p>'
        . '<a href="index.php?page=home" class="btn btn--prominent">' . e($homeLabel) . '</a>'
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
            set_flash('success', t('flash.login_ok'));
            redirect('home');
        }
        $errors['auth'] = $result['error'] ?? t('val.login_invalid');
    }

    render_view('pages/login.php', [
        'pageTitle' => t('title.login'),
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
            $nameLen = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);
            if ($nameLen < 2 || $nameLen > 120) {
                $errors['full_name'] = t('val.full_name');
            }
            $normalizedEmail = strtolower($email);
            if (!filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) || strlen($normalizedEmail) > 150) {
                $errors['email'] = t('val.email');
            }
            $passLen = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
            if ($passLen < 6) {
                $errors['password'] = t('val.password_min');
            }
            $errors['password_confirm'] = t('val.password_confirm');
        } else {
            $result = register_user($pdo, $fullName, $email, $password);
            if ($result['ok']) {
                $loginResult = login_user($pdo, $email, $password);
                set_flash('success', t('flash.register_ok'));
                redirect($loginResult['ok'] ? 'home' : 'login');
            }
            $errors = $result['errors'];
        }
    }

    render_view('pages/register.php', [
        'pageTitle' => t('title.register'),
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
        set_flash('error', t('flash.event_not_found'));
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
        'title_ky' => '',
        'location_ky' => '',
        'organizer_name_ky' => '',
        'description_ky' => '',
        'title_tr' => '',
        'location_tr' => '',
        'organizer_name_tr' => '',
        'description_tr' => '',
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
            'title_ky' => trim((string) ($_POST['title_ky'] ?? '')),
            'location_ky' => trim((string) ($_POST['location_ky'] ?? '')),
            'organizer_name_ky' => trim((string) ($_POST['organizer_name_ky'] ?? '')),
            'description_ky' => trim((string) ($_POST['description_ky'] ?? '')),
            'title_tr' => trim((string) ($_POST['title_tr'] ?? '')),
            'location_tr' => trim((string) ($_POST['location_tr'] ?? '')),
            'organizer_name_tr' => trim((string) ($_POST['organizer_name_tr'] ?? '')),
            'description_tr' => trim((string) ($_POST['description_tr'] ?? '')),
            'image_path' => $existing['image_path'] ?? null,
        ];
        $existingDate = $mode === 'edit' ? (string) ($existing['event_date'] ?? '') : null;
        $errors = validate_event_data($input, $existingDate !== '' ? $existingDate : null);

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
                    set_flash('success', t('flash.event_created'));
                } else {
                    update_event($pdo, $eventId, $input);
                    set_flash('success', t('flash.event_updated'));
                }
                redirect('admin');
            }
        }
        $event = array_merge($event, $input);
    }

    render_view('admin/event_form.php', [
        'pageTitle' => t($mode === 'create' ? 'title.admin_create' : 'title.admin_edit'),
        'mode' => $mode,
        'event' => $event,
        'errors' => $errors,
    ]);
}

function handle_post_action(PDO $pdo, string $page): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        set_flash('error', t('flash.invalid_method'));
        redirect('home');
    }

    if ($page === 'logout') {
        require_auth();
        logout_user();
        set_flash('success', t('flash.logout_ok'));
        redirect('home');
    }

    if ($page === 'register_event') {
        require_auth();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        if ($eventId <= 0) {
            set_flash('error', t('flash.event_not_found'));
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
        set_flash($ok ? 'success' : 'error', $ok ? t('flash.reg_canceled') : t('flash.reg_not_found'));
        redirect('my_events');
    }

    if ($page === 'admin_event_delete') {
        require_admin();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $ok = delete_event($pdo, $eventId);
        set_flash($ok ? 'success' : 'error', $ok ? t('flash.event_deleted') : t('flash.event_not_found'));
        redirect('admin');
    }
}

function dispatch(PDO $pdo, string $page): void
{
    switch ($page) {
        case 'home':
            render_view('pages/home.php', [
                'pageTitle' => t('title.home'),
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
                'pageTitle' => t('title.events'),
                'events' => get_events($pdo, $filters),
                'categories' => get_event_categories($pdo),
                'filters' => $filters,
            ]);
            return;

        case 'event_details':
            $id = (int) ($_GET['id'] ?? 0);
            $event = get_event_by_id($pdo, $id);
            if ($event === null) {
                set_flash('error', t('flash.event_not_found'));
                redirect('events');
            }
            $user = current_user();
            $localizedEvent = localize_event($event);
            render_view('pages/event_details.php', [
                'pageTitle' => t('title.event', ['title' => $localizedEvent['title']]),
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
                'pageTitle' => t('title.my_events'),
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
                'pageTitle' => t('title.admin'),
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
                set_flash('error', t('flash.event_not_found'));
                redirect('admin');
            }
            $localizedEvent = localize_event($event);
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'sort' => trim((string) ($_GET['sort'] ?? 'newest')),
            ];
            render_view('admin/registrations.php', [
                'pageTitle' => t('title.admin_regs', ['title' => $localizedEvent['title']]),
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
            render_error_page(404, t('err.404_title'), t('err.404_msg'));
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
    render_error_page(500, t('err.500_title'), t('err.500_msg'));
}
