<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $cached = null;
    static $loaded = false;

    if ($loaded) {
        return $cached;
    }
    $loaded = true;

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }

    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    $cached = $user;
    return $cached;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please log in to continue.');
        redirect('/login');
    }
    return $user;
}

function require_va(): array
{
    $user = require_login();
    if ($user['role'] !== 'va') {
        flash('error', 'That area is for VA accounts.');
        redirect($user['role'] === 'admin' ? '/admin' : '/');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        forbidden();
    }
    return $user;
}

function va_profile_for_user(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM va_profiles WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
    return $profile ?: null;
}

function can_view_profile(array $profile, ?array $viewer): bool
{
    if (($profile['status'] ?? '') === 'approved') {
        return true;
    }
    if (!$viewer) {
        return false;
    }
    if ($viewer['role'] === 'admin') {
        return true;
    }
    return $viewer['role'] === 'va' && (int) $viewer['id'] === (int) $profile['user_id'];
}
