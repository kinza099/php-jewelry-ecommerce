<?php
/**
 * Storefront Header
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$bagCount = isset($pdo) ? cart_count($pdo) : 0;
$wishCount = isset($pdo) ? wishlist_count($pdo) : 0;
$flashMessage = get_flash();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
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
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <!-- Top Luxury Announcement Bar -->
  <div class="announcement-bar">
    <div class="container announcement-inner">
      <span>Complimentary Insured Courier Delivery on Orders Over <?= e(format_price(FREE_INSURED_SHIPPING_THRESHOLD)) ?></span>
      <span class="announcement-sep">·</span>
      <a href="bespoke.php">Book a Private Atelier Consultation</a>
    </div>
  </div>

  <!-- Main Navigation -->
  <header class="site-header" id="siteHeader">
    <div class="container nav-container">
      <button type="button" class="icon-btn mobile-menu-toggle" id="mobileMenuToggle" aria-label="Open menu">
        <span class="material-symbols-outlined">menu</span>
      </button>

      <a href="index.php" class="brand-logo" aria-label="<?= e(APP_NAME) ?>">
        <span class="brand-wordmark">AURÉLIA</span>
        <span class="brand-sub">FINE JEWELRY</span>
      </a>

      <nav class="main-nav" aria-label="Primary Navigation">
        <a href="collections.php?collection=bridal-engagement" class="nav-link <?= $activeNav === 'bridal' ? 'active' : '' ?>">Bridal</a>
        <a href="collections.php?collection=rings" class="nav-link <?= $activeNav === 'rings' ? 'active' : '' ?>">Rings</a>
        <a href="collections.php?collection=necklaces" class="nav-link <?= $activeNav === 'necklaces' ? 'active' : '' ?>">Necklaces</a>
        <a href="collections.php?collection=earrings" class="nav-link <?= $activeNav === 'earrings' ? 'active' : '' ?>">Earrings</a>
        <a href="collections.php?collection=bracelets" class="nav-link <?= $activeNav === 'bracelets' ? 'active' : '' ?>">Bracelets</a>
        <a href="collections.php" class="nav-link <?= $activeNav === 'collections' ? 'active' : '' ?>">All Pieces</a>
        <a href="bespoke.php" class="nav-link <?= $activeNav === 'bespoke' ? 'active' : '' ?>">Bespoke</a>
      </nav>

      <div class="nav-actions">
        <button type="button" class="icon-btn" id="searchToggle" aria-label="Search pieces" title="Search">
          <span class="material-symbols-outlined">search</span>
        </button>

        <button type="button" class="icon-btn theme-toggle" id="themeToggle" aria-label="Toggle Light and Dark Mode" title="Toggle Theme">
          <span class="material-symbols-outlined theme-icon-light">light_mode</span>
          <span class="material-symbols-outlined theme-icon-dark">dark_mode</span>
        </button>

        <a href="wishlist.php" class="icon-btn badge-anchor" aria-label="Wishlist" title="Wishlist">
          <span class="material-symbols-outlined">favorite</span>
          <span class="nav-badge <?= $wishCount > 0 ? '' : 'is-hidden' ?>" id="wishlistBadge"><?= $wishCount ?></span>
        </a>

        <a href="bag.php" class="icon-btn badge-anchor" aria-label="Shopping Bag" title="Shopping Bag">
          <span class="material-symbols-outlined">shopping_bag</span>
          <span class="nav-badge <?= $bagCount > 0 ? '' : 'is-hidden' ?>" id="bagBadge"><?= $bagCount ?></span>
        </a>

        <?php if (is_logged_in()): ?>
          <a href="account.php" class="icon-btn" aria-label="My Account" title="My Account (<?= e(current_user()['full_name']) ?>)">
            <span class="material-symbols-outlined">person</span>
          </a>
          <?php if (is_admin()): ?>
            <a href="admin/index.php" class="nav-admin-pill" title="Atelier Admin Suite">
              <span class="material-symbols-outlined">diamond</span>
              <span>Atelier</span>
            </a>
          <?php endif; ?>
        <?php else: ?>
          <a href="login.php" class="icon-btn" aria-label="Sign In" title="Sign In">
            <span class="material-symbols-outlined">person</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Mobile Drawer -->
  <div class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
    <div class="mobile-drawer-panel">
      <div class="mobile-drawer-head">
        <span class="brand-wordmark">AURÉLIA</span>
        <button type="button" class="icon-btn" id="mobileMenuClose" aria-label="Close menu">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <nav class="mobile-nav-links">
        <a href="collections.php">All Creations</a>
        <a href="collections.php?collection=bridal-engagement">Bridal &amp; Engagement</a>
        <a href="collections.php?collection=rings">Rings</a>
        <a href="collections.php?collection=necklaces">Necklaces</a>
        <a href="collections.php?collection=earrings">Earrings</a>
        <a href="collections.php?collection=bracelets">Bracelets</a>
        <a href="bespoke.php">Bespoke Atelier</a>
        <hr>
        <a href="wishlist.php">Wishlist (<?= $wishCount ?>)</a>
        <a href="bag.php">Shopping Bag (<?= $bagCount ?>)</a>
        <?php if (is_logged_in()): ?>
          <a href="account.php">Client Account</a>
          <?php if (is_admin()): ?>
            <a href="admin/index.php">Atelier Admin Suite</a>
          <?php endif; ?>
          <a href="logout.php">Sign Out</a>
        <?php else: ?>
          <a href="login.php">Sign In</a>
          <a href="register.php">Create Account</a>
        <?php endif; ?>
      </nav>
    </div>
  </div>

  <!-- Search Overlay -->
  <div class="search-overlay" id="searchOverlay" aria-hidden="true">
    <div class="search-overlay-inner container">
      <div class="search-overlay-top">
        <span class="eyebrow">Search the Collection</span>
        <button type="button" class="icon-btn" id="searchClose" aria-label="Close search">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <form action="collections.php" method="get" class="search-overlay-form">
        <span class="material-symbols-outlined search-icon-lg">search</span>
        <input type="text" name="q" id="searchOverlayInput" placeholder="Search by piece, gemstone, metal, or SKU..." autocomplete="off">
        <button type="submit" class="btn btn-primary">Explore</button>
      </form>
      <div class="search-suggestions">
        <span>Popular Searches:</span>
        <a href="collections.php?gemstone=Diamond">Diamond</a>
        <a href="collections.php?gemstone=Emerald">Colombian Emerald</a>
        <a href="collections.php?metal=Platinum">950 Platinum</a>
        <a href="collections.php?collection=bridal-engagement">Solitaire Rings</a>
        <a href="collections.php?gemstone=Pearl">South Sea Pearl</a>
      </div>
    </div>
  </div>

  <?php if ($flashMessage): ?>
    <div class="container flash-wrap">
      <div class="alert alert-<?= e($flashMessage['type']) ?>" role="alert">
        <span class="material-symbols-outlined">
          <?= $flashMessage['type'] === 'success' ? 'verified' : ($flashMessage['type'] === 'error' ? 'error' : 'info') ?>
        </span>
        <span><?= e($flashMessage['message']) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <main class="site-main">
