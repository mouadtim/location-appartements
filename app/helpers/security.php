
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Automatically detect the project folder name
// Automatically detect the public folder URL
define(
    'BASE_URL',
    rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/')
);

/**
 * Escape output against XSS
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate or retrieve CSRF token
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input for forms
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        e(generateCsrfToken()) . '">';
}

/**
 * Verify submitted CSRF token
 */
function verifyCsrfToken(?string $token): bool
{
    return !empty($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash messages
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }

    return null;
}

/**
 * Authentication and role checks
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function currentUserRole(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash(
            'warning',
            'Veuillez vous connecter pour accéder à cette page.'
        );

        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }
}

function requireRole(string|array $allowedRoles): void
{
    requireLogin();

    $roles = is_array($allowedRoles)
        ? $allowedRoles
        : [$allowedRoles];

    if (!in_array(currentUserRole(), $roles, true)) {
        setFlash(
            'danger',
            'Accès refusé : vous n\'avez pas les droits nécessaires.'
        );

        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}
