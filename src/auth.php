<?php
require_once __DIR__ . '/helpers.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(array $roles): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }
    return in_array($user['role'], $roles, true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Спочатку увійдіть у систему.');
        redirect('/login.php');
    }
}

function require_role(array $roles): void
{
    require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        flash('error', 'У вас недостатньо прав для цієї дії (403).');
        redirect('/index.php');
    }
}

function role_label(string $role): string
{
    return match ($role) {
        'admin'   => 'Адміністратор',
        'manager' => 'Менеджер',
        default   => 'Клієнт',
    };
}