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

    set_flash('error', t('flash_auth_required'));
    redirect('login');
}

function require_admin(): void
{
    if (is_admin()) {
        return;
    }

    set_flash('error', t('flash_admin_required'));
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
        $errors['full_name'] = t('err_name_length');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors['email'] = t('err_email_invalid');
    }
    $passLen = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
    if ($passLen < 6) {
        $errors['password'] = t('err_password_length');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetchColumn() !== false) {
        return ['ok' => false, 'errors' => ['email' => t('err_email_exists')]];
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
            return ['ok' => false, 'errors' => ['email' => t('err_email_exists')]];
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
        return ['ok' => false, 'error' => t('err_login_empty')];
    }

    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
        return ['ok' => false, 'error' => t('err_login_fallback')];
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
 * Clears session data (preserving selected language) and rotates session ID.
 */
function logout_user(): void
{
    $lang = $_SESSION['lang'] ?? null;
    $_SESSION = [];
    if (is_string($lang)) {
        $_SESSION['lang'] = $lang;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}
