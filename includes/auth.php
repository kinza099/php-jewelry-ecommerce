<?php
/**
 * Authentication & Session Management
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function current_user(): ?array
{
    return is_logged_in() ? $_SESSION['user'] : null;
}

function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user']['id'] : null;
}

function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function login_user(array $user, PDO $pdo): void
{
    $oldSessionId = session_id();
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
    ];

    // Merge guest bag items into authenticated user's bag
    merge_guest_bag_into_user($pdo, $oldSessionId, (int) $user['id']);
}

function merge_guest_bag_into_user(PDO $pdo, string $guestSessionId, int $userId): void
{
    if ($guestSessionId === '') {
        return;
    }

    $stmt = $pdo->prepare('SELECT * FROM cart_items WHERE session_id = ? AND user_id IS NULL');
    $stmt->execute([$guestSessionId]);
    $guestItems = $stmt->fetchAll();

    foreach ($guestItems as $item) {
        $check = $pdo->prepare(
            'SELECT id, quantity FROM cart_items
             WHERE user_id = ? AND jewelry_id = ? AND selected_size = ? AND gift_box = ? AND COALESCE(engraving_note, "") = ?'
        );
        $check->execute([
            $userId,
            $item['jewelry_id'],
            $item['selected_size'],
            $item['gift_box'],
            $item['engraving_note'] ?? '',
        ]);
        $existing = $check->fetch();

        if ($existing) {
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = quantity + ? WHERE id = ?');
            $upd->execute([(int) $item['quantity'], (int) $existing['id']]);
            $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ?');
            $del->execute([(int) $item['id']]);
        } else {
            $upd = $pdo->prepare('UPDATE cart_items SET user_id = ?, session_id = NULL WHERE id = ?');
            $upd->execute([$userId, (int) $item['id']]);
        }
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? 'account.php';
        flash('info', 'Please sign in to access your Aurélia client suite.');
        redirect($redirectTo);
    }
}

function require_admin(string $redirectTo = '../login.php'): void
{
    if (!is_logged_in()) {
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? 'admin/index.php';
        flash('error', 'Administrator credentials are required.');
        redirect($redirectTo);
    }
    if (!is_admin()) {
        flash('error', 'You do not have permission to access the Atelier Admin Suite.');
        redirect('../index.php');
    }
}
