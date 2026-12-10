<?php
/**
 * Fine Jewelry Catalog & Faceted Filtering
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$collections = $pdo->query('SELECT * FROM collections ORDER BY display_order ASC, id ASC')->fetchAll();

// Read filters
$collectionSlug = trim((string) ($_GET['collection'] ?? ''));
$metalFilter    = trim((string) ($_GET['metal'] ?? ''));
$gemstoneFilter = trim((string) ($_GET['gemstone'] ?? ''));
$minPrice       = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? max(0, (float) $_GET['min_price']) : null;
$maxPrice       = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? max(0, (float) $_GET['max_price']) : null;
$searchQuery    = trim((string) ($_GET['q'] ?? ''));
$sort           = (string) ($_GET['sort'] ?? 'featured');
$page           = max(1, (int) ($_GET['page'] ?? 1));
$perPage        = 9;

$where = [];
$params = [];

$activeCollection = null;
if ($collectionSlug !== '') {
    foreach ($collections as $c) {
        if ($c['slug'] === $collectionSlug) {
            $activeCollection = $c;
            break;
        }
    }
    if ($activeCollection) {
        $where[] = 'j.collection_id = ?';
        $params[] = (int) $activeCollection['id'];
    }
}

if ($metalFilter !== '' && in_array($metalFilter, METAL_TYPES, true)) {
    $where[] = 'j.metal_type = ?';
    $params[] = $metalFilter;
} else {
    $metalFilter = '';
}

if ($gemstoneFilter !== '' && in_array($gemstoneFilter, GEMSTONE_TYPES, true)) {
    $where[] = 'j.gemstone = ?';
    $params[] = $gemstoneFilter;
} else {
    $gemstoneFilter = '';
}

if ($minPrice !== null) {
    $where[] = 'j.price >= ?';
    $params[] = $minPrice;
}

if ($maxPrice !== null) {
    $where[] = 'j.price <= ?';
    $params[] = $maxPrice;
}

if ($searchQuery !== '') {
    $where[] = '(j.name LIKE ? OR j.sku LIKE ? OR j.metal_type LIKE ? OR j.gemstone LIKE ? OR j.short_description LIKE ?)';
    $like = '%' . $searchQuery . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$orderSql = match ($sort) {
    'price_asc'  => 'ORDER BY j.price ASC, j.id DESC',
    'price_desc' => 'ORDER BY j.price DESC, j.id DESC',
    'newest'     => 'ORDER BY j.created_at DESC, j.id DESC',
    default      => 'ORDER BY j.is_featured DESC, j.is_bestseller DESC, j.id ASC',
};

// Total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM jewelry_items j {$whereSql}");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Fetch paginated pieces
$itemsSql = "SELECT j.*, c.name AS collection_name, c.slug AS collection_slug
             FROM jewelry_items j
             INNER JOIN collections c ON c.id = j.collection_id
             {$whereSql}
             {$orderSql}
             LIMIT {$perPage} OFFSET {$offset}";
$itemsStmt = $pdo->prepare($itemsSql);
$itemsStmt->execute($params);
$pieces = $itemsStmt->fetchAll();

$wishIds = user_wishlist_ids($pdo);

$activeNavMap = [
    'bridal-engagement' => 'bridal',
    'rings'             => 'rings',
    'necklaces'         => 'necklaces',
    'earrings'          => 'earrings',
    'bracelets'         => 'bracelets',
];
$activeNav = $activeNavMap[$collectionSlug] ?? 'collections';
$pageTitle = $activeCollection ? $activeCollection['name'] : 'Fine Jewelry Collection';

// Helper to preserve query parameters for pagination
function catalog_url(array $overrides = []): string
{
    $query = array_merge($_GET, $overrides);
    $query = array_filter($query, static fn($v) => $v !== '' && $v !== null);
    return 'collections.php' . ($query ? '?' . http_build_query($query) : '');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow"><?= $activeCollection ? 'Curated Collection' : 'The Complete Vault' ?></span>
    <h1><?= e($activeCollection ? $activeCollection['name'] : 'Fine Jewelry Creations') ?></h1>
    <p class="page-banner-desc">
      <?= e($activeCollection ? $activeCollection['description'] : 'Discover hand-finished rings, necklaces, earrings, bracelets, and bridal solitaires crafted in 18K gold and 950 platinum.') ?>
    </p>
  </div>
</section>

<section class="section">
  <div class="container catalog-layout">
    <!-- Filter Sidebar -->
    <aside class="catalog-sidebar">
      <form method="get" action="collections.php" class="filter-panel">
        <div class="filter-panel-head">
          <h3>Refine Selection</h3>
          <?php if ($collectionSlug || $metalFilter || $gemstoneFilter || $minPrice !== null || $maxPrice !== null || $searchQuery !== ''): ?>
            <a href="collections.php" class="filter-reset">Clear All</a>
          <?php endif; ?>
        </div>

        <div class="filter-group">
          <label for="filterSearch">Keyword or SKU</label>
          <input type="text" id="filterSearch" name="q" value="<?= e($searchQuery) ?>" placeholder="e.g. Solitaire, AUR-BR-001">
        </div>

        <div class="filter-group">
          <label for="filterCollection">Collection</label>
          <select id="filterCollection" name="collection">
            <option value="">All Collections</option>
            <?php foreach ($collections as $c): ?>
              <option value="<?= e($c['slug']) ?>" <?= $collectionSlug === $c['slug'] ? 'selected' : '' ?>>
                <?= e($c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="filterMetal">Precious Metal</label>
          <select id="filterMetal" name="metal">
            <option value="">All Precious Metals</option>
            <?php foreach (METAL_TYPES as $metal): ?>
              <option value="<?= e($metal) ?>" <?= $metalFilter === $metal ? 'selected' : '' ?>>
                <?= e($metal) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="filterGemstone">Gemstone</label>
          <select id="filterGemstone" name="gemstone">
            <option value="">All Gemstones</option>
            <?php foreach (GEMSTONE_TYPES as $gem): ?>
              <option value="<?= e($gem) ?>" <?= $gemstoneFilter === $gem ? 'selected' : '' ?>>
                <?= e($gem) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label>Price Range (USD)</label>
          <div class="price-range-inputs">
            <input type="number" name="min_price" min="0" step="100" value="<?= $minPrice !== null ? e((string) $minPrice) : '' ?>" placeholder="Min $">
            <span>–</span>
            <input type="number" name="max_price" min="0" step="100" value="<?= $maxPrice !== null ? e((string) $maxPrice) : '' ?>" placeholder="Max $">
          </div>
        </div>

        <input type="hidden" name="sort" value="<?= e($sort) ?>">

        <button type="submit" class="btn btn-primary btn-block">
          <span class="material-symbols-outlined">tune</span>
          <span>Apply Filters</span>
        </button>
      </form>
    </aside>

    <!-- Catalog Main Area -->
    <div class="catalog-main">
      <div class="catalog-toolbar">
        <p class="catalog-count">
          Showing <strong><?= count($pieces) ?></strong> of <strong><?= $totalItems ?></strong> creation<?= $totalItems === 1 ? '' : 's' ?>
        </p>
        <form method="get" action="collections.php" class="sort-form">
          <?php foreach (['collection', 'metal', 'gemstone', 'min_price', 'max_price', 'q'] as $keep): ?>
            <?php if (isset($_GET[$keep]) && $_GET[$keep] !== ''): ?>
              <input type="hidden" name="<?= e($keep) ?>" value="<?= e((string) $_GET[$keep]) ?>">
            <?php endif; ?>
          <?php endforeach; ?>
          <label for="sortSelect">Sort by</label>
          <select id="sortSelect" name="sort" onchange="this.form.submit()">
            <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Curator's Featured</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
          </select>
        </form>
      </div>

      <div class="metal-filter-bar metal-filter-bar-compact" role="tablist" aria-label="Quick Metal Filter">
        <button type="button" class="metal-filter-pill is-active" data-metal-filter="all" data-filter-target="#catalogProductGrid" role="tab" aria-selected="true">All Metals</button>
        <button type="button" class="metal-filter-pill" data-metal-filter="18K Yellow Gold" data-filter-target="#catalogProductGrid" role="tab" aria-selected="false">18K Yellow Gold</button>
        <button type="button" class="metal-filter-pill" data-metal-filter="18K Rose Gold" data-filter-target="#catalogProductGrid" role="tab" aria-selected="false">18K Rose Gold</button>
        <button type="button" class="metal-filter-pill" data-metal-filter="Platinum" data-filter-target="#catalogProductGrid" role="tab" aria-selected="false">950 Platinum</button>
        <button type="button" class="metal-filter-pill" data-metal-filter="Sterling Silver" data-filter-target="#catalogProductGrid" role="tab" aria-selected="false">Sterling Silver</button>
      </div>

      <?php if (empty($pieces)): ?>
        <div class="empty-state-box">
          <span class="material-symbols-outlined empty-icon">diamond</span>
          <h3>No Pieces Match Your Criteria</h3>
          <p>Try widening your precious metal, gemstone, or price selection — or commission a custom piece with our atelier.</p>
          <div class="empty-actions">
            <a href="collections.php" class="btn btn-primary">Reset Filters</a>
            <a href="bespoke.php" class="btn btn-outline">Bespoke Consultation</a>
          </div>
        </div>
      <?php else: ?>
        <div class="product-grid product-grid-3" id="catalogProductGrid">
          <?php foreach ($pieces as $piece): ?>
            <?php $inWish = in_array((int) $piece['id'], $wishIds, true); ?>
            <article class="product-card" data-metal="<?= e($piece['metal_type']) ?>">
              <div class="product-media">
                <a href="jewelry.php?slug=<?= e($piece['slug']) ?>" class="product-image-link">
                  <img src="<?= e($piece['image_url']) ?>" alt="<?= e($piece['name']) ?>" loading="lazy">
                </a>
                <div class="product-badges">
                  <span class="metal-badge"><?= e($piece['karat']) ?></span>
                  <?php if ((int) $piece['stock'] <= 0): ?>
                    <span class="metal-badge badge-muted">Sold Out</span>
                  <?php elseif ((int) $piece['stock'] <= 3): ?>
                    <span class="metal-badge badge-gold">Limited</span>
                  <?php endif; ?>
                </div>
                <button
                  type="button"
                  class="wishlist-heart-btn <?= $inWish ? 'is-saved' : '' ?>"
                  data-wishlist-toggle
                  data-jewelry-id="<?= (int) $piece['id'] ?>"
                  aria-label="<?= $inWish ? 'Remove from wishlist' : 'Save to wishlist' ?>">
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
                <p class="product-excerpt"><?= e($piece['short_description']) ?></p>
                <div class="product-bottom">
                  <span class="product-price"><?= e(format_price($piece['price'])) ?></span>
                  <a href="jewelry.php?slug=<?= e($piece['slug']) ?>" class="product-view-link">Details</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Catalog pagination">
            <?php if ($page > 1): ?>
              <a href="<?= e(catalog_url(['page' => $page - 1])) ?>" class="page-link">
                <span class="material-symbols-outlined">chevron_left</span>
              </a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e(catalog_url(['page' => $p])) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>">
                <?= $p ?>
              </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <a href="<?= e(catalog_url(['page' => $page + 1])) ?>" class="page-link">
                <span class="material-symbols-outlined">chevron_right</span>
              </a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
