<?php
/**
 * Admin Executive Dashboard
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin('../login.php');

$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalOrders  = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalPieces  = (int) $pdo->query('SELECT COUNT(*) FROM jewelry_items')->fetchColumn();
$openInquiries = (int) $pdo->query("SELECT COUNT(*) FROM custom_inquiries WHERE status IN ('new', 'reviewed')")->fetchColumn();

$recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();
$lowStockPieces = $pdo->query('SELECT id, name, sku, metal_type, stock, price FROM jewelry_items WHERE stock <= 4 ORDER BY stock ASC, id ASC LIMIT 6')->fetchAll();

$adminPageTitle = 'Executive Overview';
$adminActiveNav = 'dashboard';

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-icon"><span class="material-symbols-outlined">payments</span></div>
    <div>
      <span class="kpi-label">Total Revenue</span>
      <strong class="kpi-value"><?= e(format_price($totalRevenue)) ?></strong>
    </div>
  </div>

  <div class="kpi-card">
    <div class="kpi-icon"><span class="material-symbols-outlined">local_shipping</span></div>
    <div>
      <span class="kpi-label">Orders Placed</span>
      <strong class="kpi-value"><?= $totalOrders ?></strong>
    </div>
  </div>

  <div class="kpi-card">
    <div class="kpi-icon"><span class="material-symbols-outlined">diamond</span></div>
    <div>
      <span class="kpi-label">Vault Creations</span>
      <strong class="kpi-value"><?= $totalPieces ?></strong>
    </div>
  </div>

  <div class="kpi-card">
    <div class="kpi-icon"><span class="material-symbols-outlined">design_services</span></div>
    <div>
      <span class="kpi-label">Active Bespoke Inquiries</span>
      <strong class="kpi-value"><?= $openInquiries ?></strong>
    </div>
  </div>
</div>

<div class="admin-two-col">
  <div class="admin-panel">
    <div class="card-head-inline">
      <h3>Recent Client Orders</h3>
      <a href="orders.php" class="table-link">Manage All</a>
    </div>
    <?php if (empty($recentOrders)): ?>
      <p class="muted">No orders recorded yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="luxury-table">
          <thead>
            <tr>
              <th>Dossier</th>
              <th>Client</th>
              <th>Status</th>
              <th>Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): ?>
              <tr>
                <td><strong><?= e($ord['order_number']) ?></strong></td>
                <td>
                  <div><?= e($ord['customer_name']) ?></div>
                  <small class="muted"><?= e(date('M j, Y', strtotime($ord['created_at']))) ?></small>
                </td>
                <td><span class="status-badge status-<?= e($ord['status']) ?>"><?= e(order_status_label($ord['status'])) ?></span></td>
                <td><strong><?= e(format_price($ord['total_amount'])) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="admin-panel">
    <div class="card-head-inline">
      <h3>Low Vault Inventory Alerts</h3>
      <a href="inventory.php" class="table-link">Open Vault</a>
    </div>
    <?php if (empty($lowStockPieces)): ?>
      <p class="muted">All creations are well-stocked in the vault.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="luxury-table">
          <thead>
            <tr>
              <th>Piece</th>
              <th>Metal</th>
              <th>Stock</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lowStockPieces as $item): ?>
              <tr>
                <td>
                  <strong><?= e($item['name']) ?></strong>
                  <div><small class="muted"><?= e($item['sku']) ?></small></div>
                </td>
                <td><?= e($item['metal_type']) ?></td>
                <td>
                  <span class="status-badge <?= (int) $item['stock'] === 0 ? 'status-cancelled' : 'status-pending' ?>">
                    <?= (int) $item['stock'] ?> left
                  </span>
                </td>
                <td><a href="item_form.php?id=<?= (int) $item['id'] ?>" class="table-link">Edit</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
