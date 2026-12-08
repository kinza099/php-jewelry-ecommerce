<?php
/**
 * Wishlist Action Handler (AJAX & Form POST)
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$isAjax = is_ajax_request();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wishlist.php');
}

require_valid_csrf($isAjax);

if (!is_logged_in()) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success'      => false,
            'require_auth' => true,
            'message'      => 'Please sign in to save pieces to your wishlist.',
            'redirect'     => 'login.php',
        ]);
        exit;
    }
    flash('info', 'Please sign in to save pieces to your wishlist.');
    redirect('login.php');
}

$action    = (string) ($_POST['action'] ?? 'toggle');
$jewelryId = (int) ($_POST['jewelry_id'] ?? 0);
$userId    = current_user_id();

// Validate jewelry item exists
$itemStmt = $pdo->prepare('SELECT id, name, category, stock FROM jewelry_items WHERE id = ? LIMIT 1');
$itemStmt->execute([$jewelryId]);
$item = $itemStmt->fetch();

if (!$item) {
    if ($isAjax) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Jewelry piece not found.']);
        exit;
    }
    flash('error', 'Jewelry piece not found.');
    redirect('wishlist.php');
}

$saved = false;
$message = '';

if ($action === 'toggle') {
    $check = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND jewelry_id = ?');
    $check->execute([$userId, $jewelryId]);
    if ($check->fetch()) {
        $del = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND jewelry_id = ?');
        $del->execute([$userId, $jewelryId]);
        $saved = false;
        $message = 'Removed "' . $item['name'] . '" from your wishlist.';
    } else {
        $ins = $pdo->prepare('INSERT IGNORE INTO wishlist (user_id, jewelry_id) VALUES (?, ?)');
        $ins->execute([$userId, $jewelryId]);
        $saved = true;
        $message = 'Saved "' . $item['name'] . '" to your wishlist.';
    }
} elseif ($action === 'remove') {
    $del = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND jewelry_id = ?');
    $del->execute([$userId, $jewelryId]);
    $saved = false;
    $message = 'Removed "' . $item['name'] . '" from your wishlist.';
} elseif ($action === 'move_to_bag') {
    if ((int) $item['stock'] <= 0) {
        flash('error', 'This creation is currently reserved and unavailable.');
        redirect('wishlist.php');
    }

    $sizes = get_size_options_for_category($item['category']);
    $defaultSize = $sizes[min(2, count($sizes) - 1)];

    $checkBag = $pdo->prepare(
        'SELECT id, quantity FROM cart_items
         WHERE user_id = ? AND jewelry_id = ? AND selected_size = ? AND gift_box = 1 AND COALESCE(engraving_note, "") = ""'
    );
    $checkBag->execute([$userId, $jewelryId, $defaultSize]);
    $existingBag = $checkBag->fetch();

    if ($existingBag) {
        $newQty = min((int) $item['stock'], (int) $existingBag['quantity'] + 1);
        $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $upd->execute([$newQty, (int) $existingBag['id']]);
    } else {
        $insBag = $pdo->prepare(
            'INSERT INTO cart_items (user_id, jewelry_id, quantity, selected_size, gift_box, engraving_note)
             VALUES (?, ?, 1, ?, 1, NULL)'
        );
        $insBag->execute([$userId, $jewelryId, $defaultSize]);
    }

    $del = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND jewelry_id = ?');
    $del->execute([$userId, $jewelryId]);

    flash('success', '"' . $item['name'] . '" has been moved to your shopping bag.');
    redirect('bag.php');
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode([
        'success'        => true,
        'saved'          => $saved,
        'message'        => $message,
        'wishlist_count' => wishlist_count($pdo),
    ]);
    exit;
}

flash('success', $message);
redirect($_SERVER['HTTP_REFERER'] ?? 'wishlist.php');
