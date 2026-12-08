<?php
/**
 * Client Account Dashboard (Profile, Order History, Wishlist Shortcut)
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

require_login('login.php');

$userId = current_user_id();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    require_valid_csrf();

    $fullName   = trim((string) ($_POST['full_name'] ?? ''));
    $phone      = trim((string) ($_POST['phone'] ?? ''));
    $address    = trim((string) ($_POST['address'] ?? ''));
    $city       = trim((string) ($_POST['city'] ?? ''));
    $postalCode = trim((string) ($_POST['postal_code'] ?? ''));
    $country    = trim((string) ($_POST['country'] ?? 'United States'));

    if (mb_strlen($fullName) < 2) {
        flash('error', 'Full name cannot be empty.');
    } else {
        $upd = $pdo->prepare(
            'UPDATE users SET full_name = ?, phone = ?, address = ?, city = ?, postal_code = ?, country = ? WHERE id = ?'
        );
        $upd->execute([
            $fullName,
            $phone !== '' ? $phone : null,
            $address !== '' ? $address : null,
            $city !== '' ? $city : null,
            $postalCode !== '' ? $postalCode : null,
            $country !== '' ? $country : 'United States',
            $userId,
        ]);
        $_SESSION['user']['full_name'] = $fullName;
        flash('success', 'Your client profile and delivery details have been updated.');
    }
    redirect('account.php');
}

$uStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$uStmt->execute([$userId]);
$user = $uStmt->fetch();

$oStmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$oStmt->execute([$userId]);
$orders = $oStmt->fetchAll();

$iStmt = $pdo->prepare('SELECT * FROM custom_inquiries WHERE user_id = ? ORDER BY created_at DESC');
$iStmt->execute([$userId]);
$inquiries = $iStmt->fetchAll();

$savedCount = wishlist_count($pdo);

$pageTitle = 'Client Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container account-banner-inner">
    <div>
      <span class="eyebrow">Private Client Suite</span>
      <h1>Welcome, <?= e($user['full_name']) ?></h1>
      <p class="page-banner-desc">Manage your insured delivery profile, inspect order dossiers, and revisit saved creations.</p>
    </div>
    <div class="account-banner-actions">
      <a href="wishlist.php" class="btn btn-outline">
        <span class="material-symbols-outlined">favorite</span>
        <span>Wishlist (<?= $savedCount ?>)</span>
      </a>
      <?php if (is_admin()): ?>
        <a href="admin/index.php" class="btn btn-primary">
          <span class="material-symbols-outlined">diamond</span>
          <span>Atelier Admin</span>
        </a>
      <?php endif; ?>
      <a href="logout.php" class="btn btn-outline">
        <span class="material-symbols-outlined">logout</span>
        <span>Sign Out</span>
      </a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container account-grid">
    <!-- Left: Profile Form -->
    <div class="account-card">
      <h3>Client Profile &amp; Delivery Address</h3>
      <p class="form-intro">Saved details pre-fill your insured checkout experience.</p>

      <form method="post" action="account.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="form-group">
          <label for="accName">Full Name</label>
          <input type="text" id="accName" name="full_name" required value="<?= e($user['full_name']) ?>">
        </div>

        <div class="form-group">
          <label for="accEmail">Email Address</label>
          <input type="email" id="accEmail" value="<?= e($user['email']) ?>" disabled>
        </div>

        <div class="form-group">
          <label for="accPhone">Telephone</label>
          <input type="tel" id="accPhone" name="phone" value="<?= e($user['phone']) ?>">
        </div>

        <div class="form-group">
          <label for="accAddress">Street Address</label>
          <input type="text" id="accAddress" name="address" value="<?= e($user['address']) ?>">
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="accCity">City</label>
            <input type="text" id="accCity" name="city" value="<?= e($user['city']) ?>">
          </div>
          <div class="form-group">
            <label for="accPostal">Postal Code</label>
            <input type="text" id="accPostal" name="postal_code" value="<?= e($user['postal_code']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="accCountry">Country</label>
          <input type="text" id="accCountry" name="country" value="<?= e($user['country']) ?>">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Save Profile Changes</button>
      </form>
    </div>

    <!-- Right: Order History & Bespoke Inquiries -->
    <div class="account-right-col">
      <div class="account-card">
        <div class="card-head-inline">
          <h3>Acquisition History</h3>
          <span class="muted"><?= count($orders) ?> dossier<?= count($orders) === 1 ? '' : 's' ?></span>
        </div>

        <?php if (empty($orders)): ?>
          <p class="muted">You have not placed any orders yet. <a href="collections.php">Explore our collection</a>.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="luxury-table">
              <thead>
                <tr>
                  <th>Dossier</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Total</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $ord): ?>
                  <tr>
                    <td><strong><?= e($ord['order_number']) ?></strong></td>
                    <td><?= e(date('M j, Y', strtotime($ord['created_at']))) ?></td>
                    <td><span class="status-badge status-<?= e($ord['status']) ?>"><?= e(order_status_label($ord['status'])) ?></span></td>
                    <td><?= e(format_price($ord['total_amount'])) ?></td>
                    <td><a href="order_confirmation.php?order=<?= e($ord['order_number']) ?>" class="table-link">View Dossier</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="account-card mt-2">
        <div class="card-head-inline">
          <h3>Bespoke Atelier Inquiries</h3>
          <a href="bespoke.php" class="table-link">New Request</a>
        </div>

        <?php if (empty($inquiries)): ?>
          <p class="muted">No custom jewelry inquiries submitted yet.</p>
        <?php else: ?>
          <div class="inquiry-mini-list">
            <?php foreach ($inquiries as $inq): ?>
              <div class="inquiry-mini-row">
                <div>
                  <strong><?= e($inq['inquiry_type']) ?></strong>
                  <p class="muted"><?= e($inq['preferred_metal'] ?: 'Flexible Metal') ?> · <?= e($inq['preferred_gemstone'] ?: 'Flexible Stone') ?> · <?= e(date('M j, Y', strtotime($inq['created_at']))) ?></p>
                </div>
                <span class="status-badge status-<?= e($inq['status']) ?>"><?= e(inquiry_status_label($inq['status'])) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
