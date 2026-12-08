<?php
/**
 * Jewelry Piece Detail Page
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$id   = (int) ($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare(
        'SELECT j.*, c.name AS collection_name, c.slug AS collection_slug
         FROM jewelry_items j
         INNER JOIN collections c ON c.id = j.collection_id
         WHERE j.slug = ? LIMIT 1'
    );
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare(
        'SELECT j.*, c.name AS collection_name, c.slug AS collection_slug
         FROM jewelry_items j
         INNER JOIN collections c ON c.id = j.collection_id
         WHERE j.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
}

$piece = $stmt->fetch();

if (!$piece) {
    flash('error', 'The requested creation could not be found in our vault.');
    redirect('collections.php');
}

$wishIds = user_wishlist_ids($pdo);
$inWish = in_array((int) $piece['id'], $wishIds, true);
$sizeOptions = get_size_options_for_category($piece['category']);
$sizeLabel = match ($piece['category']) {
    'Rings', 'Bridal & Engagement' => 'Select Ring Size (US)',
    'Bracelets'                    => 'Select Wrist Size',
    'Necklaces'                    => 'Select Chain Length',
    default                        => 'Sizing',
};

// Related pieces
$relStmt = $pdo->prepare(
    'SELECT j.*, c.name AS collection_name
     FROM jewelry_items j
     INNER JOIN collections c ON c.id = j.collection_id
     WHERE j.id != ? AND (j.collection_id = ? OR j.metal_type = ?)
     ORDER BY (j.collection_id = ?) DESC, j.is_featured DESC
     LIMIT 4'
);
$relStmt->execute([(int) $piece['id'], (int) $piece['collection_id'], $piece['metal_type'], (int) $piece['collection_id']]);
$relatedPieces = $relStmt->fetchAll();

$pageTitle = $piece['name'];
$activeNav = 'collections';

require_once __DIR__ . '/includes/header.php';
?>

<section class="section product-detail-section">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a>
      <span>/</span>
      <a href="collections.php?collection=<?= e($piece['collection_slug']) ?>"><?= e($piece['collection_name']) ?></a>
      <span>/</span>
      <span><?= e($piece['name']) ?></span>
    </nav>

    <div class="product-detail-grid">
      <!-- Left: Visual Showcase -->
      <div class="product-detail-gallery">
        <div class="detail-main-image">
          <img src="<?= e($piece['image_url']) ?>" alt="<?= e($piece['name']) ?>">
          <div class="product-badges">
            <span class="metal-badge"><?= e($piece['karat']) ?></span>
            <span class="metal-badge badge-gold"><?= e($piece['gemstone']) ?></span>
          </div>
        </div>
        <div class="detail-cert-strip">
          <div><span class="material-symbols-outlined">verified</span> Hallmarked <?= e($piece['karat']) ?></div>
          <div><span class="material-symbols-outlined">shield</span> Insured Delivery</div>
          <div><span class="material-symbols-outlined">redeem</span> Complimentary Coffret</div>
        </div>
      </div>

      <!-- Right: Luxury Configurator & Specs -->
      <div class="product-detail-info">
        <span class="eyebrow"><?= e($piece['collection_name']) ?> · SKU <?= e($piece['sku']) ?></span>
        <h1 class="detail-title"><?= e($piece['name']) ?></h1>

        <div class="detail-price-row">
          <span class="detail-price"><?= e(format_price($piece['price'])) ?></span>
          <?php if ((int) $piece['stock'] > 0): ?>
            <span class="stock-pill stock-in">
              <span class="material-symbols-outlined">check_circle</span>
              <?= (int) $piece['stock'] <= 3 ? 'Only ' . (int) $piece['stock'] . ' Left in Vault' : 'In Atelier Vault' ?>
            </span>
          <?php else: ?>
            <span class="stock-pill stock-out">
              <span class="material-symbols-outlined">schedule</span>
              Currently Reserved
            </span>
          <?php endif; ?>
        </div>

        <p class="detail-description"><?= e($piece['description']) ?></p>

        <!-- Add to Bag Form -->
        <form action="bag_action.php" method="post" class="detail-purchase-form" id="addToBagForm">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="jewelry_id" value="<?= (int) $piece['id'] ?>">

          <!-- Size Selector -->
          <div class="config-block">
            <div class="config-label-row">
              <label><?= e($sizeLabel) ?></label>
              <span class="config-hint" id="selectedSizeReadout"><?= e($sizeOptions[min(2, count($sizeOptions) - 1)]) ?></span>
            </div>
            <input type="hidden" name="selected_size" id="selectedSizeInput" value="<?= e($sizeOptions[min(2, count($sizeOptions) - 1)]) ?>">
            <div class="size-selector-grid" role="radiogroup" aria-label="<?= e($sizeLabel) ?>">
              <?php foreach ($sizeOptions as $idx => $sizeOpt): ?>
                <?php $isDefault = ($idx === min(2, count($sizeOptions) - 1)); ?>
                <button
                  type="button"
                  class="size-chip <?= $isDefault ? 'is-selected' : '' ?>"
                  data-size-option="<?= e($sizeOpt) ?>"
                  aria-pressed="<?= $isDefault ? 'true' : 'false' ?>">
                  <?= e($sizeOpt) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Personalization & Presentation -->
          <div class="config-block">
            <label for="engravingNote">Complimentary Hand Engraving <span class="muted">(Optional, max 24 characters)</span></label>
            <input type="text" id="engravingNote" name="engraving_note" maxlength="24" placeholder="e.g. A & M · 2026">
          </div>

          <label class="checkbox-luxury">
            <input type="checkbox" name="gift_box" value="1" checked>
            <span>Include signature ivory velvet presentation box &amp; wax-sealed certificate (Complimentary)</span>
          </label>

          <div class="detail-cta-row">
            <?php if ((int) $piece['stock'] > 0): ?>
              <button type="submit" class="btn btn-primary btn-lg flex-1">
                <span class="material-symbols-outlined">shopping_bag</span>
                <span>Add to Shopping Bag</span>
              </button>
            <?php else: ?>
              <a href="bespoke.php" class="btn btn-primary btn-lg flex-1">
                <span class="material-symbols-outlined">mail</span>
                <span>Inquire for Special Order</span>
              </a>
            <?php endif; ?>

            <button
              type="button"
              class="btn btn-outline btn-lg detail-wish-btn <?= $inWish ? 'is-saved' : '' ?>"
              data-wishlist-toggle
              data-jewelry-id="<?= (int) $piece['id'] ?>">
              <span class="material-symbols-outlined">favorite</span>
              <span><?= $inWish ? 'Saved' : 'Wishlist' ?></span>
            </button>
          </div>
        </form>

        <!-- Fine Jewelry Specifications Table -->
        <div class="specs-card">
          <h3>Gemological &amp; Metal Specifications</h3>
          <table class="specs-table">
            <tbody>
              <tr>
                <th>Reference SKU</th>
                <td><?= e($piece['sku']) ?></td>
              </tr>
              <tr>
                <th>Precious Metal</th>
                <td><?= e($piece['metal_type']) ?></td>
              </tr>
              <tr>
                <th>Hallmark / Karat</th>
                <td><?= e($piece['karat']) ?></td>
              </tr>
              <tr>
                <th>Primary Gemstone</th>
                <td><?= e($piece['gemstone']) ?></td>
              </tr>
              <?php if (!empty($piece['carat_weight'])): ?>
              <tr>
                <th>Carat / Stone Measure</th>
                <td><?= e($piece['carat_weight']) ?></td>
              </tr>
              <?php endif; ?>
              <tr>
                <th>Total Gram Weight</th>
                <td><?= number_format((float) $piece['weight_grams'], 2) ?> g</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Care & Provenance Accordion -->
        <div class="accordion-group">
          <div class="accordion-item is-open">
            <button type="button" class="accordion-trigger" aria-expanded="true">
              <span>Care &amp; Maintenance Instructions</span>
              <span class="material-symbols-outlined">expand_more</span>
            </button>
            <div class="accordion-panel">
              <p><?= e($piece['care_instructions'] ?: 'Clean gently with lukewarm water and mild pH-neutral soap. Store individually in your Aurélia suede coffret.') ?></p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" aria-expanded="false">
              <span>Insured Delivery &amp; Returns</span>
              <span class="material-symbols-outlined">expand_more</span>
            </button>
            <div class="accordion-panel">
              <p>All creations ship via armored insured courier requiring an adult signature. Orders over <?= e(format_price(FREE_INSURED_SHIPPING_THRESHOLD)) ?> enjoy complimentary delivery. Unworn, unengraved pieces may be returned or exchanged within 30 days.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" aria-expanded="false">
              <span>Ethical Sourcing &amp; Certification</span>
              <span class="material-symbols-outlined">expand_more</span>
            </button>
            <div class="accordion-panel">
              <p>Aurélia adheres strictly to the Kimberley Process and Responsible Jewellery Council standards. Every natural diamond and precious gemstone is accompanied by its individual authenticity dossier.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Related Pieces -->
    <?php if (!empty($relatedPieces)): ?>
      <div class="related-section">
        <div class="section-header">
          <div>
            <span class="eyebrow">Curated Pairings</span>
            <h2 class="section-title">You May Also Admire</h2>
          </div>
        </div>
        <div class="product-grid">
          <?php foreach ($relatedPieces as $rel): ?>
            <?php $relWish = in_array((int) $rel['id'], $wishIds, true); ?>
            <article class="product-card">
              <div class="product-media">
                <a href="jewelry.php?slug=<?= e($rel['slug']) ?>" class="product-image-link">
                  <img src="<?= e($rel['image_url']) ?>" alt="<?= e($rel['name']) ?>" loading="lazy">
                </a>
                <div class="product-badges">
                  <span class="metal-badge"><?= e($rel['karat']) ?></span>
                </div>
                <button
                  type="button"
                  class="wishlist-heart-btn <?= $relWish ? 'is-saved' : '' ?>"
                  data-wishlist-toggle
                  data-jewelry-id="<?= (int) $rel['id'] ?>"
                  aria-label="Toggle wishlist">
                  <span class="material-symbols-outlined">favorite</span>
                </button>
              </div>
              <div class="product-info">
                <div class="product-meta-row">
                  <span><?= e($rel['metal_type']) ?></span>
                  <span>·</span>
                  <span><?= e($rel['gemstone']) ?></span>
                </div>
                <h3 class="product-title">
                  <a href="jewelry.php?slug=<?= e($rel['slug']) ?>"><?= e($rel['name']) ?></a>
                </h3>
                <div class="product-bottom">
                  <span class="product-price"><?= e(format_price($rel['price'])) ?></span>
                  <a href="jewelry.php?slug=<?= e($rel['slug']) ?>" class="product-view-link">View</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
