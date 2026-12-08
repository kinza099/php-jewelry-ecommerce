<?php
/**
 * CSRF Protection Utilities
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token = null): bool
{
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function require_valid_csrf(bool $jsonResponse = false): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        if ($jsonResponse) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Security token expired. Please refresh and try again.']);
            exit;
        }
        flash('error', 'Security verification failed. Please resubmit your request.');
        $back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        redirect($back);
    }
}
