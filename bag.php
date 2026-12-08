<?php
/**
 * Shopping Bag Page
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$items  = fetch_cart_items($pdo);
$totals = calculate_bag_totals($items);

$pageTitle = 'Shopping Bag';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Your Selection</span>
    <h1>Shopping Bag</h1>
    <p class="page-banner-desc">Every Aurélia creation is inspected by our master gemologists prior to armored insured dispatch.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (empty($items)): ?>
      <div class="empty-state-box">
        <span class="material-symbols-outlined empty-icon">shopping_bag</span>
        <h3>Your Shopping Bag Is Empty</h3>
        <p>Discover our curated rings, necklaces, earrings, bracelets, and bridal solitaires.</p>
        <div class="empty-actions">
          <a href="collections.php" class="btn btn-primary">Explore the Collection</a>
          <?php if (is_logged_in()): ?>
            <a href="wishlist.php" class="btn btn-outline">View Wishlist</a>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="bag-layout">
        <!-- Bag Items List -->
        <div class="bag-items-column">
          <?php if (!$totals['free_shipping']): ?>
            <div class="shipping-progress-bar">
              <span class="material-symbols-outlined">local_shipping</span>
              <span>Add <strong><?= e(format_price($totals['remaining_for_free'])) ?></strong> more to enjoy complimentary insured courier delivery.</span>
            </div>
          <?php else: ?>
            <div class="shipping-progress-bar is-qualified">
              <span class="material-symbols-outlined">verified</span>
              <span>Your selection qualifies for <strong>Complimentary Armored Insured Courier Delivery</strong>.</span>
            </div>
          <?php endif; ?>

          <div class="bag-list">
            <?php foreach ($items as $item): ?>
              <?php $lineTotal = ((float) $item['price']) * ((int) $item['quantity']); ?>
              <article class="bag-item-card">
                <a href="jewelry.php?slug=<?= e($item['slug']) ?>" class="bag-item-thumb">
                  <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>">
                </a>

                <div class="bag-item-details">
                  <div class="bag-item-head">
                    <div>
                      <span class="bag-item-meta"><?= e($item['metal_type']) ?> · <?= e($item['karat']) ?> · <?= e($item['gemstone']) ?></span>
                      <h3><a href="jewelry.php?slug=<?= e($item['slug']) ?>"><?= e($item['name']) ?></a></h3>
                    </div>
                    <span class="bag-item-price"><?= e(format_price($lineTotal)) ?></span>
                  </div>

                  <div class="bag-item-specs">
                    <span><strong>Size:</strong> <?= e($item['selected_size']) ?></span>
                    <span><strong>SKU:</strong> <?= e($item['sku']) ?></span>
                    <?php if ((int) $item['gift_box'] === 1): ?>
                      <span class="spec-pill"><span class="material-symbols-outlined">redeem</span> Signature Ivory Coffret</span>
                    <?php endif; ?>
                    <?php if (!empty($item['engraving_note'])): ?>
                      <span class="spec-pill"><span class="material-symbols-outlined">history_edu</span> Engraving: "<?= e($item['engraving_note']) ?>"</span>
                    <?php endif; ?>
                  </div>

                  <div class="bag-item-controls">
                    <form action="bag_action.php" method="post" class="qty-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="cart_item_id" value="<?= (int) $item['id'] ?>">
                      <label class="sr-only" for="qty-<?= (int) $item['id'] ?>">Quantity</label>
                      <div class="qty-stepper">
                        <button type="submit" name="quantity" value="<?= max(0, (int) $item['quantity'] - 1) ?>" aria-label="Decrease quantity">−</button>
                        <input id="qty-<?= (int) $item['id'] ?>" type="text" readonly value="<?= (int) $item['quantity'] ?>">
                        <button type="submit" name="quantity" value="<?= min((int) $item['stock'], (int) $item['quantity'] + 1) ?>" <?= (int) $item['quantity'] >= (int) $item['stock'] ? 'disabled' : '' ?> aria-label="Increase quantity">+</button>
                      </div>
                      <span class="unit-price-hint"><?= e(format_price($item['price'])) ?> each</span>
                    </form>

                    <form action="bag_action.php" method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="cart_item_id" value="<?= (int) $item['id'] ?>">
                      <button type="submit" class="text-danger-btn">
                        <span class="material-symbols-outlined">delete_outline</span>
                        <span>Remove</span>
                      </button>
                    </form>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Order Summary Panel -->
        <aside class="bag-summary-column">
          <div class="summary-card">
            <h3>Order Summary</h3>
            <div class="summary-rows">
              <div class="summary-row">
                <span>Subtotal (<?= $totals['item_count'] ?> piece<?= $totals['item_count'] === 1 ? '' : 's' ?>)</span>
                <strong><?= e(format_price($totals['subtotal'])) ?></strong>
              </div>
              <div class="summary-row">
                <span>Insured Armored Courier</span>
                <strong><?= $totals['shipping'] == 0.0 ? 'Complimentary' : e(format_price($totals['shipping'])) ?></strong>
              </div>
              <div class="summary-row">
                <span>Full-Value Transit Insurance</span>
                <strong>Complimentary</strong>
              </div>
              <div class="summary-row">
                <span>Signature Velvet Presentation</span>
                <strong>Complimentary</strong>
              </div>
            </div>

            <div class="summary-total">
              <span>Estimated Total</span>
              <strong><?= e(format_price($totals['total'])) ?></strong>
            </div>

            <a href="checkout.php" class="btn btn-primary btn-lg btn-block">
              <span class="material-symbols-outlined">lock</span>
              <span>Proceed to Insured Checkout</span>
            </a>

            <a href="collections.php" class="btn btn-outline btn-block mt-1">
              <span>Continue Exploring</span>
            </a>

            <div class="summary-assurances">
              <div><span class="material-symbols-outlined">verified_user</span> 30-day complimentary returns on unworn pieces</div>
              <div><span class="material-symbols-outlined">workspace_premium</span> GIA &amp; metal hallmark dossier included</div>
            </div>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
