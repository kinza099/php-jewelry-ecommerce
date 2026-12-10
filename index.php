<?php
/**
 * Storefront Homepage
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$collections = $pdo->query('SELECT * FROM collections ORDER BY display_order ASC, id ASC')->fetchAll();

$featuredStmt = $pdo->query(
    'SELECT j.*, c.name AS collection_name, c.slug AS collection_slug
     FROM jewelry_items j
     INNER JOIN collections c ON c.id = j.collection_id
     WHERE j.is_featured = 1
     ORDER BY j.is_bestseller DESC, j.id ASC
     LIMIT 8'
);
$featuredPieces = $featuredStmt->fetchAll();

$wishIds = user_wishlist_ids($pdo);

$pageTitle = 'Haute Joaillerie & Fine Jewelry';
$activeNav = 'home';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Editorial Luxury Hero -->
<section class="hero-section">
  <div class="hero-backdrop" style="background-image: url('assets/images/hero-jewelry.jpg');"></div>
  <div class="hero-scrim"></div>
  <div class="container hero-content">
    <span class="eyebrow hero-eyebrow">Maison Aurélia · Paris &amp; New York</span>
    <h1 class="hero-title">Light, Sculpted Into <em>Eternal Gold</em></h1>
    <p class="hero-subtitle">
      Architectural fine jewelry hand-forged in 18K gold and 950 platinum, set exclusively with GIA-certified natural diamonds and rare colored gemstones.
    </p>
    <div class="hero-actions">
      <a href="collections.php" class="btn btn-primary btn-lg">
        <span>Explore the Collection</span>
        <span class="material-symbols-outlined">arrow_forward</span>
      </a>
      <a href="bespoke.php" class="btn btn-outline-light btn-lg">
        <span>Bespoke Atelier</span>
      </a>
    </div>
    <div class="hero-meta-strip">
      <div><strong>100%</strong><span>Recycled 18K Gold &amp; 950 PT</span></div>
      <div><strong>GIA</strong><span>Certified Natural Stones</span></div>
      <div><strong>Insured</strong><span>Complimentary Armored Courier</span></div>
    </div>
  </div>
</section>

<!-- Curated Collections Showcase -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="eyebrow">Curated Chapters</span>
        <h2 class="section-title">Explore by Collection</h2>
      </div>
      <a href="collections.php" class="link-editorial">
        <span>View All Creations</span>
        <span class="material-symbols-outlined">arrow_right_alt</span>
      </a>
    </div>

    <div class="collections-showcase-grid">
      <?php foreach ($collections as $index => $col): ?>
        <a href="collections.php?collection=<?= e($col['slug']) ?>" class="collection-card <?= $index === 0 ? 'collection-card-wide' : '' ?>">
          <div class="collection-card-media">
            <img src="<?= e($col['image_url']) ?>" alt="<?= e($col['name']) ?>" loading="lazy">
          </div>
          <div class="collection-card-overlay">
            <span class="collection-tagline"><?= e($col['tagline']) ?></span>
            <h3><?= e($col['name']) ?></h3>
            <span class="collection-cta">
              Discover <span class="material-symbols-outlined">north_east</span>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured Pieces Grid -->
<section class="section section-tinted">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="eyebrow">Signature Creations</span>
        <h2 class="section-title">Featured Fine Jewelry</h2>
      </div>
      <a href="collections.php?sort=featured" class="link-editorial">
        <span>Shop Entire Vault</span>
        <span class="material-symbols-outlined">arrow_right_alt</span>
      </a>
    </div>

    <div class="metal-filter-bar" role="tablist" aria-label="Filter Featured Pieces by Precious Metal">
      <button type="button" class="metal-filter-pill is-active" data-metal-filter="all" data-filter-target="#featuredProductGrid" role="tab" aria-selected="true">All Metals</button>
      <button type="button" class="metal-filter-pill" data-metal-filter="18K Yellow Gold" data-filter-target="#featuredProductGrid" role="tab" aria-selected="false">18K Yellow Gold</button>
      <button type="button" class="metal-filter-pill" data-metal-filter="18K Rose Gold" data-filter-target="#featuredProductGrid" role="tab" aria-selected="false">18K Rose Gold</button>
      <button type="button" class="metal-filter-pill" data-metal-filter="Platinum" data-filter-target="#featuredProductGrid" role="tab" aria-selected="false">950 Platinum</button>
      <button type="button" class="metal-filter-pill" data-metal-filter="Sterling Silver" data-filter-target="#featuredProductGrid" role="tab" aria-selected="false">Sterling Silver</button>
    </div>

    <div class="product-grid" id="featuredProductGrid">
      <?php foreach ($featuredPieces as $piece): ?>
        <?php $inWish = in_array((int) $piece['id'], $wishIds, true); ?>
        <article class="product-card" data-metal="<?= e($piece['metal_type']) ?>">
          <div class="product-media">
            <a href="jewelry.php?slug=<?= e($piece['slug']) ?>" class="product-image-link">
              <img src="<?= e($piece['image_url']) ?>" alt="<?= e($piece['name']) ?>" loading="lazy">
            </a>

            <div class="product-badges">
              <span class="metal-badge"><?= e($piece['karat']) ?></span>
              <?php if ((int) $piece['is_bestseller'] === 1): ?>
                <span class="metal-badge badge-gold">Icon</span>
              <?php endif; ?>
            </div>

            <button
              type="button"
              class="wishlist-heart-btn <?= $inWish ? 'is-saved' : '' ?>"
              data-wishlist-toggle
              data-jewelry-id="<?= (int) $piece['id'] ?>"
              aria-label="<?= $inWish ? 'Remove from wishlist' : 'Save to wishlist' ?>"
              title="<?= $inWish ? 'Saved in Wishlist' : 'Save to Wishlist' ?>">
              <span class="material-symbols-outlined">favorite</span>
            </button>

            <div class="product-quick-bar" aria-label="Quick Actions">
              <button
                type="button"
                class="quick-bar-btn"
                data-quick-view
                data-id="<?= (int) $piece['id'] ?>"
                data-name="<?= e($piece['name']) ?>"
                data-slug="<?= e($piece['slug']) ?>"
                data-sku="<?= e($piece['sku']) ?>"
                data-collection="<?= e($piece['collection_name']) ?>"
                data-metal="<?= e($piece['metal_type']) ?>"
                data-karat="<?= e($piece['karat']) ?>"
                data-gemstone="<?= e($piece['gemstone']) ?>"
                data-carat="<?= e($piece['carat_weight'] ?? '—') ?>"
                data-price="<?= e(format_price($piece['price'])) ?>"
                data-image="<?= e($piece['image_url']) ?>"
                data-description="<?= e($piece['short_description']) ?>"
                title="Quick View">
                <span class="material-symbols-outlined">visibility</span>
                <span>Quick View</span>
              </button>
              <button
                type="button"
                class="quick-bar-icon-btn <?= $inWish ? 'is-saved' : '' ?>"
                data-wishlist-toggle
                data-jewelry-id="<?= (int) $piece['id'] ?>"
                aria-label="Toggle Wishlist"
                title="Wishlist">
                <span class="material-symbols-outlined">favorite</span>
              </button>
              <button
                type="button"
                class="quick-bar-icon-btn quick-bar-bag"
                data-quick-add
                data-jewelry-id="<?= (int) $piece['id'] ?>"
                data-name="<?= e($piece['name']) ?>"
                aria-label="Add to Shopping Bag"
                title="Add to Bag">
                <span class="material-symbols-outlined">shopping_bag</span>
              </button>
            </div>
          </div>

          <div class="product-info">
            <div class="product-meta-row">
              <span><?= e($piece['metal_type']) ?></span>
              <span>·</span>
              <span><?= e($piece['gemstone']) ?></span>
            </div>
            <h3 class="product-title">
              <a href="jewelry.php?slug=<?= e($piece['slug']) ?>"><?= e($piece['name']) ?></a>
            </h3>
            <div class="product-bottom">
              <span class="product-price"><?= e(format_price($piece['price'])) ?></span>
              <a href="jewelry.php?slug=<?= e($piece['slug']) ?>" class="product-view-link">View Piece</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Craftsmanship & Authenticity Section -->
<section class="section">
  <div class="container">
    <div class="editorial-split">
      <div class="editorial-media">
        <img src="assets/images/craftsmanship.jpg" alt="Aurélia Fine Jewelry Craftsmanship" loading="lazy">
        <div class="editorial-caption">
          <span class="material-symbols-outlined">workspace_premium</span>
          <span>Master Goldsmith Hallmarked · Est. 1998</span>
        </div>
      </div>
      <div class="editorial-copy">
        <span class="eyebrow">Savoir-Faire &amp; Provenance</span>
        <h2 class="section-title">Crafted to Endure Across Generations</h2>
        <p class="lead-text">
          Every Aurélia creation begins as a hand-drawn gouache study before our master setters sculpt each prong under 40x magnification.
        </p>
        <div class="craft-pillars">
          <div class="craft-item">
            <span class="material-symbols-outlined">diamond</span>
            <div>
              <h4>Conflict-Free GIA Gemstones</h4>
              <p>Each diamond over 0.50ct and rare colored stone is accompanied by an individual laboratory dossier and laser-inscribed serial number.</p>
            </div>
          </div>
          <div class="craft-item">
            <span class="material-symbols-outlined">shield</span>
            <div>
              <h4>Hallmarked 18K Gold &amp; 950 Platinum</h4>
              <p>We cast exclusively in recycled precious metals alloyed in-house for rich luster, density, and enduring structural integrity.</p>
            </div>
          </div>
          <div class="craft-item">
            <span class="material-symbols-outlined">history_edu</span>
            <div>
              <h4>Complimentary Engraving &amp; Resizing</h4>
              <p>Personalize your piece with hand-engraved initials or dates, backed by complimentary first resizing and lifetime atelier servicing.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Bespoke Consultation CTA -->
<section class="section bespoke-cta-section">
  <div class="container">
    <div class="bespoke-cta-box">
      <div class="bespoke-cta-content">
        <span class="eyebrow">Private Atelier Commission</span>
        <h2>Envision a One-of-a-Kind Creation</h2>
        <p>
          Whether commissioning a bespoke engagement solitaire or transforming a treasured family heirloom, our senior gemologists guide you from loose-stone selection to final hand-setting.
        </p>
      </div>
      <div class="bespoke-cta-actions">
        <a href="bespoke.php" class="btn btn-primary btn-lg">
          <span class="material-symbols-outlined">calendar_month</span>
          <span>Request Private Consultation</span>
        </a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
