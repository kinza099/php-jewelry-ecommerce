<?php
/**
 * Bespoke Atelier & Bridal Consultation Inquiry Page
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$errors = [];
$submitted = false;

$userDefaults = [
    'full_name' => current_user()['full_name'] ?? '',
    'email'     => current_user()['email'] ?? '',
    'phone'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $fullName          = trim((string) ($_POST['full_name'] ?? ''));
    $email             = trim((string) ($_POST['email'] ?? ''));
    $phone             = trim((string) ($_POST['phone'] ?? ''));
    $inquiryType       = (string) ($_POST['inquiry_type'] ?? 'Bespoke Engagement Ring');
    $preferredMetal    = trim((string) ($_POST['preferred_metal'] ?? ''));
    $preferredGemstone = trim((string) ($_POST['preferred_gemstone'] ?? ''));
    $budgetRange       = trim((string) ($_POST['budget_range'] ?? ''));
    $preferredDate     = trim((string) ($_POST['preferred_date'] ?? ''));
    $notes             = trim((string) ($_POST['notes'] ?? ''));

    $validTypes = [
        'Bespoke Engagement Ring',
        'Custom High Jewelry',
        'Heirloom Redesign',
        'Private Atelier Appointment',
    ];
    if (!in_array($inquiryType, $validTypes, true)) {
        $inquiryType = 'Bespoke Engagement Ring';
    }

    if ($fullName === '') $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($notes) < 15) $errors[] = 'Please share a brief description of your vision (at least 15 characters).';

    $dateValue = null;
    if ($preferredDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $preferredDate)) {
        $dateValue = $preferredDate;
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO custom_inquiries (
                user_id, full_name, email, phone, inquiry_type,
                preferred_metal, preferred_gemstone, budget_range, preferred_date, notes, status
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            current_user_id(),
            $fullName,
            $email,
            $phone !== '' ? $phone : null,
            $inquiryType,
            $preferredMetal !== '' ? $preferredMetal : null,
            $preferredGemstone !== '' ? $preferredGemstone : null,
            $budgetRange !== '' ? $budgetRange : null,
            $dateValue,
            $notes,
            'new',
        ]);
        $submitted = true;
    } else {
        $userDefaults = [
            'full_name' => $fullName,
            'email'     => $email,
            'phone'     => $phone,
        ];
    }
}

$pageTitle = 'Bespoke Atelier & Private Consultations';
$activeNav = 'bespoke';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Haute Joaillerie Sur-Mesure</span>
    <h1>The Bespoke Atelier</h1>
    <p class="page-banner-desc">Collaborate privately with our master gemologists and goldsmiths in Paris, New York, or via private video salon to bring a singular creation to life.</p>
  </div>
</section>

<section class="section">
  <div class="container bespoke-layout">
    <!-- Left Process Editorial -->
    <div class="bespoke-editorial">
      <span class="eyebrow">The Four-Stage Commission</span>
      <h2>From Loose Stone to Heirloom</h2>
      <div class="bespoke-steps">
        <div class="bespoke-step">
          <span class="step-num">01</span>
          <div>
            <h4>Private Gemological Consultation</h4>
            <p>Review rare GIA-certified diamonds, Colombian emeralds, Burmese rubies, and Ceylon sapphires curated exclusively to your brief.</p>
          </div>
        </div>
        <div class="bespoke-step">
          <span class="step-num">02</span>
          <div>
            <h4>Gouache Illustration &amp; 3D Wax Model</h4>
            <p>Our designers present hand-painted sketches and a true-scale architectural wax prototype for your approval.</p>
          </div>
        </div>
        <div class="bespoke-step">
          <span class="step-num">03</span>
          <div>
            <h4>Master Goldsmith Forging</h4>
            <p>Each prong, gallery, and hidden pavé detail is hand-forged and set in 18K gold or 950 platinum over 4–6 weeks.</p>
          </div>
        </div>
        <div class="bespoke-step">
          <span class="step-num">04</span>
          <div>
            <h4>Hallmarking &amp; Private Presentation</h4>
            <p>Delivered in a numbered presentation coffret with lifetime atelier care and full provenance documentation.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Inquiry Form -->
    <div class="bespoke-form-card">
      <?php if ($submitted): ?>
        <div class="empty-state-box">
          <span class="material-symbols-outlined empty-icon">verified</span>
          <h3>Your Bespoke Brief Has Been Received</h3>
          <p>An Aurélia Senior Gemologist will respond personally within 24 hours to arrange your private consultation.</p>
          <div class="empty-actions">
            <a href="collections.php" class="btn btn-primary">Explore Ready-to-Wear Pieces</a>
            <a href="index.php" class="btn btn-outline">Return Home</a>
          </div>
        </div>
      <?php else: ?>
        <h3>Request a Private Consultation</h3>
        <p class="form-intro">Share your initial inspiration below. All inquiries are handled in strict confidence.</p>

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

        <form method="post" action="bespoke.php">
          <?= csrf_field() ?>

          <div class="form-grid-2">
            <div class="form-group">
              <label for="bespokeName">Full Name *</label>
              <input type="text" id="bespokeName" name="full_name" required value="<?= e($userDefaults['full_name']) ?>">
            </div>
            <div class="form-group">
              <label for="bespokeEmail">Email Address *</label>
              <input type="email" id="bespokeEmail" name="email" required value="<?= e($userDefaults['email']) ?>">
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label for="bespokePhone">Telephone</label>
              <input type="tel" id="bespokePhone" name="phone" value="<?= e($userDefaults['phone']) ?>" placeholder="+1 (212) 555-0190">
            </div>
            <div class="form-group">
              <label for="inquiryType">Commission Type *</label>
              <select id="inquiryType" name="inquiry_type">
                <option value="Bespoke Engagement Ring">Bespoke Engagement Ring</option>
                <option value="Custom High Jewelry">Custom High Jewelry</option>
                <option value="Heirloom Redesign">Heirloom Redesign</option>
                <option value="Private Atelier Appointment">Private Atelier Appointment</option>
              </select>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label for="preferredMetal">Preferred Metal</label>
              <select id="preferredMetal" name="preferred_metal">
                <option value="">Undecided / Advise Me</option>
                <?php foreach (METAL_TYPES as $metal): ?>
                  <option value="<?= e($metal) ?>"><?= e($metal) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="preferredGemstone">Preferred Gemstone</label>
              <select id="preferredGemstone" name="preferred_gemstone">
                <option value="">Undecided / Advise Me</option>
                <?php foreach (GEMSTONE_TYPES as $gem): ?>
                  <option value="<?= e($gem) ?>"><?= e($gem) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label for="budgetRange">Estimated Budget</label>
              <select id="budgetRange" name="budget_range">
                <option value="$5,000 – $10,000">$5,000 – $10,000</option>
                <option value="$10,000 – $25,000" selected>$10,000 – $25,000</option>
                <option value="$25,000 – $50,000">$25,000 – $50,000</option>
                <option value="$50,000+">$50,000+</option>
              </select>
            </div>
            <div class="form-group">
              <label for="preferredDate">Preferred Consultation Date</label>
              <input type="date" id="preferredDate" name="preferred_date" min="<?= date('Y-m-d') ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="bespokeNotes">Your Vision &amp; Inspiration *</label>
            <textarea id="bespokeNotes" name="notes" rows="4" required placeholder="Describe desired stone cut, silhouette, occasion, or heirloom details..."><?= e($_POST['notes'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block">
            <span class="material-symbols-outlined">send</span>
            <span>Submit Bespoke Inquiry</span>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
