<?php
/**
 * Luxury Order Confirmation Receipt
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$orderNumber = trim((string) ($_GET['order'] ?? $_SESSION['last_order_number'] ?? ''));

if ($orderNumber === '') {
    redirect('index.php');
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order dossier could not be located.');
    redirect('index.php');
}

// Authorization check: allow owner, admin, or current session that just placed the order
$isSessionOrder = (($_SESSION['last_order_number'] ?? '') === $order['order_number']);
$isOwner = is_logged_in() && $order['user_id'] !== null && (int) $order['user_id'] === current_user_id();
if (!$isSessionOrder && !$isOwner && !is_admin()) {
    flash('error', 'Please sign in to view this order dossier.');
    redirect('login.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemsStmt->execute([(int) $order['id']]);
$orderItems = $itemsStmt->fetchAll();

$paymentLabel = match ($order['payment_method']) {
    'wire_transfer'  => 'Bank Wire Transfer',
    'private_client' => 'Private Client Account',
    default          => 'Credit / Private Debit Card',
};

$pageTitle = 'Order Dossier ' . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container container-narrow">
    <div class="receipt-card">
      <div class="receipt-header">
        <span class="receipt-seal">
          <span class="material-symbols-outlined">verified</span>
        </span>
        <span class="eyebrow">Acquisition Confirmed</span>
        <h1>Thank You, <?= e($order['customer_name']) ?></h1>
        <p>Your Aurélia creation dossier has been registered with our master jewelers. A confirmation copy has been prepared for <strong><?= e($order['customer_email']) ?></strong>.</p>
      </div>

      <div class="receipt-meta-grid">
        <div>
          <span class="meta-label">Order Dossier</span>
          <strong><?= e($order['order_number']) ?></strong>
        </div>
        <div>
          <span class="meta-label">Date Placed</span>
          <strong><?= e(date('F j, Y', strtotime($order['created_at']))) ?></strong>
        </div>
        <div>
          <span class="meta-label">Atelier Status</span>
          <span class="status-badge status-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
        </div>
        <div>
          <span class="meta-label">Settlement</span>
          <strong><?= e($paymentLabel) ?></strong>
        </div>
      </div>

      <div class="receipt-section">
        <h3>Acquired Creations</h3>
        <div class="receipt-items">
          <?php foreach ($orderItems as $item): ?>
            <div class="receipt-item-row">
              <div>
                <strong><?= e($item['item_name']) ?></strong>
                <div class="receipt-item-sub">
                  SKU <?= e($item['item_sku']) ?> · <?= e($item['metal_type']) ?> · Size <?= e($item['selected_size']) ?> · Qty <?= (int) $item['quantity'] ?>
                </div>
                <?php if (!empty($item['engraving_note'])): ?>
                  <div class="receipt-item-sub">Hand Engraving: "<?= e($item['engraving_note']) ?>"</div>
                <?php endif; ?>
              </div>
              <strong><?= e(format_price($item['line_total'])) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="receipt-two-col">
        <div>
          <h4>Insured Delivery Destination</h4>
          <p>
            <?= e($order['customer_name']) ?><br>
            <?= e($order['shipping_address']) ?><br>
            <?= e($order['shipping_city']) ?>, <?= e($order['shipping_postal']) ?><br>
            <?= e($order['shipping_country']) ?><br>
            <?= e($order['customer_phone']) ?>
          </p>
          <?php if (!empty($order['gift_message'])): ?>
            <h4 class="mt-1">Gift Stationery Note</h4>
            <p class="gift-quote">"<?= e($order['gift_message']) ?>"</p>
          <?php endif; ?>
        </div>

        <div class="receipt-totals">
          <div class="summary-row">
            <span>Subtotal</span>
            <span><?= e(format_price($order['subtotal'])) ?></span>
          </div>
          <div class="summary-row">
            <span>Insured Armored Courier</span>
            <span><?= (float) $order['shipping_cost'] == 0.0 ? 'Complimentary' : e(format_price($order['shipping_cost'])) ?></span>
          </div>
          <div class="summary-row">
            <span>Transit Insurance</span>
            <span>Complimentary</span>
          </div>
          <div class="summary-total">
            <span>Total Settled</span>
            <strong><?= e(format_price($order['total_amount'])) ?></strong>
          </div>
        </div>
      </div>

      <div class="receipt-actions">
        <button type="button" class="btn btn-outline" onclick="window.print()">
          <span class="material-symbols-outlined">print</span>
          <span>Print Dossier</span>
        </button>
        <?php if (is_logged_in()): ?>
          <a href="account.php" class="btn btn-outline">View Order History</a>
        <?php endif; ?>
        <a href="collections.php" class="btn btn-primary">Return to Boutique</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
