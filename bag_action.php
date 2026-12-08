<?php
/**
 * Shopping Bag Action Handler (AJAX & Form POST)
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
    redirect('bag.php');
}

require_valid_csrf($isAjax);

$action = (string) ($_POST['action'] ?? '');
$userId = current_user_id();
$sessId = session_id();

if ($action === 'add') {
    $jewelryId     = (int) ($_POST['jewelry_id'] ?? 0);
    $quantity      = max(1, min(10, (int) ($_POST['quantity'] ?? 1)));
    $selectedSize  = trim((string) ($_POST['selected_size'] ?? 'Standard'));
    $giftBox       = isset($_POST['gift_box']) ? 1 : 0;
    $engravingNote = trim((string) ($_POST['engraving_note'] ?? ''));

    if (mb_strlen($engravingNote) > 24) {
        $engravingNote = mb_substr($engravingNote, 0, 24);
    }
    if ($selectedSize === '') {
        $selectedSize = 'Standard';
    }

    $stmt = $pdo->prepare('SELECT id, name, stock FROM jewelry_items WHERE id = ? LIMIT 1');
    $stmt->execute([$jewelryId]);
    $piece = $stmt->fetch();

    if (!$piece || (int) $piece['stock'] <= 0) {
        $msg = 'This creation is currently reserved and unavailable.';
        if ($isAjax) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }
        flash('error', $msg);
        redirect($_SERVER['HTTP_REFERER'] ?? 'collections.php');
    }

    if ($userId !== null) {
        $check = $pdo->prepare(
            'SELECT id, quantity FROM cart_items
             WHERE user_id = ? AND jewelry_id = ? AND selected_size = ? AND gift_box = ? AND COALESCE(engraving_note, "") = ?'
        );
        $check->execute([$userId, $jewelryId, $selectedSize, $giftBox, $engravingNote]);
    } else {
        $check = $pdo->prepare(
            'SELECT id, quantity FROM cart_items
             WHERE session_id = ? AND user_id IS NULL AND jewelry_id = ? AND selected_size = ? AND gift_box = ? AND COALESCE(engraving_note, "") = ?'
        );
        $check->execute([$sessId, $jewelryId, $selectedSize, $giftBox, $engravingNote]);
    }

    $existing = $check->fetch();

    if ($existing) {
        $newQty = min((int) $piece['stock'], (int) $existing['quantity'] + $quantity);
        $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
        $upd->execute([$newQty, (int) $existing['id']]);
    } else {
        $addQty = min((int) $piece['stock'], $quantity);
        $ins = $pdo->prepare(
            'INSERT INTO cart_items (user_id, session_id, jewelry_id, quantity, selected_size, gift_box, engraving_note)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $userId,
            $userId === null ? $sessId : null,
            $jewelryId,
            $addQty,
            $selectedSize,
            $giftBox,
            $engravingNote !== '' ? $engravingNote : null,
        ]);
    }

    $msg = '"' . $piece['name'] . '" has been added to your shopping bag.';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success'   => true,
            'message'   => $msg,
            'bag_count' => cart_count($pdo),
        ]);
        exit;
    }

    flash('success', $msg);
    redirect('bag.php');
}

if ($action === 'update') {
    $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
    $quantity   = (int) ($_POST['quantity'] ?? 1);

    if ($userId !== null) {
        $stmt = $pdo->prepare(
            'SELECT c.id, j.stock FROM cart_items c
             INNER JOIN jewelry_items j ON j.id = c.jewelry_id
             WHERE c.id = ? AND c.user_id = ?'
        );
        $stmt->execute([$cartItemId, $userId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT c.id, j.stock FROM cart_items c
             INNER JOIN jewelry_items j ON j.id = c.jewelry_id
             WHERE c.id = ? AND c.session_id = ? AND c.user_id IS NULL'
        );
        $stmt->execute([$cartItemId, $sessId]);
    }

    $row = $stmt->fetch();
    if ($row) {
        if ($quantity <= 0) {
            $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ?');
            $del->execute([$cartItemId]);
            flash('info', 'Item removed from your shopping bag.');
        } else {
            $capped = min((int) $row['stock'], $quantity);
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            $upd->execute([$capped, $cartItemId]);
            flash('success', 'Shopping bag quantity updated.');
        }
    }

    redirect('bag.php');
}

if ($action === 'remove') {
    $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);

    if ($userId !== null) {
        $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
        $del->execute([$cartItemId, $userId]);
    } else {
        $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND session_id = ? AND user_id IS NULL');
        $del->execute([$cartItemId, $sessId]);
    }

    flash('info', 'Creation removed from your shopping bag.');
    redirect('bag.php');
}

redirect('bag.php');
