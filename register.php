<?php
/**
 * Client Registration
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

if (is_logged_in()) {
    redirect('account.php');
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $phone    = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($fullName) < 2) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';
    if ($password !== $confirm) $errors[] = 'Password confirmation does not match.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)'
            );
            $ins->execute([$fullName, $email, $hash, $phone !== '' ? $phone : null, 'customer']);
            $userId = (int) $pdo->lastInsertId();

            login_user([
                'id'        => $userId,
                'full_name' => $fullName,
                'email'     => $email,
                'role'      => 'customer',
            ], $pdo);

            flash('success', 'Welcome to Aurélia Fine Jewelry, ' . $fullName . '.');
            redirect('account.php');
        }
    }
}

$pageTitle = 'Create Client Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
  <div class="container container-xs">
    <div class="auth-card">
      <div class="auth-card-head">
        <span class="eyebrow">Private Membership</span>
        <h1>Create Your Account</h1>
        <p>Curate your wishlist, store insured delivery preferences, and track atelier commissions.</p>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error mb-2">
          <span class="material-symbols-outlined">error</span>
          <div>
            <?php foreach ($errors as $err): ?>
              <div><?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" action="register.php">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="regName">Full Name *</label>
          <input type="text" id="regName" name="full_name" required value="<?= e($fullName) ?>">
        </div>

        <div class="form-group">
          <label for="regEmail">Email Address *</label>
          <input type="email" id="regEmail" name="email" required value="<?= e($email) ?>">
        </div>

        <div class="form-group">
          <label for="regPhone">Telephone <span class="muted">(Optional)</span></label>
          <input type="tel" id="regPhone" name="phone" value="<?= e($phone) ?>" placeholder="+1 (212) 555-0190">
        </div>

        <div class="form-group">
          <label for="regPassword">Password * <span class="muted">(Min. 8 characters)</span></label>
          <input type="password" id="regPassword" name="password" required minlength="8">
        </div>

        <div class="form-group">
          <label for="regConfirm">Confirm Password *</label>
          <input type="password" id="regConfirm" name="password_confirm" required minlength="8">
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-1">
          <span>Create Client Profile</span>
          <span class="material-symbols-outlined">arrow_forward</span>
        </button>
      </form>

      <p class="auth-footer-link">
        Already registered? <a href="login.php">Sign In</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
