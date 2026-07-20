<?php
/**
 * EduCore SMS — session auth + role-based access control
 */

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Restrict a page to one or more roles. Admin should be included explicitly
 * wherever it should have access — this function does not silently grant
 * admin universal bypass, so each page states its own allowed roles clearly.
 */
function requireRole(array $roles): void
{
    requireLogin();
    if (!in_array($_SESSION['role'], $roles, true)) {
        header('Location: ' . BASE_URL . '/index.php?error=access_denied');
        exit;
    }
}

function currentUser(): array
{
    return [
        'id'         => $_SESSION['user_id']    ?? null,
        'username'   => $_SESSION['username']   ?? '',
        'full_name'  => $_SESSION['full_name']  ?? '',
        'role'       => $_SESSION['role']       ?? '',
        'teacher_id' => $_SESSION['teacher_id'] ?? null,
    ];
}

function roleLabel(string $role): string
{
    return match ($role) {
        'admin'     => 'Administrator',
        'teacher'   => 'Teacher',
        'registrar' => 'Registrar',
        default     => ucfirst($role),
    };
}
