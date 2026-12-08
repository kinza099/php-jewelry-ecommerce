<?php
/**
 * Global Helper Functions
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_price(float|int|string $amount): string
{
    return CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'piece-' . time();
}

function cart_count(PDO $pdo): int
{
    if (is_logged_in()) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([current_user_id()]);
    } else {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE session_id = ? AND user_id IS NULL');
        $stmt->execute([session_id()]);
    }
    return (int) $stmt->fetchColumn();
}

function wishlist_count(PDO $pdo): int
{
    if (!is_logged_in()) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
    $stmt->execute([current_user_id()]);
    return (int) $stmt->fetchColumn();
}

function user_wishlist_ids(PDO $pdo): array
{
    if (!is_logged_in()) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT jewelry_id FROM wishlist WHERE user_id = ?');
    $stmt->execute([current_user_id()]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function fetch_cart_items(PDO $pdo): array
{
    $sql = 'SELECT c.*, j.name, j.slug, j.sku, j.metal_type, j.karat, j.gemstone, j.price, j.stock, j.image_url, j.category
            FROM cart_items c
            INNER JOIN jewelry_items j ON j.id = c.jewelry_id
            WHERE ';

    if (is_logged_in()) {
        $stmt = $pdo->prepare($sql . 'c.user_id = ? ORDER BY c.created_at DESC');
        $stmt->execute([current_user_id()]);
    } else {
        $stmt = $pdo->prepare($sql . 'c.session_id = ? AND c.user_id IS NULL ORDER BY c.created_at DESC');
        $stmt->execute([session_id()]);
    }

    return $stmt->fetchAll();
}

function calculate_bag_totals(array $items): array
{
    $subtotal = 0.0;
    $itemCount = 0;

    foreach ($items as $item) {
        $qty = (int) $item['quantity'];
        $subtotal += ((float) $item['price']) * $qty;
        $itemCount += $qty;
    }

    $shipping = 0.0;
    if ($subtotal > 0 && $subtotal < FREE_INSURED_SHIPPING_THRESHOLD) {
        $shipping = STANDARD_INSURED_SHIPPING_FEE;
    }

    return [
        'item_count'    => $itemCount,
        'subtotal'      => $subtotal,
        'shipping'      => $shipping,
        'insurance_fee' => 0.00, // Complimentary transit insurance on all orders
        'total'         => $subtotal + $shipping,
        'free_shipping' => $subtotal >= FREE_INSURED_SHIPPING_THRESHOLD,
        'remaining_for_free' => max(0.0, FREE_INSURED_SHIPPING_THRESHOLD - $subtotal),
    ];
}

function get_size_options_for_category(string $category): array
{
    return match ($category) {
        'Rings', 'Bridal & Engagement' => RING_SIZES,
        'Bracelets'                    => BRACELET_SIZES,
        'Necklaces'                    => NECKLACE_SIZES,
        default                        => ['Standard Fit'],
    };
}

function order_status_label(string $status): string
{
    return ORDER_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function inquiry_status_label(string $status): string
{
    return INQUIRY_STATUSES[$status] ?? ucfirst($status);
}

function is_ajax_request(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}
