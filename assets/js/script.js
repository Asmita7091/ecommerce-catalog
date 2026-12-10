/**
 * Wishlist Store — Core JavaScript Interactions
 * Features:
 * - Responsive Hero Carousel (auto-slide, pause on hover, indicators)
 * - Quick-View Modal via AJAX
 * - Dynamic Wishlist Heart Toggle & Badge Sync
 * - Mobile Navigation Drawer & Department Toggle
 * - Toast Notification Helper
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  /* ==========================================================================
     1. HERO CAROUSEL IMPLEMENTATION
     ========================================================================== */
  const carouselWrap = document.querySelector('.hero-carousel-wrap');
  if (carouselWrap) {
    const slides = carouselWrap.querySelectorAll('.hero-slide');
    const dots = carouselWrap.querySelectorAll('.carousel-dot');
    const prevBtn = carouselWrap.querySelector('.carousel-prev-btn');
    const nextBtn = carouselWrap.querySelector('.carousel-next-btn');

    let currentSlide = 0;
    let slideInterval = null;
    const intervalTime = 5000; // 5 seconds

    function goToSlide(index) {
      if (slides.length === 0) return;
      slides[currentSlide].classList.remove('active');
      if (dots[currentSlide]) dots[currentSlide].classList.remove('active');

      currentSlide = (index + slides.length) % slides.length;

      slides[currentSlide].classList.add('active');
      if (dots[currentSlide]) dots[currentSlide].classList.add('active');
    }

    function nextSlide() {
      goToSlide(currentSlide + 1);
    }

    function prevSlide() {
      goToSlide(currentSlide - 1);
    }

    function startAutoSlide() {
      if (!slideInterval && slides.length > 1) {
        slideInterval = setInterval(nextSlide, intervalTime);
      }
    }

    function pauseAutoSlide() {
      if (slideInterval) {
        clearInterval(slideInterval);
        slideInterval = null;
      }
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        nextSlide();
        pauseAutoSlide();
        startAutoSlide();
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        prevSlide();
        pauseAutoSlide();
        startAutoSlide();
      });
    }

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', function () {
        goToSlide(idx);
        pauseAutoSlide();
        startAutoSlide();
      });
    });

    // Pause on mouse hover for accessibility
    carouselWrap.addEventListener('mouseenter', pauseAutoSlide);
    carouselWrap.addEventListener('mouseleave', startAutoSlide);

    startAutoSlide();
  }

  /* ==========================================================================
     2. QUICK VIEW MODAL
     ========================================================================== */
  const quickViewModal = document.getElementById('quick-view-modal');
  const quickViewContent = document.getElementById('quick-view-content');
  const quickViewClose = document.getElementById('quick-view-close');

  function openQuickView(productId) {
    if (!quickViewModal || !quickViewContent) return;

    quickViewModal.classList.add('show');
    quickViewModal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    quickViewContent.innerHTML = `
      <div style="padding: 3rem; text-align: center; color: var(--navy-dark); font-weight: 600;">
        <i class="fa-solid fa-circle-notch fa-spin" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem; display: block;"></i>
        Loading product details...
      </div>
    `;

    fetch(`quick-view.php?id=${encodeURIComponent(productId)}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(res => res.json())
      .then(data => {
        if (!data.success || !data.product) {
          quickViewContent.innerHTML = `
            <div style="padding: 2rem; text-align: center; color: var(--danger);">
              <i class="fa-solid fa-circle-exclamation" style="font-size: 2rem; margin-bottom: 0.5rem; display: block;"></i>
              ${data.error || 'Unable to load product.'}
            </div>
          `;
          return;
        }

        const p = data.product;
        const colors = Array.isArray(p.colors) && p.colors.length ? p.colors : [];
        const sizes = Array.isArray(p.sizes) && p.sizes.length ? p.sizes : ['Free Size'];
        const firstColor = colors[0] || { value: '#1E293B', hex: '#1E293B', name: 'Midnight Navy', theme_btn: '#1E293B', theme_hover: '#0F172A', theme_soft: 'rgba(30,41,59,0.1)', theme_border: 'rgba(30,41,59,0.35)' };
        const firstSize = sizes[0] || '';

        const colorSwatchesHtml = colors.length ? `
          <div style="margin-bottom: 0.9rem;">
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.45rem;">
              <span style="font-size:0.82rem; font-weight:700; color:#0F172A;">Color</span>
              <span class="pdp-selected-color-pill" id="qv-selected-color-pill">
                <span class="pdp-selected-color-dot" id="qv-selected-color-dot" style="background:${escapeHtml(firstColor.hex)};"></span>
                <span id="qv-selected-color-name">${escapeHtml(firstColor.name)}</span>
              </span>
            </div>
            <div style="display:flex; gap:0.55rem; flex-wrap:wrap;" id="qv-color-swatches">
              ${colors.map((c, idx) => `
                <button type="button"
                  class="pdp-color-circle qv-color-btn ${idx === 0 ? 'active' : ''}"
                  style="width:28px; height:28px; background-color:${escapeHtml(c.hex)};"
                  data-color="${escapeHtml(c.value)}"
                  data-color-name="${escapeHtml(c.name)}"
                  data-theme-hex="${escapeHtml(c.hex)}"
                  data-theme-btn="${escapeHtml(c.theme_btn)}"
                  data-theme-hover="${escapeHtml(c.theme_hover)}"
                  data-theme-accent="${escapeHtml(c.theme_accent || c.theme_btn)}"
                  data-theme-soft="${escapeHtml(c.theme_soft)}"
                  data-theme-border="${escapeHtml(c.theme_border)}"
                  title="${escapeHtml(c.name)}"
                  aria-label="Color ${escapeHtml(c.name)}"></button>
              `).join('')}
            </div>
          </div>
        ` : '';

        const sizeSwatchesHtml = `
          <div style="margin-bottom: 1.1rem;">
            <span style="display:block; font-size:0.82rem; font-weight:700; color:#0F172A; margin-bottom:0.45rem;">Size</span>
            <div style="display:flex; gap:0.45rem; flex-wrap:wrap;" id="qv-size-swatches">
              ${sizes.map((sz, idx) => `
                <button type="button"
                  class="pdp-size-circle qv-size-btn ${idx === 0 ? 'active' : ''}"
                  style="min-width:38px; height:34px; font-size:0.78rem; padding:0 11px;"
                  data-size="${escapeHtml(sz)}">${escapeHtml(sz)}</button>
              `).join('')}
            </div>
          </div>
        `;

        quickViewContent.innerHTML = `
          <div class="quick-view-content-grid" id="qv-theme-root" style="
            --pdp-theme: ${escapeHtml(firstColor.hex)};
            --pdp-theme-btn: ${escapeHtml(firstColor.theme_btn)};
            --pdp-theme-hover: ${escapeHtml(firstColor.theme_hover)};
            --pdp-theme-accent: ${escapeHtml(firstColor.theme_accent || firstColor.theme_btn)};
            --pdp-theme-btn-text: #FFFFFF;
            --pdp-theme-soft: ${escapeHtml(firstColor.theme_soft)};
            --pdp-theme-border: ${escapeHtml(firstColor.theme_border)};
          ">
            <div class="quick-view-img-box" style="border: 2px solid var(--pdp-theme-border); background: radial-gradient(circle at 50% 45%, var(--pdp-theme-soft) 0%, #FAFAFA 80%); border-radius: 10px; transition: all 0.25s ease;">
              <img src="${p.image_url}" alt="${escapeHtml(p.name)}">
            </div>

            <div style="display: flex; flex-direction: column;">
              <span style="font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); font-weight: 600; margin-bottom: 0.25rem;">
                ${escapeHtml(p.subcategory || p.category_name)}${p.brand ? ` &bull; <strong style="color: var(--primary);">${escapeHtml(p.brand)}</strong>` : ''}
              </span>
              <h2 style="font-size: 1.45rem; margin-bottom: 0.5rem; line-height: 1.3;">
                ${escapeHtml(p.name)}
              </h2>

              <div class="price-stack" style="margin: 0.5rem 0 0.85rem;">
                <span class="price-current" style="font-size: 1.6rem;">${p.price_formatted}</span>
                ${p.original_price_formatted ? `<span class="price-original" style="font-size: 1.1rem;">${p.original_price_formatted}</span>` : ''}
                ${p.badge ? `<span class="badge-discount">${escapeHtml(p.badge)}</span>` : ''}
              </div>

              <div style="margin-bottom: 0.85rem;">
                ${p.stock > 0 
                  ? `<span class="stock-badge in-stock"><i class="fa-solid fa-check"></i> In Stock (${p.stock} available)</span>` 
                  : `<span class="stock-badge out-stock"><i class="fa-solid fa-xmark"></i> Out of Stock</span>`}
              </div>

              <p style="font-size: 0.88rem; color: var(--text-main); line-height: 1.5; margin-bottom: 1rem;">
                ${escapeHtml(p.short_description || p.description.substring(0, 150) + '...')}
              </p>

              ${colorSwatchesHtml}
              ${sizeSwatchesHtml}

              <!-- Add to Cart Form inside Quick View -->
              <form action="cart.php" method="POST" style="margin-bottom: 1rem;">
                <input type="hidden" name="csrf_token" value="${p.csrf_token}">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="${p.id}">
                <input type="hidden" name="color" id="qv-selected-color-field" value="${escapeHtml(firstColor.value)}">
                <input type="hidden" name="size" id="qv-selected-size-field" value="${escapeHtml(firstSize)}">

                <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                  <div class="qty-control-group">
                    <button type="button" class="qty-btn" onclick="let input=this.nextElementSibling; if(input.value>1) input.value--;">-</button>
                    <input type="number" name="quantity" value="1" min="1" max="${p.stock}" class="qty-input">
                    <button type="button" class="qty-btn" onclick="let input=this.previousElementSibling; if(input.value<${p.stock}) input.value++;">+</button>
                  </div>

                  <button type="submit" class="btn btn-primary" ${p.stock <= 0 ? 'disabled' : ''} style="flex: 1; height: 44px; background: var(--pdp-theme-btn, var(--primary)); border-color: var(--pdp-theme-btn, var(--primary)); transition: all 0.25s ease;">
                    <i class="fa-solid fa-cart-shopping"></i> Add to Cart
                  </button>
                </div>
              </form>

              <div style="margin-top: auto; padding-top: 1rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center;">
                <a href="${p.product_url}" class="btn btn-outline btn-sm">
                  Full Details <i class="fa-solid fa-arrow-right"></i>
                </a>

                <button type="button" class="btn btn-ghost btn-sm wishlist-toggle-btn ${p.in_wishlist ? 'text-danger' : ''}" data-product-id="${p.id}">
                  <i class="${p.in_wishlist ? 'fa-solid' : 'fa-regular'} fa-heart"></i>
                  <span>${p.in_wishlist ? 'Saved in Wishlist' : 'Add to Wishlist'}</span>
                </button>
              </div>
            </div>
          </div>
        `;

        // Bind Quick View Color & Size interactions
        const qvRoot = document.getElementById('qv-theme-root');
        const qvColorField = document.getElementById('qv-selected-color-field');
        const qvColorName = document.getElementById('qv-selected-color-name');
        const qvColorDot = document.getElementById('qv-selected-color-dot');
        quickViewContent.querySelectorAll('.qv-color-btn').forEach(btn => {
          btn.addEventListener('click', function () {
            quickViewContent.querySelectorAll('.qv-color-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            if (qvColorField) qvColorField.value = this.getAttribute('data-color') || '';
            if (qvColorName) qvColorName.textContent = this.getAttribute('data-color-name') || '';
            if (qvColorDot) qvColorDot.style.backgroundColor = this.getAttribute('data-theme-hex') || '';
            if (qvRoot) {
              qvRoot.style.setProperty('--pdp-theme', this.getAttribute('data-theme-hex') || '#1E293B');
              qvRoot.style.setProperty('--pdp-theme-btn', this.getAttribute('data-theme-btn') || '#1E293B');
              qvRoot.style.setProperty('--pdp-theme-hover', this.getAttribute('data-theme-hover') || '#0F172A');
              qvRoot.style.setProperty('--pdp-theme-accent', this.getAttribute('data-theme-accent') || '#0F172A');
              qvRoot.style.setProperty('--pdp-theme-soft', this.getAttribute('data-theme-soft') || 'rgba(15,23,42,0.1)');
              qvRoot.style.setProperty('--pdp-theme-border', this.getAttribute('data-theme-border') || 'rgba(15,23,42,0.3)');
            }
          });
        });
        const qvSizeField = document.getElementById('qv-selected-size-field');
        quickViewContent.querySelectorAll('.qv-size-btn').forEach(btn => {
          btn.addEventListener('click', function () {
            quickViewContent.querySelectorAll('.qv-size-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            if (qvSizeField) qvSizeField.value = this.getAttribute('data-size') || '';
          });
        });
      })
      .catch(err => {
        quickViewContent.innerHTML = `
          <div style="padding: 2rem; text-align: center; color: var(--danger);">
            <i class="fa-solid fa-triangle-exclamation" style="font-size: 2rem; margin-bottom: 0.5rem; display: block;"></i>
            Failed to connect to server.
          </div>
        `;
      });
  }

  function closeQuickView() {
    if (quickViewModal) {
      quickViewModal.classList.remove('show');
      quickViewModal.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }
  }

  if (quickViewClose) {
    quickViewClose.addEventListener('click', closeQuickView);
  }

  if (quickViewModal) {
    quickViewModal.addEventListener('click', function (e) {
      if (e.target === quickViewModal) {
        closeQuickView();
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && quickViewModal && quickViewModal.classList.contains('show')) {
      closeQuickView();
    }
  });

  // Attach quick view triggers site-wide
  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('.quick-view-btn');
    if (trigger) {
      e.preventDefault();
      const pid = trigger.getAttribute('data-product-id');
      if (pid) {
        openQuickView(pid);
      }
    }
  });

  /* ==========================================================================
     3. WISHLIST TOGGLE AJAX & BADGE SYNCHRONIZATION
     ========================================================================== */
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.wishlist-toggle-btn');
    if (!btn) return;

    e.preventDefault();
    const productId = btn.getAttribute('data-product-id');
    if (!productId) return;

    // Send AJAX request
    fetch('wishlist.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: `product_id=${encodeURIComponent(productId)}&ajax=1`
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const isAdded = data.status === 'added';

          // Update this button icon and state
          const icon = btn.querySelector('i');
          if (icon) {
            if (isAdded) {
              icon.classList.remove('fa-regular');
              icon.classList.add('fa-solid');
            } else {
              icon.classList.remove('fa-solid');
              icon.classList.add('fa-regular');
            }
          }

          if (btn.classList.contains('action-icon-btn')) {
            if (isAdded) {
              btn.classList.add('in-wishlist');
            } else {
              btn.classList.remove('in-wishlist');
            }
          }

          // Also update all matching buttons across the page with same product-id
          document.querySelectorAll(`.wishlist-toggle-btn[data-product-id="${productId}"]`).forEach(otherBtn => {
            const oIcon = otherBtn.querySelector('i');
            if (oIcon) {
              if (isAdded) {
                oIcon.classList.remove('fa-regular');
                oIcon.classList.add('fa-solid');
              } else {
                oIcon.classList.remove('fa-solid');
                oIcon.classList.add('fa-regular');
              }
            }
            if (otherBtn.classList.contains('action-icon-btn')) {
              if (isAdded) otherBtn.classList.add('in-wishlist');
              else otherBtn.classList.remove('in-wishlist');
            }
          });

          // Update Header Wishlist Count Badge
          document.querySelectorAll('.header-wishlist-badge, .header-wishlist-count').forEach(badge => {
            badge.textContent = data.count;
            if (data.count > 0) {
              badge.classList.remove('badge-empty');
            } else {
              badge.classList.add('badge-empty');
            }
          });

          showToast(data.message || (isAdded ? 'Saved to Wishlist!' : 'Removed from Wishlist.'), 'success');
        } else {
          showToast(data.error || 'Could not update wishlist.', 'error');
        }
      })
      .catch(() => {
        showToast('Network error while updating wishlist.', 'error');
      });
  });

  /* ==========================================================================
     4. MOBILE NAVIGATION DRAWER & DEPARTMENT TOGGLES
     ========================================================================== */
  const mobileToggleBtn = document.getElementById('mobile-menu-trigger');
  const drawer = document.getElementById('mobile-navigation-drawer');
  const drawerOverlay = document.getElementById('mobile-drawer-overlay');
  const drawerCloseBtn = document.getElementById('drawer-close-btn');

  function openDrawer() {
    if (drawer) drawer.classList.add('active');
    if (drawerOverlay) drawerOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeDrawer() {
    if (drawer) drawer.classList.remove('active');
    if (drawerOverlay) drawerOverlay.classList.remove('active');
    document.body.style.overflow = '';
  }

  const mobBottomCategoriesBtn = document.getElementById('mob-bottom-categories-trigger');
  if (mobileToggleBtn) mobileToggleBtn.addEventListener('click', openDrawer);
  if (mobBottomCategoriesBtn) mobBottomCategoriesBtn.addEventListener('click', openDrawer);
  if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
  if (drawerOverlay) drawerOverlay.addEventListener('click', closeDrawer);

  // Department Sidebar Toggle on smaller screens
  const deptToggle = document.getElementById('department-menu-toggle');
  const categorySidebar = document.querySelector('.category-sidebar');
  if (deptToggle && categorySidebar) {
    deptToggle.addEventListener('click', function () {
      categorySidebar.classList.toggle('show-mobile');
    });
  }

  /* ==========================================================================
     5. TOAST NOTIFICATION HELPER
     ========================================================================== */
  function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    const icon = type === 'success' ? '<i class="fa-solid fa-circle-check" style="color: #34d399;"></i>' : '<i class="fa-solid fa-circle-info"></i>';
    toast.innerHTML = `${icon} <span>${escapeHtml(message)}</span>`;

    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(100%)';
      toast.style.transition = 'all 0.3s ease';
      setTimeout(() => toast.remove(), 300);
    }, 3500);
  }

  function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, function (m) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
      }[m];
    });
  }

  /* ==========================================================================
     6. PROMO COUNTDOWN TIMER
     ========================================================================== */
  const daysEl = document.getElementById('timer-days');
  const hoursEl = document.getElementById('timer-hours');
  const minsEl = document.getElementById('timer-mins');
  const secsEl = document.getElementById('timer-secs');

  if (daysEl && hoursEl && minsEl && secsEl) {
    let days = parseInt(daysEl.textContent, 10) || 1;
    let hours = parseInt(hoursEl.textContent, 10) || 15;
    let mins = parseInt(minsEl.textContent, 10) || 27;
    let secs = parseInt(secsEl.textContent, 10) || 60;

    setInterval(function () {
      secs--;
      if (secs < 0) {
        secs = 59;
        mins--;
        if (mins < 0) {
          mins = 59;
          hours--;
          if (hours < 0) {
            hours = 23;
            days--;
            if (days < 0) {
              days = 1;
            }
          }
        }
      }

      daysEl.textContent = String(days).padStart(2, '0');
      hoursEl.textContent = String(hours).padStart(2, '0');
      minsEl.textContent = String(mins).padStart(2, '0');
      secsEl.textContent = String(secs).padStart(2, '0');
    }, 1000);
  }

  /* ==========================================================================
     7. PRODUCT DETAILS PAGE (PDP) INTERACTIVE CONTROLS
     ========================================================================== */
  const mainProductImg = document.getElementById('main-product-image');
  const thumbsContainer = document.getElementById('pdp-thumbnails');
  const prevImgBtn = document.getElementById('gallery-prev-btn');
  const nextImgBtn = document.getElementById('gallery-next-btn');

  if (mainProductImg && thumbsContainer) {
    const thumbButtons = Array.from(thumbsContainer.querySelectorAll('.pdp-thumb-btn'));
    let activeIdx = 0;

    function setActiveImage(index) {
      if (thumbButtons.length === 0) return;
      activeIdx = (index + thumbButtons.length) % thumbButtons.length;
      const targetBtn = thumbButtons[activeIdx];
      const targetSrc = targetBtn.getAttribute('data-src');

      thumbButtons.forEach(btn => btn.classList.remove('active'));
      targetBtn.classList.add('active');

      mainProductImg.style.opacity = '0.35';
      setTimeout(() => {
        mainProductImg.src = targetSrc;
        mainProductImg.style.opacity = '1';
      }, 100);
    }

    thumbButtons.forEach((btn, idx) => {
      btn.addEventListener('click', function () {
        setActiveImage(idx);
      });
    });

    if (prevImgBtn) {
      prevImgBtn.addEventListener('click', function () {
        setActiveImage(activeIdx - 1);
      });
    }

    if (nextImgBtn) {
      nextImgBtn.addEventListener('click', function () {
        setActiveImage(activeIdx + 1);
      });
    }
  }

  // Color Swatch Selection & Live PDP Color Theme Switcher
  const pdpContainer = document.getElementById('pdp-container');
  const colorSwatches = document.querySelectorAll('#color-swatches-group .pdp-color-circle');
  const colorField = document.getElementById('selected-color-field');
  const colorNameEl = document.getElementById('selected-color-name');
  const colorDotEl = document.getElementById('selected-color-dot');
  colorSwatches.forEach(swatch => {
    swatch.addEventListener('click', function () {
      colorSwatches.forEach(s => s.classList.remove('active'));
      this.classList.add('active');
      if (colorField) {
        colorField.value = this.getAttribute('data-color') || '';
      }
      if (colorNameEl) {
        colorNameEl.textContent = this.getAttribute('data-color-name') || this.getAttribute('data-color') || '';
      }
      if (colorDotEl) {
        colorDotEl.style.backgroundColor = this.getAttribute('data-theme-hex') || this.getAttribute('data-color') || '';
      }
      if (pdpContainer) {
        const themeHex = this.getAttribute('data-theme-hex');
        const themeBtn = this.getAttribute('data-theme-btn');
        const themeHover = this.getAttribute('data-theme-hover');
        const themeAccent = this.getAttribute('data-theme-accent');
        const themeSoft = this.getAttribute('data-theme-soft');
        const themeBorder = this.getAttribute('data-theme-border');
        if (themeHex) pdpContainer.style.setProperty('--pdp-theme', themeHex);
        if (themeBtn) pdpContainer.style.setProperty('--pdp-theme-btn', themeBtn);
        if (themeHover) pdpContainer.style.setProperty('--pdp-theme-hover', themeHover);
        if (themeAccent) pdpContainer.style.setProperty('--pdp-theme-accent', themeAccent);
        if (themeSoft) pdpContainer.style.setProperty('--pdp-theme-soft', themeSoft);
        if (themeBorder) pdpContainer.style.setProperty('--pdp-theme-border', themeBorder);
      }
    });
  });

  // Size Swatch Selection
  const sizeSwatches = document.querySelectorAll('#size-swatches-group .pdp-size-circle');
  const sizeField = document.getElementById('selected-size-field');
  sizeSwatches.forEach(swatch => {
    swatch.addEventListener('click', function () {
      sizeSwatches.forEach(s => s.classList.remove('active'));
      this.classList.add('active');
      if (sizeField) {
        sizeField.value = this.getAttribute('data-size') || '';
      }
    });
  });

  // Quantity Stepper with Validation
  const qtyMinusBtn = document.getElementById('qty-minus-btn');
  const qtyPlusBtn = document.getElementById('qty-plus-btn');
  const qtyInput = document.getElementById('pdp-quantity-input');

  if (qtyMinusBtn && qtyPlusBtn && qtyInput) {
    const maxQty = parseInt(qtyInput.getAttribute('max') || '999', 10);
    const minQty = parseInt(qtyInput.getAttribute('min') || '1', 10);

    qtyMinusBtn.addEventListener('click', function () {
      let currentVal = parseInt(qtyInput.value, 10) || 1;
      if (currentVal > minQty) {
        qtyInput.value = currentVal - 1;
      }
    });

    qtyPlusBtn.addEventListener('click', function () {
      let currentVal = parseInt(qtyInput.value, 10) || 1;
      if (currentVal < maxQty) {
        qtyInput.value = currentVal + 1;
      } else {
        if (typeof showToast === 'function') {
          showToast(`Maximum available stock is ${maxQty}`, 'warning');
        }
      }
    });
  }

  // Accordion Sections Toggle
  const accordionHeaders = document.querySelectorAll('.pdp-accordion-header');
  accordionHeaders.forEach(header => {
    header.addEventListener('click', function () {
      const parentItem = this.closest('.pdp-accordion-item');
      if (!parentItem) return;

      const content = parentItem.querySelector('.pdp-accordion-content');
      const icon = parentItem.querySelector('.pdp-accordion-icon');
      const isOpen = parentItem.classList.contains('open');

      if (isOpen) {
        parentItem.classList.remove('open');
        this.setAttribute('aria-expanded', 'false');
        if (content) content.style.display = 'none';
        if (icon) icon.innerHTML = '&plus;';
      } else {
        parentItem.classList.add('open');
        this.setAttribute('aria-expanded', 'true');
        if (content) content.style.display = 'block';
        if (icon) icon.innerHTML = '&minus;';
      }
    });
  });

  // Customer Reviews Form Toggle & "Add Your Review" smooth scroll
  const toggleReviewBtn = document.getElementById('toggle-review-form-btn');
  const reviewFormCard = document.getElementById('pdp-review-form-wrap');
  const closeReviewFormBtn = document.getElementById('close-review-form-btn');
  const scrollToReviewLink = document.getElementById('scroll-to-reviews-link');
  const scrollToViewReviewsBtn = document.getElementById('scroll-to-view-reviews-btn');
  const toggleViewReviewsBtn = document.getElementById('toggle-view-reviews-btn');
  const viewAllReviewsToggleBtn = document.getElementById('view-all-reviews-toggle-btn');

  function ensureReviewsAccordionOpen() {
    const reviewsItem = document.getElementById('customer-reviews-section');
    if (reviewsItem && !reviewsItem.classList.contains('open')) {
      const header = reviewsItem.querySelector('.pdp-accordion-header');
      if (header) header.click();
    }
  }

  function openReviewForm() {
    ensureReviewsAccordionOpen();
    if (reviewFormCard) {
      reviewFormCard.style.display = 'block';
      setTimeout(() => {
        reviewFormCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const firstInput = reviewFormCard.querySelector('input:not([type="hidden"]), textarea, select');
        if (firstInput) firstInput.focus();
      }, 100);
    }
  }

  if (toggleReviewBtn && reviewFormCard) {
    toggleReviewBtn.addEventListener('click', function () {
      if (reviewFormCard.style.display === 'none' || reviewFormCard.style.display === '') {
        openReviewForm();
      } else {
        reviewFormCard.style.display = 'none';
      }
    });
  }

  if (closeReviewFormBtn && reviewFormCard) {
    closeReviewFormBtn.addEventListener('click', function () {
      reviewFormCard.style.display = 'none';
    });
  }

  if (scrollToReviewLink) {
    scrollToReviewLink.addEventListener('click', function (e) {
      e.preventDefault();
      openReviewForm();
    });
  }

  // View Reviews buttons (both top link and score block button)
  function handleViewReviewsAction(e) {
    if (e) e.preventDefault();
    ensureReviewsAccordionOpen();
    
    // Reveal all reviews if they are hidden
    const extraCards = document.querySelectorAll('.pdp-review-item-extra');
    extraCards.forEach(c => c.style.display = 'flex');
    if (viewAllReviewsToggleBtn) {
      viewAllReviewsToggleBtn.setAttribute('data-expanded', 'true');
      const label = document.getElementById('view-all-btn-label');
      const icon = document.getElementById('view-all-btn-icon');
      if (label) label.textContent = 'Show Less';
      if (icon) {
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
      }
    }

    const reviewsContainer = document.getElementById('pdp-reviews-cards-container') || document.getElementById('customer-reviews-section');
    if (reviewsContainer) {
      reviewsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  if (scrollToViewReviewsBtn) {
    scrollToViewReviewsBtn.addEventListener('click', handleViewReviewsAction);
  }

  if (toggleViewReviewsBtn) {
    toggleViewReviewsBtn.addEventListener('click', handleViewReviewsAction);
  }

  // Toggle View All Reviews / Show Less
  if (viewAllReviewsToggleBtn) {
    viewAllReviewsToggleBtn.addEventListener('click', function () {
      const isExpanded = this.getAttribute('data-expanded') === 'true';
      const extraCards = document.querySelectorAll('.pdp-review-item-extra');
      const label = document.getElementById('view-all-btn-label');
      const icon = document.getElementById('view-all-btn-icon');

      if (isExpanded) {
        // Collapse
        extraCards.forEach(c => c.style.display = 'none');
        this.setAttribute('data-expanded', 'false');
        if (label) label.textContent = `View All Reviews (${extraCards.length + 3})`;
        if (icon) {
          icon.classList.remove('fa-chevron-up');
          icon.classList.add('fa-chevron-down');
        }
      } else {
        // Expand
        extraCards.forEach(c => c.style.display = 'flex');
        this.setAttribute('data-expanded', 'true');
        if (label) label.textContent = 'Show Less';
        if (icon) {
          icon.classList.remove('fa-chevron-down');
          icon.classList.add('fa-chevron-up');
        }
      }
    });
  }

  // Share Functionality (Native Share API + Clipboard Copy Fallback)
  const shareTrigger = document.getElementById('pdp-share-trigger');
  if (shareTrigger) {
    shareTrigger.addEventListener('click', async function () {
      const title = this.getAttribute('data-title') || document.title;
      const url = this.getAttribute('data-url') || window.location.href;

      if (navigator.share) {
        try {
          await navigator.share({ title: title, url: url });
        } catch (err) {
          // Handled or canceled
        }
      } else if (navigator.clipboard && window.isSecureContext) {
        try {
          await navigator.clipboard.writeText(url);
          if (typeof showToast === 'function') {
            showToast('Product link copied to clipboard!', 'success');
          } else {
            alert('Product link copied to clipboard!');
          }
        } catch (err) {
          fallbackClipboardCopy(url);
        }
      } else {
        fallbackClipboardCopy(url);
      }
    });

    function fallbackClipboardCopy(text) {
      const dummy = document.createElement('input');
      document.body.appendChild(dummy);
      dummy.value = text;
      dummy.select();
      document.execCommand('copy');
      document.body.removeChild(dummy);
      if (typeof showToast === 'function') {
        showToast('Product link copied to clipboard!', 'success');
      } else {
        alert('Product link copied to clipboard!');
      }
    }
  }

  /* ==========================================================================
     TOP UTILITY BAR DROPDOWNS (CLICK TO TOGGLE LANGUAGE & CURRENCY)
     ========================================================================== */
  const selectorDropdowns = document.querySelectorAll('.selector-dropdown');
  if (selectorDropdowns.length > 0) {
    selectorDropdowns.forEach(dropdown => {
      dropdown.addEventListener('click', function (e) {
        // If clicking inside an option link, allow standard navigation
        if (e.target.closest('a')) {
          return;
        }
        e.stopPropagation();
        const isOpen = dropdown.classList.contains('open');

        // Close all open dropdowns
        selectorDropdowns.forEach(d => d.classList.remove('open'));

        // Toggle clicked dropdown
        if (!isOpen) {
          dropdown.classList.add('open');
        }
      });
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.selector-dropdown')) {
        selectorDropdowns.forEach(dropdown => dropdown.classList.remove('open'));
      }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        selectorDropdowns.forEach(dropdown => dropdown.classList.remove('open'));
      }
    });
  }

  /* ==========================================================================
     SIDEBAR CATEGORY ACCORDION (SLIDING TOGGLE CONTROLS)
     ========================================================================== */
  window.toggleSidebarCat = function (groupId) {
    const header = document.getElementById('cat-hdr-' + groupId);
    const list = document.getElementById('cat-list-' + groupId);
    if (!header || !list) return;

    const isOpen = header.classList.contains('open');
    if (isOpen) {
      header.classList.remove('open');
      list.classList.remove('open');
    } else {
      header.classList.add('open');
      list.classList.add('open');
    }
    updateToggleAllBtn();
  };

  window.toggleAllSidebarCategories = function () {
    const headers = document.querySelectorAll('.sidebar-cat-header');
    const lists = document.querySelectorAll('.sidebar-subcat-list');
    const btn = document.getElementById('sidebar-toggle-all');
    if (!headers.length) return;

    const anyClosed = Array.from(headers).some(h => !h.classList.contains('open'));
    headers.forEach(h => {
      if (anyClosed) {
        h.classList.add('open');
      } else {
        h.classList.remove('open');
      }
    });
    lists.forEach(l => {
      if (anyClosed) {
        l.classList.add('open');
      } else {
        l.classList.remove('open');
      }
    });

    if (btn) {
      btn.innerHTML = anyClosed
        ? '<i class="fa-solid fa-angles-up"></i> <span>Collapse All</span>'
        : '<i class="fa-solid fa-angles-down"></i> <span>Expand All</span>';
    }
  };

  window.updateToggleAllBtn = function () {
    const headers = document.querySelectorAll('.sidebar-cat-header');
    const btn = document.getElementById('sidebar-toggle-all');
    if (!headers.length || !btn) return;
    const allOpen = Array.from(headers).every(h => h.classList.contains('open'));
    btn.innerHTML = allOpen
      ? '<i class="fa-solid fa-angles-up"></i> <span>Collapse All</span>'
      : '<i class="fa-solid fa-angles-down"></i> <span>Expand All</span>';
  };

  window.toggleDepartmentsList = function () {
    const list = document.getElementById('sidebar-dept-list');
    const btn = document.getElementById('dept-toggle-btn');
    if (!list) return;
    list.classList.toggle('collapsed');
    if (btn) {
      btn.classList.toggle('open');
    }
  };

  // Sync the Expand/Collapse all button state on initial page load
  updateToggleAllBtn();

  window.showToast = showToast;
});
