<?php
/**
 * Insured Checkout & Atomic Order Placement
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$items = fetch_cart_items($pdo);
if (empty($items)) {
    flash('info', 'Your shopping bag is currently empty.');
    redirect('bag.php');
}

$totals = calculate_bag_totals($items);

// Pre-fill profile for authenticated users
$profile = [
    'full_name'   => '',
    'email'       => '',
    'phone'       => '',
    'address'     => '',
    'city'        => '',
    'postal_code' => '',
    'country'     => 'United States',
];

if (is_logged_in()) {
    $uStmt = $pdo->prepare('SELECT full_name, email, phone, address, city, postal_code, country FROM users WHERE id = ?');
    $uStmt->execute([current_user_id()]);
    $uRow = $uStmt->fetch();
    if ($uRow) {
        $profile = array_merge($profile, array_filter($uRow, static fn($v) => $v !== null));
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $customerName    = trim((string) ($_POST['customer_name'] ?? ''));
    $customerEmail   = trim((string) ($_POST['customer_email'] ?? ''));
    $customerPhone   = trim((string) ($_POST['customer_phone'] ?? ''));
    $shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));
    $shippingCity    = trim((string) ($_POST['shipping_city'] ?? ''));
    $shippingPostal  = trim((string) ($_POST['shipping_postal'] ?? ''));
    $shippingCountry = trim((string) ($_POST['shipping_country'] ?? 'United States'));
    $giftMessage     = trim((string) ($_POST['gift_message'] ?? ''));
    $paymentMethod   = (string) ($_POST['payment_method'] ?? 'card');

    if ($customerName === '') $errors[] = 'Recipient full name is required.';
    if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please provide a valid email address for your dossier and receipt.';
    if ($customerPhone === '') $errors[] = 'A contact telephone number is required for insured courier delivery.';
    if ($shippingAddress === '' || $shippingCity === '' || $shippingPostal === '') {
        $errors[] = 'Complete insured delivery address details are required.';
    }
    if (!in_array($paymentMethod, ['card', 'wire_transfer', 'private_client'], true)) {
        $paymentMethod = 'card';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Re-validate stock with row locks inside transaction
            $lockStmt = $pdo->prepare('SELECT id, name, sku, metal_type, price, stock FROM jewelry_items WHERE id = ? FOR UPDATE');
            $verifiedLines = [];
            $subtotal = 0.0;

            foreach ($items as $cartRow) {
                $lockStmt->execute([(int) $cartRow['jewelry_id']]);
                $dbPiece = $lockStmt->fetch();

                if (!$dbPiece || (int) $dbPiece['stock'] < (int) $cartRow['quantity']) {
                    throw new RuntimeException(
                        'Insufficient vault inventory for "' . ($dbPiece['name'] ?? $cartRow['name']) . '". Please adjust your bag.'
                    );
                }

                $qty = (int) $cartRow['quantity'];
                $unitPrice = (float) $dbPiece['price'];
                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;

                $verifiedLines[] = [
                    'jewelry_id'     => (int) $dbPiece['id'],
                    'item_name'      => $dbPiece['name'],
                    'item_sku'       => $dbPiece['sku'],
                    'metal_type'     => $dbPiece['metal_type'],
                    'selected_size'  => $cartRow['selected_size'],
                    'gift_box'       => (int) $cartRow['gift_box'],
                    'engraving_note' => $cartRow['engraving_note'],
                    'quantity'       => $qty,
                    'unit_price'     => $unitPrice,
                    'line_total'     => $lineTotal,
                ];
            }

            $shippingCost = ($subtotal >= FREE_INSURED_SHIPPING_THRESHOLD) ? 0.00 : STANDARD_INSURED_SHIPPING_FEE;
            $insuranceFee = 0.00;
            $totalAmount  = $subtotal + $shippingCost + $insuranceFee;
            $orderNumber  = 'AUR-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (
                    order_number, user_id, customer_name, customer_email, customer_phone,
                    shipping_address, shipping_city, shipping_postal, shipping_country,
                    gift_message, payment_method, subtotal, shipping_cost, insurance_fee, total_amount, status
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderStmt->execute([
                $orderNumber,
                current_user_id(),
                $customerName,
                $customerEmail,
                $customerPhone,
                $shippingAddress,
                $shippingCity,
                $shippingPostal,
                $shippingCountry,
                $giftMessage !== '' ? $giftMessage : null,
                $paymentMethod,
                $subtotal,
                $shippingCost,
                $insuranceFee,
                $totalAmount,
                'pending',
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $lineStmt = $pdo->prepare(
                'INSERT INTO order_items (
                    order_id, jewelry_id, item_name, item_sku, metal_type,
                    selected_size, gift_box, engraving_note, quantity, unit_price, line_total
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $pdo->prepare('UPDATE jewelry_items SET stock = stock - ? WHERE id = ?');

            foreach ($verifiedLines as $line) {
                $lineStmt->execute([
                    $orderId,
                    $line['jewelry_id'],
                    $line['item_name'],
                    $line['item_sku'],
                    $line['metal_type'],
                    $line['selected_size'],
                    $line['gift_box'],
                    $line['engraving_note'],
                    $line['quantity'],
                    $line['unit_price'],
                    $line['line_total'],
                ]);
                $stockStmt->execute([$line['quantity'], $line['jewelry_id']]);
            }

            // Clear bag
            if (is_logged_in()) {
                $clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
                $clear->execute([current_user_id()]);
            } else {
                $clear = $pdo->prepare('DELETE FROM cart_items WHERE session_id = ? AND user_id IS NULL');
                $clear->execute([session_id()]);
            }

            $pdo->commit();

            $_SESSION['last_order_number'] = $orderNumber;
            redirect('order_confirmation.php?order=' . urlencode($orderNumber));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $ex->getMessage();
        }
    }

    // Preserve submitted values on validation error
    $profile = [
        'full_name'   => $customerName,
        'email'       => $customerEmail,
        'phone'       => $customerPhone,
        'address'     => $shippingAddress,
        'city'        => $shippingCity,
        'postal_code' => $shippingPostal,
        'country'     => $shippingCountry,
    ];
}

$pageTitle = 'Insured Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Private Acquisition</span>
    <h1>Insured Checkout</h1>
    <p class="page-banner-desc">All orders ship discreetly via armored courier with full transit insurance and adult signature verification.</p>
  </div>
</section>

<section class="section">
  <div class="container">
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

    <div class="checkout-layout">
      <form method="post" action="checkout.php" class="checkout-form-card">
        <?= csrf_field() ?>

        <div class="form-section-head">
          <span class="step-num">01</span>
          <div>
            <h3>Client &amp; Insured Delivery Address</h3>
            <p>Where our armored courier should present your Aurélia coffret.</p>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="customerName">Full Name *</label>
            <input type="text" id="customerName" name="customer_name" required value="<?= e($profile['full_name']) ?>">
          </div>
          <div class="form-group">
            <label for="customerEmail">Email Address *</label>
            <input type="email" id="customerEmail" name="customer_email" required value="<?= e($profile['email']) ?>">
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="customerPhone">Direct Telephone *</label>
            <input type="tel" id="customerPhone" name="customer_phone" required value="<?= e($profile['phone']) ?>" placeholder="+1 (212) 555-0190">
          </div>
          <div class="form-group">
            <label for="shippingCountry">Country *</label>
            <input type="text" id="shippingCountry" name="shipping_country" required value="<?= e($profile['country']) ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="shippingAddress">Street Address &amp; Suite *</label>
          <input type="text" id="shippingAddress" name="shipping_address" required value="<?= e($profile['address']) ?>" placeholder="118 East 72nd Street, Apt 6B">
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="shippingCity">City *</label>
            <input type="text" id="shippingCity" name="shipping_city" required value="<?= e($profile['city']) ?>">
          </div>
          <div class="form-group">
            <label for="shippingPostal">Postal / ZIP Code *</label>
            <input type="text" id="shippingPostal" name="shipping_postal" required value="<?= e($profile['postal_code']) ?>">
          </div>
        </div>

        <hr class="divider-luxury">

        <div class="form-section-head">
          <span class="step-num">02</span>
          <div>
            <h3>Personal Gift Card Message</h3>
            <p>Hand-calligraphed on heavyweight cotton stationery inside your ivory box.</p>
          </div>
        </div>

        <div class="form-group">
          <label for="giftMessage">Complimentary Gift Note <span class="muted">(Optional)</span></label>
          <textarea id="giftMessage" name="gift_message" rows="3" maxlength="300" placeholder="Write a personal note to accompany your creation..."><?= e($_POST['gift_message'] ?? '') ?></textarea>
        </div>

        <hr class="divider-luxury">

        <div class="form-section-head">
          <span class="step-num">03</span>
          <div>
            <h3>Payment Settlement</h3>
            <p>Select your preferred settlement method.</p>
          </div>
        </div>

        <div class="payment-options">
          <label class="payment-option-card">
            <input type="radio" name="payment_method" value="card" checked>
            <div>
              <strong>Credit / Private Debit Card</strong>
              <span>Visa, Mastercard, American Express · Encrypted authorization</span>
            </div>
          </label>
          <label class="payment-option-card">
            <input type="radio" name="payment_method" value="wire_transfer">
            <div>
              <strong>Bank Wire Transfer</strong>
              <span>Atelier concierge will issue private SWIFT / Fedwire instructions</span>
            </div>
          </label>
          <label class="payment-option-card">
            <input type="radio" name="payment_method" value="private_client">
            <div>
              <strong>Private Client Account</strong>
              <span>Direct settlement through your designated Aurélia Ambassador</span>
            </div>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block mt-2">
          <span class="material-symbols-outlined">verified_user</span>
          <span>Complete Acquisition — <?= e(format_price($totals['total'])) ?></span>
        </button>
      </form>

      <!-- Right Summary -->
      <aside class="checkout-summary-card">
        <h3>In Your Coffret (<?= $totals['item_count'] ?>)</h3>
        <div class="checkout-mini-list">
          <?php foreach ($items as $item): ?>
            <div class="checkout-mini-item">
              <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>">
              <div class="checkout-mini-info">
                <strong><?= e($item['name']) ?></strong>
                <span><?= e($item['metal_type']) ?> · Size <?= e($item['selected_size']) ?> × <?= (int) $item['quantity'] ?></span>
                <?php if (!empty($item['engraving_note'])): ?>
                  <span class="mini-engraving">Engraving: "<?= e($item['engraving_note']) ?>"</span>
                <?php endif; ?>
              </div>
              <span class="checkout-mini-price"><?= e(format_price(((float) $item['price']) * ((int) $item['quantity']))) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="summary-rows">
          <div class="summary-row">
            <span>Subtotal</span>
            <strong><?= e(format_price($totals['subtotal'])) ?></strong>
          </div>
          <div class="summary-row">
            <span>Insured Armored Delivery</span>
            <strong><?= $totals['shipping'] == 0.0 ? 'Complimentary' : e(format_price($totals['shipping'])) ?></strong>
          </div>
          <div class="summary-row">
            <span>Full Transit Insurance</span>
            <strong>Complimentary</strong>
          </div>
        </div>

        <div class="summary-total">
          <span>Total Due</span>
          <strong><?= e(format_price($totals['total'])) ?></strong>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
