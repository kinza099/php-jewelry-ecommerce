<?php
/**
 * Storefront Footer
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);
?>
  </main>

  <footer class="site-footer">
    <div class="footer-authenticity-strip">
      <div class="container authenticity-grid">
        <div class="auth-pillar">
          <span class="material-symbols-outlined">verified</span>
          <div>
            <h4>GIA &amp; Hallmarked Purity</h4>
            <p>Every diamond and precious metal carries independent certification.</p>
          </div>
        </div>
        <div class="auth-pillar">
          <span class="material-symbols-outlined">local_shipping</span>
          <div>
            <h4>Insured Armored Courier</h4>
            <p>Complimentary fully insured delivery on orders above <?= e(format_price(FREE_INSURED_SHIPPING_THRESHOLD)) ?>.</p>
          </div>
        </div>
        <div class="auth-pillar">
          <span class="material-symbols-outlined">redeem</span>
          <div>
            <h4>Signature Presentation</h4>
            <p>Arrives in our velvet-lined ivory coffret with handwritten card.</p>
          </div>
        </div>
        <div class="auth-pillar">
          <span class="material-symbols-outlined">auto_awesome</span>
          <div>
            <h4>Lifetime Atelier Care</h4>
            <p>Annual ultrasonic cleaning and prong inspections at no charge.</p>
          </div>
        </div>
      </div>
    </div>

    <div class="container footer-main">
      <div class="footer-brand-col">
        <a href="index.php" class="brand-logo">
          <span class="brand-wordmark">AURÉLIA</span>
          <span class="brand-sub">FINE JEWELRY</span>
        </a>
        <p class="footer-story">
          Founded between Place Vendôme and Fifth Avenue, Aurélia crafts architectural fine jewelry from recycled 18K gold, 950 platinum, and ethically sourced natural gemstones.
        </p>
        <p class="footer-contact">
          <span class="material-symbols-outlined">call</span> <?= e(APP_PHONE) ?><br>
          <span class="material-symbols-outlined">mail</span> <?= e(APP_EMAIL) ?>
        </p>
      </div>

      <div class="footer-col">
        <h5>Collections</h5>
        <ul>
          <li><a href="collections.php?collection=bridal-engagement">Bridal &amp; Engagement</a></li>
          <li><a href="collections.php?collection=rings">Fine Rings</a></li>
          <li><a href="collections.php?collection=necklaces">Necklaces &amp; Rivières</a></li>
          <li><a href="collections.php?collection=earrings">Earrings</a></li>
          <li><a href="collections.php?collection=bracelets">Bracelets &amp; Cuffs</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Client Care &amp; Services</h5>
        <ul>
          <li><a href="bespoke.php">Bespoke Atelier</a></li>
          <li><a href="collections.php?metal=Platinum">Platinum &amp; Gold Guide</a></li>
          <li><a href="collections.php?gemstone=Diamond">Diamond Certification</a></li>
          <li><a href="account.php">Order Tracking</a></li>
          <li><a href="wishlist.php">Saved Wishlist</a></li>
        </ul>
      </div>

      <div class="footer-col footer-newsletter">
        <h5>The Maison Journal</h5>
        <p>Receive private invitations to high-jewelry previews and archival releases.</p>
        <form class="newsletter-form" id="newsletterForm">
          <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
          <button type="submit" class="btn btn-primary">Join</button>
        </form>
        <p class="newsletter-note">Private client communications only. Unsubscribe at any time.</p>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
        <div class="footer-legal-links">
          <span>Conflict-Free Kimberley Process Certified</span>
          <span>·</span>
          <span>Paris · New York · Geneva</span>
        </div>
      </div>
    </div>
  </footer>

  <!-- Toast Notification Stack -->
  <div class="toast-container" id="toastContainer" aria-live="polite"></div>

  <script src="assets/js/app.js"></script>
</body>
</html>
