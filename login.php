<?php
/**
 * Client & Atelier Sign In
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'account.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user($user, $pdo);
            flash('success', 'Welcome back, ' . $user['full_name'] . '.');

            $intended = $_SESSION['intended_url'] ?? '';
            unset($_SESSION['intended_url']);

            if ($intended !== '' && str_starts_with($intended, '/')) {
                redirect($intended);
            }
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'account.php');
        }

        $error = 'The email or password you entered does not match our records.';
    }
}

$pageTitle = 'Client Sign In';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
  <div class="container container-xs">
    <div class="auth-card">
      <div class="auth-card-head">
        <span class="eyebrow">Maison Access</span>
        <h1>Client Sign In</h1>
        <p>Access your saved wishlist, acquisition history, and private atelier profile.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error mb-2">
          <span class="material-symbols-outlined">error</span>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="loginEmail">Email Address</label>
          <input type="email" id="loginEmail" name="email" required autofocus value="<?= e($email) ?>" placeholder="claire.vance@example.com">
        </div>

        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" required placeholder="••••••••">
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-1">
          <span>Sign In</span>
          <span class="material-symbols-outlined">arrow_forward</span>
        </button>
      </form>

      <div class="auth-demo-box">
        <strong>Demo Credentials</strong>
        <div><span>Client:</span> <code>claire.vance@example.com</code> / <code>password</code></div>
        <div><span>Atelier Admin:</span> <code>atelier@aureliajewelry.com</code> / <code>password</code></div>
      </div>

      <p class="auth-footer-link">
        New to Aurélia? <a href="register.php">Create a Client Account</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
