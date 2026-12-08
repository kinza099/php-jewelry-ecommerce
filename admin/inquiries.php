<?php
/**
 * Admin Bespoke Consultation Inquiries
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_inquiry') {
    require_valid_csrf();
    $inquiryId = (int) ($_POST['inquiry_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');

    if ($inquiryId > 0 && array_key_exists($newStatus, INQUIRY_STATUSES)) {
        $upd = $pdo->prepare('UPDATE custom_inquiries SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $inquiryId]);
        flash('success', 'Consultation inquiry status updated.');
    }
    redirect('inquiries.php');
}

$inquiries = $pdo->query('SELECT * FROM custom_inquiries ORDER BY FIELD(status, "new", "reviewed", "scheduled", "completed"), created_at DESC')->fetchAll();

$adminPageTitle = 'Bespoke Consultations';
$adminActiveNav = 'inquiries';

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-panel">
  <?php if (empty($inquiries)): ?>
    <p class="muted">No bespoke consultation inquiries have been submitted yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="luxury-table">
        <thead>
          <tr>
            <th>Client</th>
            <th>Commission Brief</th>
            <th>Preferences &amp; Budget</th>
            <th>Requested Date</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($inquiries as $inq): ?>
            <tr>
              <td>
                <strong><?= e($inq['full_name']) ?></strong>
                <div><small class="muted"><?= e($inq['email']) ?></small></div>
                <?php if (!empty($inq['phone'])): ?>
                  <div><small class="muted"><?= e($inq['phone']) ?></small></div>
                <?php endif; ?>
              </td>
              <td class="inquiry-notes-cell">
                <strong><?= e($inq['inquiry_type']) ?></strong>
                <p><?= e($inq['notes']) ?></p>
              </td>
              <td>
                <div><small><strong>Metal:</strong> <?= e($inq['preferred_metal'] ?: 'Flexible') ?></small></div>
                <div><small><strong>Stone:</strong> <?= e($inq['preferred_gemstone'] ?: 'Flexible') ?></small></div>
                <div><small><strong>Budget:</strong> <?= e($inq['budget_range'] ?: 'Undisclosed') ?></small></div>
              </td>
              <td>
                <?= $inq['preferred_date'] ? e(date('M j, Y', strtotime($inq['preferred_date']))) : '<span class="muted">Flexible</span>' ?>
              </td>
              <td>
                <form method="post" action="inquiries.php" class="inline-status-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_inquiry">
                  <input type="hidden" name="inquiry_id" value="<?= (int) $inq['id'] ?>">
                  <select name="status" aria-label="Inquiry status">
                    <?php foreach (INQUIRY_STATUSES as $key => $label): ?>
                      <option value="<?= e($key) ?>" <?= $inq['status'] === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-xs">Save</button>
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
