/**
 * Aurélia Fine Jewelry — Interactive Storefront & Atelier JS
 * Theme Persistence · AJAX Wishlist & Bag · Size Selector · Search Overlay · Accordion
 */

(function () {
  'use strict';

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  /* ------------------------------------------------------------------------
     1. Light / Dark Mode Toggle (Persisted in localStorage)
     ------------------------------------------------------------------------ */
  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const html = document.documentElement;
      const current = html.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      const next = current === 'dark' ? 'light' : 'dark';
      html.setAttribute('data-theme', next);
      try {
        localStorage.setItem('aurelia_theme', next);
      } catch (e) {}
    });
  }

  /* ------------------------------------------------------------------------
     2. Luxury Toast Notifications
     ------------------------------------------------------------------------ */
  function showToast(message, icon = 'verified') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.innerHTML =
      '<span class="material-symbols-outlined">' + icon + '</span>' +
      '<span></span>';
    toast.querySelector('span:last-child').textContent = message;

    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(8px)';
      toast.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
      setTimeout(() => toast.remove(), 260);
    }, 3400);
  }

  function updateBadge(id, count) {
    const el = document.getElementById(id);
    if (!el) return;
    const n = parseInt(count, 10) || 0;
    el.textContent = String(n);
    el.classList.toggle('is-hidden', n <= 0);
  }

  /* ------------------------------------------------------------------------
     3. Mobile Navigation Drawer
     ------------------------------------------------------------------------ */
  const mobileDrawer = document.getElementById('mobileDrawer');
  const mobileMenuToggle = document.getElementById('mobileMenuToggle');
  const mobileMenuClose = document.getElementById('mobileMenuClose');

  function setDrawerOpen(open) {
    if (!mobileDrawer) return;
    mobileDrawer.classList.toggle('is-open', open);
    mobileDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
  }

  if (mobileMenuToggle) mobileMenuToggle.addEventListener('click', () => setDrawerOpen(true));
  if (mobileMenuClose) mobileMenuClose.addEventListener('click', () => setDrawerOpen(false));
  if (mobileDrawer) {
    mobileDrawer.addEventListener('click', (e) => {
      if (e.target === mobileDrawer) setDrawerOpen(false);
    });
  }

  /* ------------------------------------------------------------------------
     4. Search Overlay
     ------------------------------------------------------------------------ */
  const searchOverlay = document.getElementById('searchOverlay');
  const searchToggle = document.getElementById('searchToggle');
  const searchClose = document.getElementById('searchClose');
  const searchInput = document.getElementById('searchOverlayInput');

  function setSearchOpen(open) {
    if (!searchOverlay) return;
    searchOverlay.classList.toggle('is-open', open);
    searchOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (open && searchInput) {
      setTimeout(() => searchInput.focus(), 80);
    }
  }

  if (searchToggle) searchToggle.addEventListener('click', () => setSearchOpen(true));
  if (searchClose) searchClose.addEventListener('click', () => setSearchOpen(false));
  if (searchOverlay) {
    searchOverlay.addEventListener('click', (e) => {
      if (e.target === searchOverlay) setSearchOpen(false);
    });
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      setSearchOpen(false);
      setDrawerOpen(false);
    }
  });

  /* ------------------------------------------------------------------------
     5. Interactive Ring / Bracelet Size Selector
     ------------------------------------------------------------------------ */
  const sizeInput = document.getElementById('selectedSizeInput');
  const sizeReadout = document.getElementById('selectedSizeReadout');
  const sizeButtons = document.querySelectorAll('[data-size-option]');

  if (sizeButtons.length && sizeInput) {
    sizeButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const val = btn.getAttribute('data-size-option') || 'Standard';
        sizeInput.value = val;
        if (sizeReadout) sizeReadout.textContent = val;

        sizeButtons.forEach((other) => {
          const selected = other === btn;
          other.classList.toggle('is-selected', selected);
          other.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
      });
    });
  }

  /* ------------------------------------------------------------------------
     6. Care & Provenance Accordion
     ------------------------------------------------------------------------ */
  document.querySelectorAll('.accordion-trigger').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const item = trigger.closest('.accordion-item');
      if (!item) return;
      const willOpen = !item.classList.contains('is-open');
      item.classList.toggle('is-open', willOpen);
      trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  });

  /* ------------------------------------------------------------------------
     7. AJAX Wishlist Toggle
     ------------------------------------------------------------------------ */
  document.querySelectorAll('[data-wishlist-toggle]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const jewelryId = btn.getAttribute('data-jewelry-id');
      if (!jewelryId) return;

      const formData = new FormData();
      formData.append('csrf_token', csrfToken);
      formData.append('action', 'toggle');
      formData.append('jewelry_id', jewelryId);

      try {
        const res = await fetch('wishlist_action.php', {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfToken,
            'Accept': 'application/json',
          },
          body: formData,
        });
        const data = await res.json();

        if (data.require_auth) {
          showToast(data.message || 'Please sign in to curate your wishlist.', 'person');
          setTimeout(() => {
            window.location.href = data.redirect || 'login.php';
          }, 900);
          return;
        }

        if (data.success) {
          const isSaved = Boolean(data.saved);
          document.querySelectorAll('[data-wishlist-toggle][data-jewelry-id="' + jewelryId + '"]').forEach((el) => {
            el.classList.toggle('is-saved', isSaved);
            const labelSpan = el.querySelector('span:not(.material-symbols-outlined)');
            if (labelSpan) labelSpan.textContent = isSaved ? 'Saved' : 'Wishlist';
          });
          updateBadge('wishlistBadge', data.wishlist_count);
          showToast(data.message, isSaved ? 'favorite' : 'heart_broken');
        } else {
          showToast(data.message || 'Unable to update wishlist.', 'error');
        }
      } catch (err) {
        showToast('Connection interrupted. Please try again.', 'error');
      }
    });
  });

  /* ------------------------------------------------------------------------
     8. AJAX Add to Shopping Bag
     ------------------------------------------------------------------------ */
  const addToBagForm = document.getElementById('addToBagForm');
  if (addToBagForm) {
    addToBagForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = addToBagForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      try {
        const formData = new FormData(addToBagForm);
        const res = await fetch(addToBagForm.action, {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfToken,
            'Accept': 'application/json',
          },
          body: formData,
        });
        const data = await res.json();

        if (data.success) {
          updateBadge('bagBadge', data.bag_count);
          showToast(data.message || 'Added to your shopping bag.', 'shopping_bag');
        } else {
          showToast(data.message || 'Unable to add piece to bag.', 'error');
        }
      } catch (err) {
        addToBagForm.submit();
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  /* ------------------------------------------------------------------------
     9. Maison Journal Newsletter Feedback
     ------------------------------------------------------------------------ */
  const newsletterForm = document.getElementById('newsletterForm');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const input = newsletterForm.querySelector('input[type="email"]');
      if (input && input.value.trim() !== '') {
        showToast('Thank you for joining The Maison Journal.', 'mail');
        input.value = '';
      }
    });
  }
})();
