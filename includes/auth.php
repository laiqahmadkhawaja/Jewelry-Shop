<?php
/**
 * Authentication & Role-Based Access Control
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_user(): array
{
    return [
        'id'        => $_SESSION['user_id'] ?? 0,
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? 'salesman',
    ];
}

function has_role(array $roles): bool
{
    return in_array($_SESSION['role'] ?? '', $roles, true);
}
