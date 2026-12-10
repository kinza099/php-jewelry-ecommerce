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
      setQuickViewOpen(false);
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

  /* ------------------------------------------------------------------------
     10. Quick-View Luxury Modal
     ------------------------------------------------------------------------ */
  const qvOverlay = document.getElementById('quickViewModal');
  const qvClose = document.getElementById('quickViewClose');
  const qvImage = document.getElementById('qvImage');
  const qvKaratBadge = document.getElementById('qvKaratBadge');
  const qvGemBadge = document.getElementById('qvGemBadge');
  const qvMeta = document.getElementById('qvMeta');
  const qvTitle = document.getElementById('qvTitle');
  const qvPrice = document.getElementById('qvPrice');
  const qvDesc = document.getElementById('qvDesc');
  const qvMetal = document.getElementById('qvMetal');
  const qvKarat = document.getElementById('qvKarat');
  const qvGemstone = document.getElementById('qvGemstone');
  const qvCarat = document.getElementById('qvCarat');
  const qvDetailLink = document.getElementById('qvDetailLink');
  const qvAddBtn = document.getElementById('qvAddToBagBtn');

  function setQuickViewOpen(open) {
    if (!qvOverlay) return;
    qvOverlay.classList.toggle('is-open', open);
    qvOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
    document.body.style.overflow = open ? 'hidden' : '';
  }

  if (qvClose) qvClose.addEventListener('click', () => setQuickViewOpen(false));
  if (qvOverlay) {
    qvOverlay.addEventListener('click', (e) => {
      if (e.target === qvOverlay) setQuickViewOpen(false);
    });
  }

  document.querySelectorAll('[data-quick-view]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!qvOverlay) return;
      const d = btn.dataset;
      if (qvImage) {
        qvImage.src = d.image || '';
        qvImage.alt = d.name || '';
      }
      if (qvKaratBadge) qvKaratBadge.textContent = d.karat || '';
      if (qvGemBadge) qvGemBadge.textContent = d.gemstone || '';
      if (qvMeta) qvMeta.textContent = (d.collection || 'Aurélia Vault') + ' · SKU ' + (d.sku || '');
      if (qvTitle) qvTitle.textContent = d.name || '';
      if (qvPrice) qvPrice.textContent = d.price || '';
      if (qvDesc) qvDesc.textContent = d.description || '';
      if (qvMetal) qvMetal.textContent = d.metal || '—';
      if (qvKarat) qvKarat.textContent = d.karat || '—';
      if (qvGemstone) qvGemstone.textContent = d.gemstone || '—';
      if (qvCarat) qvCarat.textContent = d.carat || '—';
      if (qvDetailLink) qvDetailLink.href = 'jewelry.php?slug=' + encodeURIComponent(d.slug || '');
      if (qvAddBtn) {
        qvAddBtn.setAttribute('data-jewelry-id', d.id || '');
        qvAddBtn.setAttribute('data-name', d.name || '');
      }
      setQuickViewOpen(true);
    });
  });

  async function quickAddPiece(jewelryId, pieceName, triggerBtn) {
    if (!jewelryId) return;
    if (triggerBtn) triggerBtn.disabled = true;

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'add');
    formData.append('jewelry_id', jewelryId);
    formData.append('selected_size', 'Standard');
    formData.append('gift_box', '1');

    try {
      const res = await fetch('bag_action.php', {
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
        showToast(data.message || (pieceName + ' added to your shopping bag.'), 'shopping_bag');
        setQuickViewOpen(false);
      } else {
        showToast(data.message || 'Unable to add piece to bag.', 'error');
      }
    } catch (err) {
      showToast('Connection interrupted. Please try again.', 'error');
    } finally {
      if (triggerBtn) triggerBtn.disabled = false;
    }
  }

  document.querySelectorAll('[data-quick-add]').forEach((btn) => {
    btn.addEventListener('click', () => {
      quickAddPiece(btn.getAttribute('data-jewelry-id'), btn.getAttribute('data-name') || 'Creation', btn);
    });
  });

  if (qvAddBtn) {
    qvAddBtn.addEventListener('click', () => {
      quickAddPiece(qvAddBtn.getAttribute('data-jewelry-id'), qvAddBtn.getAttribute('data-name') || 'Creation', qvAddBtn);
    });
  }

  /* ------------------------------------------------------------------------
     11. Interactive Quick Metal Filter Pills
     ------------------------------------------------------------------------ */
  document.querySelectorAll('[data-metal-filter]').forEach((pill) => {
    pill.addEventListener('click', () => {
      const filterValue = pill.getAttribute('data-metal-filter') || 'all';
      const targetSelector = pill.getAttribute('data-filter-target');
      const grid = targetSelector ? document.querySelector(targetSelector) : null;
      if (!grid) return;

      const bar = pill.closest('.metal-filter-bar');
      if (bar) {
        bar.querySelectorAll('[data-metal-filter]').forEach((other) => {
          const active = other === pill;
          other.classList.toggle('is-active', active);
          other.setAttribute('aria-selected', active ? 'true' : 'false');
        });
      }

      const cards = grid.querySelectorAll('.product-card[data-metal]');
      let visibleCount = 0;
      cards.forEach((card) => {
        const cardMetal = card.getAttribute('data-metal') || '';
        const matches = filterValue === 'all' || cardMetal === filterValue;
        card.classList.toggle('is-filtered-out', !matches);
        if (matches) {
          visibleCount += 1;
          card.classList.remove('is-filter-reveal');
          void card.offsetWidth;
          card.classList.add('is-filter-reveal');
        }
      });

      let emptyMsg = grid.parentElement.querySelector('.metal-filter-empty');
      if (visibleCount === 0) {
        if (!emptyMsg) {
          emptyMsg = document.createElement('div');
          emptyMsg.className = 'empty-state-box metal-filter-empty';
          emptyMsg.innerHTML =
            '<span class="material-symbols-outlined empty-icon">diamond</span>' +
            '<h3>No Featured Pieces in This Metal</h3>' +
            '<p>Explore our complete vault or commission a bespoke creation in your preferred precious metal.</p>';
          grid.insertAdjacentElement('afterend', emptyMsg);
        }
        emptyMsg.style.display = 'block';
      } else if (emptyMsg) {
        emptyMsg.style.display = 'none';
      }
    });
  });
})();
