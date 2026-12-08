<?php
/**
 * Admin Order Fulfillment Management
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    require_valid_csrf();
    $orderId   = (int) ($_POST['order_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');

    if ($orderId > 0 && array_key_exists($newStatus, ORDER_STATUSES)) {
        $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $orderId]);
        flash('success', 'Order status updated to "' . order_status_label($newStatus) . '".');
    }
    redirect('orders.php');
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
if ($statusFilter !== '' && array_key_exists($statusFilter, ORDER_STATUSES)) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC');
    $stmt->execute([$statusFilter]);
} else {
    $statusFilter = '';
    $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
}
$orders = $stmt->fetchAll();

// Fetch items grouped by order_id
$orderItemsMap = [];
if (!empty($orders)) {
    $ids = array_map(static fn($o) => (int) $o['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC");
    $iStmt->execute($ids);
    foreach ($iStmt->fetchAll() as $row) {
        $orderItemsMap[(int) $row['order_id']][] = $row;
    }
}

$adminPageTitle = 'Order Fulfillment';
$adminActiveNav = 'orders';

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-panel">
  <div class="status-filter-pills mb-2">
    <a href="orders.php" class="filter-pill <?= $statusFilter === '' ? 'active' : '' ?>">All Orders</a>
    <?php foreach (ORDER_STATUSES as $key => $label): ?>
      <a href="orders.php?status=<?= e($key) ?>" class="filter-pill <?= $statusFilter === $key ? 'active' : '' ?>">
        <?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($orders)): ?>
    <p class="muted">No orders match this status filter.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="luxury-table">
        <thead>
          <tr>
            <th>Dossier &amp; Client</th>
            <th>Creations &amp; Engraving</th>
            <th>Delivery Destination</th>
            <th>Total</th>
            <th>Fulfillment Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $ord): ?>
            <tr>
              <td>
                <strong><?= e($ord['order_number']) ?></strong>
                <div><?= e($ord['customer_name']) ?></div>
                <small class="muted"><?= e($ord['customer_email']) ?></small><br>
                <small class="muted"><?= e(date('M j, Y · g:i A', strtotime($ord['created_at']))) ?></small>
              </td>
              <td>
                <?php foreach ($orderItemsMap[(int) $ord['id']] ?? [] as $li): ?>
                  <div class="order-line-mini">
                    <strong><?= e($li['item_name']) ?></strong> × <?= (int) $li['quantity'] ?>
                    <div><small class="muted">Size: <?= e($li['selected_size']) ?> · <?= e($li['metal_type']) ?></small></div>
                    <?php if (!empty($li['engraving_note'])): ?>
                      <div><small class="gold-text">Engraving: "<?= e($li['engraving_note']) ?>"</small></div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </td>
              <td>
                <small>
                  <?= e($ord['shipping_address']) ?><br>
                  <?= e($ord['shipping_city']) ?>, <?= e($ord['shipping_postal']) ?><br>
                  <?= e($ord['shipping_country']) ?>
                </small>
              </td>
              <td><strong><?= e(format_price($ord['total_amount'])) ?></strong></td>
              <td>
                <form method="post" action="orders.php" class="inline-status-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
                  <select name="status" aria-label="Order status">
                    <?php foreach (ORDER_STATUSES as $key => $label): ?>
                      <option value="<?= e($key) ?>" <?= $ord['status'] === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-xs">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
