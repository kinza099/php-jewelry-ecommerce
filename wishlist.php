<?php
/**
 * Client Wishlist Page
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

require_login('login.php');

$stmt = $pdo->prepare(
    'SELECT w.id AS wishlist_id, w.created_at AS saved_at, j.*, c.name AS collection_name
     FROM wishlist w
     INNER JOIN jewelry_items j ON j.id = w.jewelry_id
     INNER JOIN collections c ON c.id = j.collection_id
     WHERE w.user_id = ?
     ORDER BY w.created_at DESC'
);
$stmt->execute([current_user_id()]);
$items = $stmt->fetchAll();

$pageTitle = 'Saved Wishlist';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Personal Curation</span>
    <h1>Your Saved Wishlist</h1>
    <p class="page-banner-desc">Keep your favored Aurélia creations close at hand or move them directly to your shopping bag.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (empty($items)): ?>
      <div class="empty-state-box">
        <span class="material-symbols-outlined empty-icon">favorite</span>
        <h3>Your Wishlist Is Currently Empty</h3>
        <p>Tap the heart icon on any ring, necklace, bracelet, or earring to curate your personal collection.</p>
        <div class="empty-actions">
          <a href="collections.php" class="btn btn-primary">Explore the Collection</a>
        </div>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($items as $item): ?>
          <article class="product-card">
            <div class="product-media">
              <a href="jewelry.php?slug=<?= e($item['slug']) ?>" class="product-image-link">
                <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
              </a>
              <div class="product-badges">
                <span class="metal-badge"><?= e($item['karat']) ?></span>
              </div>
              <form action="wishlist_action.php" method="post" class="inline-remove-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="jewelry_id" value="<?= (int) $item['id'] ?>">
                <button type="submit" class="wishlist-heart-btn is-saved" title="Remove from Wishlist" aria-label="Remove from Wishlist">
                  <span class="material-symbols-outlined">close</span>
                </button>
              </form>
            </div>

            <div class="product-info">
              <div class="product-meta-row">
                <span><?= e($item['metal_type']) ?></span>
                <span>·</span>
                <span><?= e($item['gemstone']) ?></span>
              </div>
              <h3 class="product-title">
                <a href="jewelry.php?slug=<?= e($item['slug']) ?>"><?= e($item['name']) ?></a>
              </h3>
              <div class="product-bottom">
                <span class="product-price"><?= e(format_price($item['price'])) ?></span>
              </div>
              <div class="wishlist-card-actions">
                <?php if ((int) $item['stock'] > 0): ?>
                  <form action="wishlist_action.php" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="move_to_bag">
                    <input type="hidden" name="jewelry_id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                      <span class="material-symbols-outlined">shopping_bag</span>
                      <span>Move to Bag</span>
                    </button>
                  </form>
                <?php else: ?>
                  <span class="stock-pill stock-out">Currently Reserved</span>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
