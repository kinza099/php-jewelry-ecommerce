<?php
/**
 * Admin Jewelry Inventory Management
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin('../login.php');

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_valid_csrf();
    $deleteId = (int) ($_POST['id'] ?? 0);
    if ($deleteId > 0) {
        $del = $pdo->prepare('DELETE FROM jewelry_items WHERE id = ?');
        $del->execute([$deleteId]);
        flash('info', 'Jewelry creation removed from the vault.');
    }
    redirect('inventory.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$params = [];
$whereSql = '';
if ($search !== '') {
    $whereSql = 'WHERE j.name LIKE ? OR j.sku LIKE ? OR j.metal_type LIKE ? OR j.gemstone LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}

$stmt = $pdo->prepare(
    "SELECT j.*, c.name AS collection_name
     FROM jewelry_items j
     INNER JOIN collections c ON c.id = j.collection_id
     {$whereSql}
     ORDER BY j.id DESC"
);
$stmt->execute($params);
$pieces = $stmt->fetchAll();

$adminPageTitle = 'Jewelry Vault Inventory';
$adminActiveNav = 'inventory';

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-panel">
  <div class="admin-toolbar">
    <form method="get" action="inventory.php" class="admin-search-form">
      <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search by name, SKU, metal, gemstone...">
      <button type="submit" class="btn btn-outline btn-sm">Filter</button>
      <?php if ($search !== ''): ?>
        <a href="inventory.php" class="btn btn-outline btn-sm">Clear</a>
      <?php endif; ?>
    </form>

    <a href="item_form.php" class="btn btn-primary btn-sm">
      <span class="material-symbols-outlined">add</span>
      <span>Add New Creation</span>
    </a>
  </div>

  <div class="table-responsive">
    <table class="luxury-table">
      <thead>
        <tr>
          <th>Creation</th>
          <th>Collection</th>
          <th>Metal &amp; Karat</th>
          <th>Gemstone</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pieces as $piece): ?>
          <tr>
            <td>
              <div class="table-piece-cell">
                <img src="<?= e($piece['image_url']) ?>" alt="<?= e($piece['name']) ?>">
                <div>
                  <strong><?= e($piece['name']) ?></strong>
                  <div><small class="muted">SKU <?= e($piece['sku']) ?> · <?= number_format((float) $piece['weight_grams'], 2) ?> g</small></div>
                </div>
              </div>
            </td>
            <td><?= e($piece['collection_name']) ?></td>
            <td>
              <span class="metal-badge"><?= e($piece['karat']) ?></span>
              <div class="mt-xs"><small><?= e($piece['metal_type']) ?></small></div>
            </td>
            <td><?= e($piece['gemstone']) ?></td>
            <td><strong><?= e(format_price($piece['price'])) ?></strong></td>
            <td>
              <span class="status-badge <?= (int) $piece['stock'] === 0 ? 'status-cancelled' : ((int) $piece['stock'] <= 3 ? 'status-pending' : 'status-delivered') ?>">
                <?= (int) $piece['stock'] ?> in vault
              </span>
            </td>
            <td>
              <div class="table-actions">
                <a href="item_form.php?id=<?= (int) $piece['id'] ?>" class="btn btn-outline btn-xs">Edit</a>
                <form method="post" action="inventory.php" onsubmit="return confirm('Remove this creation permanently from the catalog?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $piece['id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-xs">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
