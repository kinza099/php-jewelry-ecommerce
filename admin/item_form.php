<?php
/**
 * Admin Add / Edit Jewelry Piece Form
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin('../login.php');

$collections = $pdo->query('SELECT id, name FROM collections ORDER BY display_order ASC, id ASC')->fetchAll();

$editId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $editId > 0;

$piece = [
    'collection_id'     => $collections[0]['id'] ?? 1,
    'name'              => '',
    'sku'               => 'AUR-' . strtoupper(bin2hex(random_bytes(2))),
    'category'          => 'Rings',
    'metal_type'        => '18K Yellow Gold',
    'karat'             => '18K',
    'gemstone'          => 'Diamond',
    'carat_weight'      => '',
    'weight_grams'      => '5.00',
    'price'             => '',
    'stock'             => '5',
    'short_description' => '',
    'description'       => '',
    'care_instructions' => 'Clean gently with warm water and mild pH-neutral soap. Store in your Aurélia suede presentation box.',
    'image_url'         => '',
    'is_featured'       => 0,
    'is_bestseller'     => 0,
];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM jewelry_items WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('error', 'Creation not found.');
        redirect('inventory.php');
    }
    $piece = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $piece['collection_id']     = (int) ($_POST['collection_id'] ?? 1);
    $piece['name']              = trim((string) ($_POST['name'] ?? ''));
    $piece['sku']               = strtoupper(trim((string) ($_POST['sku'] ?? '')));
    $piece['category']          = (string) ($_POST['category'] ?? 'Rings');
    $piece['metal_type']        = (string) ($_POST['metal_type'] ?? '18K Yellow Gold');
    $piece['karat']             = trim((string) ($_POST['karat'] ?? '18K'));
    $piece['gemstone']          = (string) ($_POST['gemstone'] ?? 'Diamond');
    $piece['carat_weight']      = trim((string) ($_POST['carat_weight'] ?? ''));
    $piece['weight_grams']      = (string) max(0, (float) ($_POST['weight_grams'] ?? 0));
    $piece['price']             = (string) max(0, (float) ($_POST['price'] ?? 0));
    $piece['stock']             = (string) max(0, (int) ($_POST['stock'] ?? 0));
    $piece['short_description'] = trim((string) ($_POST['short_description'] ?? ''));
    $piece['description']       = trim((string) ($_POST['description'] ?? ''));
    $piece['care_instructions'] = trim((string) ($_POST['care_instructions'] ?? ''));
    $piece['image_url']         = trim((string) ($_POST['image_url'] ?? ''));
    $piece['is_featured']       = isset($_POST['is_featured']) ? 1 : 0;
    $piece['is_bestseller']     = isset($_POST['is_bestseller']) ? 1 : 0;

    if ($piece['name'] === '') $errors[] = 'Piece name is required.';
    if ($piece['sku'] === '') $errors[] = 'SKU reference is required.';
    if ((float) $piece['price'] <= 0) $errors[] = 'Price must be greater than zero.';
    if ($piece['image_url'] === '') $errors[] = 'An image URL is required.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $upd = $pdo->prepare(
                    'UPDATE jewelry_items SET
                        collection_id = ?, name = ?, sku = ?, category = ?, metal_type = ?, karat = ?,
                        gemstone = ?, carat_weight = ?, weight_grams = ?, price = ?, stock = ?,
                        short_description = ?, description = ?, care_instructions = ?, image_url = ?,
                        is_featured = ?, is_bestseller = ?
                     WHERE id = ?'
                );
                $upd->execute([
                    $piece['collection_id'], $piece['name'], $piece['sku'], $piece['category'],
                    $piece['metal_type'], $piece['karat'], $piece['gemstone'],
                    $piece['carat_weight'] !== '' ? $piece['carat_weight'] : null,
                    (float) $piece['weight_grams'], (float) $piece['price'], (int) $piece['stock'],
                    $piece['short_description'], $piece['description'], $piece['care_instructions'],
                    $piece['image_url'], $piece['is_featured'], $piece['is_bestseller'], $editId,
                ]);
                flash('success', 'Updated "' . $piece['name'] . '" in the jewelry vault.');
            } else {
                $baseSlug = slugify($piece['name']);
                $slug = $baseSlug;
                $sCheck = $pdo->prepare('SELECT id FROM jewelry_items WHERE slug = ?');
                $sCheck->execute([$slug]);
                if ($sCheck->fetch()) {
                    $slug = $baseSlug . '-' . strtolower(bin2hex(random_bytes(2)));
                }

                $ins = $pdo->prepare(
                    'INSERT INTO jewelry_items (
                        collection_id, name, slug, sku, category, metal_type, karat, gemstone,
                        carat_weight, weight_grams, price, stock, short_description, description,
                        care_instructions, image_url, is_featured, is_bestseller
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $piece['collection_id'], $piece['name'], $slug, $piece['sku'], $piece['category'],
                    $piece['metal_type'], $piece['karat'], $piece['gemstone'],
                    $piece['carat_weight'] !== '' ? $piece['carat_weight'] : null,
                    (float) $piece['weight_grams'], (float) $piece['price'], (int) $piece['stock'],
                    $piece['short_description'], $piece['description'], $piece['care_instructions'],
                    $piece['image_url'], $piece['is_featured'], $piece['is_bestseller'],
                ]);
                flash('success', 'Added "' . $piece['name'] . '" to the jewelry vault.');
            }
            redirect('inventory.php');
        } catch (PDOException $ex) {
            $errors[] = 'Could not save piece (ensure SKU is unique): ' . $ex->getMessage();
        }
    }
}

$adminPageTitle = $isEdit ? 'Edit Creation' : 'Add New Creation';
$adminActiveNav = 'item_form';

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-panel">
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

  <form method="post" action="item_form.php<?= $isEdit ? '?id=' . $editId : '' ?>">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= $editId ?>">
    <?php endif; ?>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="itemName">Creation Name *</label>
        <input type="text" id="itemName" name="name" required value="<?= e((string) $piece['name']) ?>">
      </div>
      <div class="form-group">
        <label for="itemSku">Reference SKU *</label>
        <input type="text" id="itemSku" name="sku" required value="<?= e((string) $piece['sku']) ?>">
      </div>
    </div>

    <div class="form-grid-3">
      <div class="form-group">
        <label for="itemCollection">Collection *</label>
        <select id="itemCollection" name="collection_id">
          <?php foreach ($collections as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $piece['collection_id'] === (int) $c['id'] ? 'selected' : '' ?>>
              <?= e($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="itemCategory">Category *</label>
        <select id="itemCategory" name="category">
          <?php foreach (JEWELRY_CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $piece['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="itemGemstone">Primary Gemstone *</label>
        <select id="itemGemstone" name="gemstone">
          <?php foreach (GEMSTONE_TYPES as $gem): ?>
            <option value="<?= e($gem) ?>" <?= $piece['gemstone'] === $gem ? 'selected' : '' ?>><?= e($gem) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-grid-3">
      <div class="form-group">
        <label for="itemMetal">Precious Metal *</label>
        <select id="itemMetal" name="metal_type">
          <?php foreach (METAL_TYPES as $metal): ?>
            <option value="<?= e($metal) ?>" <?= $piece['metal_type'] === $metal ? 'selected' : '' ?>><?= e($metal) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="itemKarat">Karat / Hallmark *</label>
        <select id="itemKarat" name="karat">
          <?php foreach (KARAT_OPTIONS as $k): ?>
            <option value="<?= e($k) ?>" <?= $piece['karat'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="itemCarat">Carat / Stone Weight</label>
        <input type="text" id="itemCarat" name="carat_weight" value="<?= e((string) $piece['carat_weight']) ?>" placeholder="e.g. 2.10 ct">
      </div>
    </div>

    <div class="form-grid-3">
      <div class="form-group">
        <label for="itemWeight">Total Gram Weight (g) *</label>
        <input type="number" step="0.01" min="0" id="itemWeight" name="weight_grams" required value="<?= e((string) $piece['weight_grams']) ?>">
      </div>
      <div class="form-group">
        <label for="itemPrice">Price (USD) *</label>
        <input type="number" step="0.01" min="1" id="itemPrice" name="price" required value="<?= e((string) $piece['price']) ?>">
      </div>
      <div class="form-group">
        <label for="itemStock">Vault Stock *</label>
        <input type="number" min="0" id="itemStock" name="stock" required value="<?= e((string) $piece['stock']) ?>">
      </div>
    </div>

    <div class="form-group">
      <label for="itemImage">Image URL *</label>
      <input type="url" id="itemImage" name="image_url" required value="<?= e((string) $piece['image_url']) ?>" placeholder="https://images.unsplash.com/...">
    </div>

    <div class="form-group">
      <label for="itemShortDesc">Short Editorial Summary</label>
      <input type="text" id="itemShortDesc" name="short_description" maxlength="280" value="<?= e((string) $piece['short_description']) ?>">
    </div>

    <div class="form-group">
      <label for="itemDesc">Full Craftsmanship Description</label>
      <textarea id="itemDesc" name="description" rows="4"><?= e((string) $piece['description']) ?></textarea>
    </div>

    <div class="form-group">
      <label for="itemCare">Care &amp; Maintenance Notes</label>
      <textarea id="itemCare" name="care_instructions" rows="2"><?= e((string) $piece['care_instructions']) ?></textarea>
    </div>

    <div class="checkbox-row mb-2">
      <label class="checkbox-luxury">
        <input type="checkbox" name="is_featured" value="1" <?= (int) $piece['is_featured'] === 1 ? 'checked' : '' ?>>
        <span>Feature on Homepage</span>
      </label>
      <label class="checkbox-luxury">
        <input type="checkbox" name="is_bestseller" value="1" <?= (int) $piece['is_bestseller'] === 1 ? 'checked' : '' ?>>
        <span>Mark as Maison Icon / Bestseller</span>
      </label>
    </div>

    <div class="form-actions-row">
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined">save</span>
        <span><?= $isEdit ? 'Save Changes' : 'Publish to Vault' ?></span>
      </button>
      <a href="inventory.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
