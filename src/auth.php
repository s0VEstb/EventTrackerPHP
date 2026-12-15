<?php

declare(strict_types=1);

/**
 * Returns the authenticated user array from session or null for guests.
 *
 * @return array{id: int, full_name: string, email: string, role: string}|null
 */
function current_user(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    return $_SESSION['user'];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function require_auth(): void
{
    if (is_logged_in()) {
        return;
    }

    set_flash('error', 'Войдите в аккаунт для продолжения.');
    redirect('login');
}

function require_admin(): void
{
    if (is_admin()) {
        return;
    }

    set_flash('error', 'Доступ разрешён только администраторам.');
    redirect('home');
}

/**
 * Validates input, checks email uniqueness, hashes password, and creates a user.
 *
 * @return array{ok: bool, errors: array<string, string>}
 */
function register_user(PDO $pdo, string $fullName, string $email, string $password): array
{
    $fullName = trim($fullName);
    $email = strtolower(trim($email));
    $errors = [];

    $nameLen = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);
    if ($nameLen < 2 || $nameLen > 120) {
        $errors['full_name'] = 'Имя должно содержать от 2 до 120 символов.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors['email'] = 'Введите корректный email (до 150 символов).';
    }
    $passLen = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
    if ($passLen < 6) {
        $errors['password'] = 'Пароль должен содержать минимум 6 символов.';
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetchColumn() !== false) {
        return ['ok' => false, 'errors' => ['email' => 'Пользователь с таким email уже зарегистрирован.']];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $insertStmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (:full_name, :email, :password_hash, :role)'
        );
        $insertStmt->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':role' => 'user',
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['email' => 'Пользователь с таким email уже зарегистрирован.']];
        }
        throw $e;
    }

    return ['ok' => true, 'errors' => []];
}

/**
 * Authenticates a user by email and password, rotating the session ID on success.
 *
 * @return array{ok: bool, error: ?string}
 */
function login_user(PDO $pdo, string $email, string $password): array
{
    $email = strtolower(trim($email));
    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Введите email и пароль.'];
    }

    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Неверный email или пароль.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => (string) $user['full_name'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
    ];

    return ['ok' => true, 'error' => null];
}

/**
 * Clears session data and rotates session ID so post-logout flash messages survive.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}
