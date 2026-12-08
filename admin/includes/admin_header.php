<?php
/**
 * Admin Control Panel Header
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

$adminPageTitle = $adminPageTitle ?? 'Atelier Dashboard';
$adminActiveNav = $adminActiveNav ?? 'dashboard';
$flashMessage   = get_flash();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($adminPageTitle) ?> — <?= e(APP_NAME) ?> Atelier</title>
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('aurelia_theme');
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var theme = saved || (prefersDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">
  <div class="admin-shell">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
      <div class="admin-brand">
        <a href="index.php" class="brand-logo">
          <span class="brand-wordmark">AURÉLIA</span>
          <span class="brand-sub">ATELIER SUITE</span>
        </a>
      </div>

      <nav class="admin-nav" aria-label="Admin Navigation">
        <a href="index.php" class="admin-nav-link <?= $adminActiveNav === 'dashboard' ? 'active' : '' ?>">
          <span class="material-symbols-outlined">dashboard</span>
          <span>Overview</span>
        </a>
        <a href="inventory.php" class="admin-nav-link <?= $adminActiveNav === 'inventory' ? 'active' : '' ?>">
          <span class="material-symbols-outlined">diamond</span>
          <span>Jewelry Vault</span>
        </a>
        <a href="item_form.php" class="admin-nav-link <?= $adminActiveNav === 'item_form' ? 'active' : '' ?>">
          <span class="material-symbols-outlined">add_circle</span>
          <span>Add Creation</span>
        </a>
        <a href="orders.php" class="admin-nav-link <?= $adminActiveNav === 'orders' ? 'active' : '' ?>">
          <span class="material-symbols-outlined">local_shipping</span>
          <span>Orders</span>
        </a>
        <a href="inquiries.php" class="admin-nav-link <?= $adminActiveNav === 'inquiries' ? 'active' : '' ?>">
          <span class="material-symbols-outlined">design_services</span>
          <span>Bespoke Inquiries</span>
        </a>
      </nav>

      <div class="admin-sidebar-foot">
        <a href="../index.php" class="admin-nav-link">
          <span class="material-symbols-outlined">storefront</span>
          <span>View Boutique</span>
        </a>
        <a href="../logout.php" class="admin-nav-link">
          <span class="material-symbols-outlined">logout</span>
          <span>Sign Out</span>
        </a>
      </div>
    </aside>

    <!-- Admin Main Content -->
    <div class="admin-main">
      <header class="admin-topbar">
        <div>
          <span class="eyebrow">Atelier Administration</span>
          <h1 class="admin-page-title"><?= e($adminPageTitle) ?></h1>
        </div>
        <div class="admin-topbar-actions">
          <button type="button" class="icon-btn theme-toggle" id="themeToggle" aria-label="Toggle Light and Dark Mode" title="Toggle Theme">
            <span class="material-symbols-outlined theme-icon-light">light_mode</span>
            <span class="material-symbols-outlined theme-icon-dark">dark_mode</span>
          </button>
          <div class="admin-user-chip">
            <span class="material-symbols-outlined">verified_user</span>
            <span><?= e(current_user()['full_name'] ?? 'Administrator') ?></span>
          </div>
        </div>
      </header>

      <div class="admin-content">
        <?php if ($flashMessage): ?>
          <div class="alert alert-<?= e($flashMessage['type']) ?> mb-2" role="alert">
            <span class="material-symbols-outlined">
              <?= $flashMessage['type'] === 'success' ? 'verified' : ($flashMessage['type'] === 'error' ? 'error' : 'info') ?>
            </span>
            <span><?= e($flashMessage['message']) ?></span>
          </div>
        <?php endif; ?>
