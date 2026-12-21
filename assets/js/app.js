(() => {
  'use strict';

  const digitMap = {
    '۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9',
    '٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9'
  };

  function rawDigits(value) {
    return String(value || '')
      .replace(/[۰-۹٠-٩]/g, char => digitMap[char] || char)
      .replace(/\D/g, '');
  }

  function groupedDigits(value) {
    const digits = rawDigits(value);
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  function formatMoneyInput(input, preserveCaret = true) {
    const before = input.value;
    const caret = typeof input.selectionStart === 'number' ? input.selectionStart : before.length;
    const digitsBeforeCaret = rawDigits(before.slice(0, caret)).length;
    const formatted = groupedDigits(before);
    input.value = formatted;

    if (preserveCaret && document.activeElement === input && typeof input.setSelectionRange === 'function') {
      let nextCaret = 0;
      let seenDigits = 0;
      while (nextCaret < formatted.length && seenDigits < digitsBeforeCaret) {
        if (/\d/.test(formatted[nextCaret])) seenDigits++;
        nextCaret++;
      }
      input.setSelectionRange(nextCaret, nextCaret);
    }
  }

  // Storefront category tree: expand/collapse each level with a visible submenu control.
  document.addEventListener('click', event => {
    const toggle = event.target.closest('[data-category-toggle]');
    if (!toggle) return;

    const panelId = toggle.getAttribute('aria-controls');
    const panel = panelId ? document.getElementById(panelId) : null;
    if (!panel) return;

    const opening = toggle.getAttribute('aria-expanded') !== 'true';
    const item = toggle.closest('.nav-tree-item');
    const siblingList = item ? item.parentElement : null;

    // Keep each branch tidy: opening one sibling closes other branches at the same level.
    if (opening && siblingList) {
      siblingList.querySelectorAll(':scope > .nav-tree-item > .nav-tree-row > [data-category-toggle][aria-expanded="true"]').forEach(siblingToggle => {
        if (siblingToggle === toggle) return;
        siblingToggle.setAttribute('aria-expanded', 'false');
        const siblingPanelId = siblingToggle.getAttribute('aria-controls');
        const siblingPanel = siblingPanelId ? document.getElementById(siblingPanelId) : null;
        if (siblingPanel) {
          siblingPanel.hidden = true;
          siblingPanel.querySelectorAll('[data-category-toggle][aria-expanded="true"]').forEach(nestedToggle => {
            nestedToggle.setAttribute('aria-expanded', 'false');
            const nestedPanelId = nestedToggle.getAttribute('aria-controls');
            const nestedPanel = nestedPanelId ? document.getElementById(nestedPanelId) : null;
            if (nestedPanel) nestedPanel.hidden = true;
          });
        }
      });
    }

    toggle.setAttribute('aria-expanded', String(opening));
    panel.hidden = !opening;
    if (item) item.classList.toggle('is-expanded', opening);
  });

  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const openMenu = document.querySelector('.nav-category-menu[open]');
    if (openMenu) {
      openMenu.removeAttribute('open');
      const summary = openMenu.querySelector('summary');
      if (summary) summary.focus();
    }
  });

  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-confirm]');
    if (trigger && !window.confirm(trigger.getAttribute('data-confirm') || 'آیا مطمئن هستید؟')) {
      event.preventDefault();
    }
  });

  document.addEventListener('input', event => {
    if (event.target.matches('[data-money-input]')) formatMoneyInput(event.target, true);
  });

  document.addEventListener('focusout', event => {
    if (event.target.matches('[data-money-input]')) formatMoneyInput(event.target, false);
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-money-input]').forEach(input => formatMoneyInput(input, false));

    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', () => {
        form.querySelectorAll('[data-money-input]').forEach(input => {
          input.value = rawDigits(input.value);
        });
      });
    });
  });

  // v1.0.44: update the checkout receipt immediately when the customer changes shipping.
  document.addEventListener('DOMContentLoaded', () => {
    const summary = document.querySelector('[data-checkout-summary]');
    if (!summary) return;

    const amount = key => Math.max(0, Number(summary.dataset[key] || 0));
    const subtotal = amount('subtotal');
    const discount = amount('discount');
    const postFee = amount('postFee');
    const tipaxFee = amount('tipaxFee');
    const freeOver = amount('freeOver');
    const discountedSubtotal = Math.max(0, subtotal - discount);
    const freeShipping = freeOver > 0 && discountedSubtotal >= freeOver;
    const methodLabel = document.getElementById('checkout-shipping-method');
    const feeLabel = document.getElementById('checkout-shipping-fee');
    const totalLabel = document.getElementById('checkout-grand-total');

    const formatToman = value => `${new Intl.NumberFormat('en-US', {maximumFractionDigits: 0}).format(Math.max(0, Math.round(value)))} تومان`;
    const displayFee = value => value === 0 ? 'رایگان' : formatToman(value);

    function updateCheckoutReceipt() {
      const selected = document.querySelector('input[name="shipping_method"]:checked');
      const method = selected && selected.value === 'tipax' ? 'tipax' : 'post';
      const baseFee = method === 'tipax' ? tipaxFee : postFee;
      const shippingFee = freeShipping ? 0 : baseFee;
      const label = method === 'tipax' ? 'تیپاکس' : 'پست';

      if (methodLabel) methodLabel.textContent = label;
      if (feeLabel) feeLabel.textContent = displayFee(shippingFee);
      if (totalLabel) totalLabel.textContent = formatToman(discountedSubtotal + shippingFee);

      document.querySelectorAll('[data-shipping-option-text]').forEach(optionLabel => {
        const optionMethod = optionLabel.dataset.shippingOptionText;
        const optionBase = optionMethod === 'tipax' ? tipaxFee : postFee;
        const optionName = optionMethod === 'tipax' ? 'تیپاکس' : 'پست';
        optionLabel.textContent = `${optionName} (${displayFee(freeShipping ? 0 : optionBase)})`;
      });
    }

    document.querySelectorAll('input[name="shipping_method"]').forEach(radio => {
      radio.addEventListener('change', updateCheckoutReceipt);
    });
    updateCheckoutReceipt();
  });

  function syncNewBrandField(select, shouldFocus = false) {
    const form = select.closest('form');
    if (!form) return;
    const wrapper = form.querySelector('[data-new-brand-field]');
    const input = form.querySelector('[data-new-brand-input]');
    if (!wrapper || !input) return;

    const isNewBrand = select.value === '__new__';
    wrapper.hidden = !isNewBrand;
    input.required = isNewBrand;
    if (!isNewBrand) {
      input.value = '';
      return;
    }

    if (shouldFocus) {
      window.requestAnimationFrame(() => {
        wrapper.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        input.focus({ preventScroll: true });
      });
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-brand-select]').forEach(select => syncNewBrandField(select, false));
  });

  document.addEventListener('change', event => {
    if (event.target.matches('[data-brand-select]')) {
      syncNewBrandField(event.target, true);
    }
  });

  function syncCouponDiscountField(select) {
    const form = select.closest('form');
    if (!form) return;
    const input = form.querySelector('[data-coupon-value]');
    const suffix = form.querySelector('[data-coupon-suffix]');
    const help = form.querySelector('[data-coupon-help]');
    if (!input || !suffix || !help) return;

    const isFixed = select.value === 'fixed';
    const mode = isFixed ? 'fixed' : 'percent';
    if (input.dataset.couponMode && input.dataset.couponMode !== mode) input.value = '';
    input.dataset.couponMode = mode;
    if (isFixed) {
      input.setAttribute('data-money-input', '');
      input.setAttribute('inputmode', 'numeric');
      input.placeholder = ''; 
      suffix.textContent = 'تومان';
      help.textContent = 'مبلغ تخفیف را به تومان و بدون اعشار وارد کنید. نمونه: ۱۵۰٬۰۰۰ تومان؛ جداکننده هزارگان هنگام تایپ اضافه می‌شود.';
      formatMoneyInput(input, false);
    } else {
      input.removeAttribute('data-money-input');
      input.setAttribute('inputmode', 'decimal');
      input.placeholder = ''; 
      suffix.textContent = 'درصد';
      help.textContent = 'درصد تخفیف را بین ۰٫۰۱ تا ۱۰۰ با حداکثر دو رقم اعشار وارد کنید. نمونه: ۱۰٫۵ درصد.';
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-coupon-type]').forEach(syncCouponDiscountField);
  });

  document.addEventListener('change', event => {
    if (event.target.matches('[data-coupon-type]')) syncCouponDiscountField(event.target);
  });

  document.addEventListener('change', event => {
    if (event.target.matches('[data-gallery-input]')) {
      const input = event.target;
      const files = Array.from(input.files || []);
      const form = input.closest('form');
      const countField = form ? form.querySelector('[data-gallery-selected-count]') : null;
      const summary = form ? form.querySelector('[data-gallery-summary]') : null;
      if (countField) countField.value = String(files.length);
      if (summary) {
        if (!files.length) {
          summary.textContent = 'هنوز تصویری انتخاب نشده است.';
          summary.classList.remove('text-danger');
        } else {
          const oversized = files.filter(file => file.size > 5 * 1024 * 1024);
          const totalMB = (files.reduce((sum, file) => sum + file.size, 0) / (1024 * 1024)).toFixed(1);
          let message = `${files.length} تصویر انتخاب شده است؛ حجم مجموع: ${totalMB} مگابایت.`;
          if (oversized.length) message += ` ${oversized.length} تصویر بیشتر از ۵ مگابایت است و باید کوچک‌تر شود.`;
          summary.textContent = message;
          summary.classList.toggle('text-danger', oversized.length > 0);
        }
      }
    }
  });

  document.addEventListener('change', event => {
    if (event.target.matches('[data-image-preview]')) {
      const file = event.target.files && event.target.files[0];
      if (!file) return;
      const img = document.querySelector(event.target.getAttribute('data-image-preview'));
      if (img) {
        if (img.dataset.objectUrl) URL.revokeObjectURL(img.dataset.objectUrl);
        img.dataset.objectUrl = URL.createObjectURL(file);
        img.src = img.dataset.objectUrl;
      }
    }
  });
  // Admin theme toggle: saved per browser and restored before the page is painted.
  document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!toggle) return;

    const lightIcon = toggle.querySelector('[data-theme-icon-light]');
    const darkIcon = toggle.querySelector('[data-theme-icon-dark]');
    const lightLabel = toggle.querySelector('[data-theme-label-light]');
    const darkLabel = toggle.querySelector('[data-theme-label-dark]');

    function applyTheme(theme, persist = true) {
      const normalized = theme === 'dark' ? 'dark' : 'light';
      const isDark = normalized === 'dark';
      root.setAttribute('data-admin-theme', normalized);
      toggle.setAttribute('aria-pressed', String(isDark));
      toggle.setAttribute('aria-label', isDark ? 'فعال‌سازی حالت روشن' : 'فعال‌سازی حالت تیره');
      toggle.setAttribute('title', isDark ? 'فعال‌سازی حالت روشن' : 'فعال‌سازی حالت تیره');
      if (lightIcon) lightIcon.hidden = isDark;
      if (darkIcon) darkIcon.hidden = !isDark;
      if (lightLabel) lightLabel.hidden = isDark;
      if (darkLabel) darkLabel.hidden = !isDark;
      if (persist) {
        try { localStorage.setItem('taranom-admin-theme', normalized); } catch (error) { /* Storage may be blocked. */ }
      }
    }

    // The head script already restored the preference; synchronize the button state.
    applyTheme(root.getAttribute('data-admin-theme') || 'light', false);
    toggle.addEventListener('click', () => {
      const current = root.getAttribute('data-admin-theme') === 'dark' ? 'dark' : 'light';
      applyTheme(current === 'dark' ? 'light' : 'dark', true);
    });
  });


  // v1.0.19: admin slide image preview works independently of the storefront carousel.
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-slide-image-preview]').forEach(input => {
      input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        const frame = input.closest('.slide-editor-form');
        const target = input.dataset.slideImagePreview || 'desktop';
        const image = frame ? frame.querySelector(`#slide-preview-${target}-img`) : null;
        const empty = frame ? frame.querySelector(`#slide-preview-${target}-empty`) : null;
        if (!image) return;
        if (image.dataset.objectUrl) URL.revokeObjectURL(image.dataset.objectUrl);
        image.dataset.objectUrl = URL.createObjectURL(file);
        image.src = image.dataset.objectUrl;
        image.hidden = false;
        if (empty) empty.hidden = true;
      });
    });
  });

  // v1.0.24: per-product 24-hour discount countdown, based on server time.
  document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-deals-section]');
    if (!section) return;
    const serverNow = Number(section.getAttribute('data-server-now') || 0);
    const startedAt = performance.now();
    const cards = Array.from(section.querySelectorAll('[data-sale-countdown]'));
    const toPersian = value => String(value).replace(/[0-9]/g, digit => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);
    const pad = value => String(value).padStart(2, '0');

    function updateCountdowns() {
      const elapsed = Math.max(0, (performance.now() - startedAt) / 1000);
      const now = serverNow + elapsed;
      cards.forEach(timer => {
        const expiry = Number(timer.getAttribute('data-expiry') || 0);
        const secondsLeft = Math.max(0, Math.floor(expiry - now));
        const hours = Math.floor(secondsLeft / 3600);
        const minutes = Math.floor((secondsLeft % 3600) / 60);
        const seconds = secondsLeft % 60;
        const output = timer.querySelector('[data-sale-time]');
        if (output) output.textContent = toPersian(`${pad(hours)}:${pad(minutes)}:${pad(seconds)}`);
        if (secondsLeft <= 0) {
          const card = timer.closest('[data-deal-card]');
          if (card) card.hidden = true;
        }
      });
      if (cards.length && cards.every(timer => Number(timer.getAttribute('data-expiry') || 0) <= now)) {
        section.hidden = true;
      }
    }
    updateCountdowns();
    window.setInterval(updateCountdowns, 1000);
  });

  // v1.0.26: responsive limited-time offers layout; carousel controls for 5+ deals.
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.deals-count-many').forEach(section => {
      const track = section.querySelector('[data-deals-track]');
      if (!track) return;
      const cards = Array.from(track.querySelectorAll('[data-deal-card]'));
      if (cards.length < 5) return;
      const previous = section.querySelector('[data-deals-prev]');
      const next = section.querySelector('[data-deals-next]');
      const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let activeIndex = 0;

      const scrollToCard = index => {
        activeIndex = Math.max(0, Math.min(cards.length - 1, index));
        cards[activeIndex].scrollIntoView({
          behavior: reducedMotion ? 'auto' : 'smooth',
          block: 'nearest',
          inline: 'start'
        });
      };

      if (previous) previous.addEventListener('click', () => scrollToCard(activeIndex - 1));
      if (next) next.addEventListener('click', () => scrollToCard(activeIndex + 1));

      if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
          const visible = entries
            .filter(entry => entry.isIntersecting)
            .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
          if (visible) {
            const visibleIndex = cards.indexOf(visible.target);
            if (visibleIndex >= 0) activeIndex = visibleIndex;
          }
        }, { root: track, threshold: [0.35, 0.55, 0.75] });
        cards.forEach(card => observer.observe(card));
      }

      // Start on a full card boundary even if the browser restores an old horizontal scroll offset.
      window.requestAnimationFrame(() => {
        const firstVisibleIndex = cards.findIndex(card => !card.hidden);
        if (firstVisibleIndex >= 0) scrollToCard(firstVisibleIndex);
      });
    });
  });

  // v1.0.19: accessible homepage hero slideshow.
  document.addEventListener('DOMContentLoaded', () => {
    const slider = document.querySelector('[data-home-slider]');
    if (!slider) return;
    const slides = Array.from(slider.querySelectorAll('[data-hero-slide]'));
    if (slides.length < 2) return;

    const previous = slider.querySelector('[data-hero-prev]');
    const next = slider.querySelector('[data-hero-next]');
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let activeIndex = Math.max(0, slides.findIndex(slide => slide.classList.contains('is-active')));
    let timer = null;
    let paused = false;

    function showSlide(index) {
      activeIndex = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => {
        const active = i === activeIndex;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        slide.tabIndex = active ? 0 : -1;
      });
    }

    function stopTimer() {
      if (timer !== null) window.clearInterval(timer);
      timer = null;
    }
    function startTimer() {
      stopTimer();
      if (reducedMotion || paused || document.hidden) return;
      timer = window.setInterval(() => showSlide(activeIndex + 1), 6500);
    }

    if (previous) previous.addEventListener('click', () => { showSlide(activeIndex - 1); startTimer(); });
    if (next) next.addEventListener('click', () => { showSlide(activeIndex + 1); startTimer(); });
    slider.addEventListener('mouseenter', () => { paused = true; stopTimer(); });
    slider.addEventListener('mouseleave', () => { paused = false; startTimer(); });
    slider.addEventListener('focusin', () => { paused = true; stopTimer(); });
    slider.addEventListener('focusout', event => {
      if (!slider.contains(event.relatedTarget)) { paused = false; startTimer(); }
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) stopTimer(); else startTimer(); });
    showSlide(activeIndex);
    startTimer();
  });


  // v1.0.49: block checkout when an unsaved cart quantity exceeds live stock.
  document.addEventListener('DOMContentLoaded', () => {
    const checkoutLink = document.querySelector('.cart-checkout-link');
    const quantityInputs = Array.from(document.querySelectorAll('.cart-quantity-input[form="cart-update-form"]'));
    if (!checkoutLink || quantityInputs.length === 0) return;

    const warning = document.querySelector('.cart-checkout-warning');
    const cartQuantitiesWithinStock = () => quantityInputs.every(input => {
      const quantity = Number.parseInt(input.value, 10);
      const maximum = Number.parseInt(input.max, 10);
      return Number.isInteger(quantity) && quantity >= 0 && Number.isInteger(maximum) && quantity <= maximum;
    });
    const cartQuantitiesMatchSaved = () => quantityInputs.every(input => input.value === input.dataset.originalValue);

    const updateCheckoutState = () => {
      const withinStock = cartQuantitiesWithinStock();
      const unchanged = cartQuantitiesMatchSaved();
      const blockedByServer = checkoutLink.dataset.cartStockBlocked === '1';
      const blocked = !withinStock || !unchanged || blockedByServer;
      checkoutLink.setAttribute('aria-disabled', blocked ? 'true' : 'false');
      checkoutLink.style.pointerEvents = blocked ? 'none' : '';
      checkoutLink.style.opacity = blocked ? '.55' : '';
      if (warning) {
        warning.hidden = !blocked;
        if (!withinStock) warning.textContent = 'تعداد واردشده از موجودی فعلی بیشتر است.';
        else if (!unchanged) warning.textContent = 'برای ثبت تغییر تعداد و محاسبه مجدد مبلغ، ابتدا دکمه اعمال تغییر تعداد را بزنید.';
        else warning.textContent = 'موجودی بعضی محصولات کاهش یافته است. تعداد را اصلاح و اعمال کنید.';
      }
    };

    quantityInputs.forEach(input => input.addEventListener('input', updateCheckoutState));
    checkoutLink.addEventListener('click', event => {
      if (!cartQuantitiesWithinStock() || !cartQuantitiesMatchSaved() || checkoutLink.dataset.cartStockBlocked === '1') {
        event.preventDefault();
        if (warning) warning.hidden = false;
      }
    });
    updateCheckoutState();
  });

})();

  // v1.0.53: mobile category navigation opens as a fixed overlay without changing header height.
  document.addEventListener('DOMContentLoaded', () => {
    const menus = Array.from(document.querySelectorAll('.nav-category-menu'));
    if (!menus.length) return;

    const isMobile = () => window.matchMedia && window.matchMedia('(max-width: 760px)').matches;

    function syncCategoryOverlay() {
      const openMenu = menus.find(menu => menu.open);
      if (!openMenu || !isMobile()) {
        document.body.classList.remove('category-menu-open');
        return;
      }

      const summary = openMenu.querySelector(':scope > summary');
      if (!summary) return;

      const rect = summary.getBoundingClientRect();
      const panelTop = Math.max(12, Math.min(rect.bottom + 8, window.innerHeight - 170));
      document.documentElement.style.setProperty('--category-panel-top', panelTop + 'px');
      document.body.classList.add('category-menu-open');
    }

    menus.forEach(menu => {
      menu.addEventListener('toggle', syncCategoryOverlay);
    });

    document.addEventListener('click', event => {
      const openMenu = menus.find(menu => menu.open);
      if (openMenu && !openMenu.contains(event.target)) {
        openMenu.open = false;
      }
    });

    window.addEventListener('resize', syncCategoryOverlay);
    window.addEventListener('scroll', syncCategoryOverlay, { passive: true });
    syncCategoryOverlay();
  });


// v1.0.54 — mobile fixed quick navigation and isolated category drawer.
(() => {
  document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.querySelector('[data-mobile-category-drawer]');
    const backdrop = document.querySelector('[data-mobile-category-backdrop]');
    const openButton = document.querySelector('[data-mobile-category-open]');
    const closeButton = document.querySelector('[data-mobile-category-close]');
    const searchButton = document.querySelector('[data-mobile-search-open]');
    const isMobile = () => window.matchMedia && window.matchMedia('(max-width: 760px)').matches;

    function closeCategoryDrawer() {
      if (!drawer || !backdrop) return;
      drawer.hidden = true;
      backdrop.hidden = true;
      drawer.setAttribute('aria-hidden', 'true');
      if (openButton) openButton.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('mobile-category-open');
    }

    function openCategoryDrawer() {
      if (!drawer || !backdrop || !isMobile()) return;
      drawer.hidden = false;
      backdrop.hidden = false;
      drawer.setAttribute('aria-hidden', 'false');
      if (openButton) openButton.setAttribute('aria-expanded', 'true');
      document.body.classList.add('mobile-category-open');
      const firstLink = drawer.querySelector('.nav-tree-link');
      if (firstLink) window.requestAnimationFrame(() => firstLink.focus({ preventScroll: true }));
    }

    if (openButton) {
      openButton.addEventListener('click', () => {
        if (drawer && !drawer.hidden) closeCategoryDrawer();
        else openCategoryDrawer();
      });
    }
    if (closeButton) closeButton.addEventListener('click', closeCategoryDrawer);
    if (backdrop) backdrop.addEventListener('click', closeCategoryDrawer);

    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && drawer && !drawer.hidden) {
        closeCategoryDrawer();
        if (openButton) openButton.focus();
      }
    });

    if (searchButton) {
      searchButton.addEventListener('click', () => {
        closeCategoryDrawer();
        const input = document.querySelector('.head-main .search input[type="search"]');
        if (!input) {
          window.location.href = searchButton.dataset.searchUrl || '/shop';
          return;
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
        window.setTimeout(() => input.focus({ preventScroll: true }), 280);
      });
    }

    if (drawer) {
      drawer.addEventListener('click', event => {
        const link = event.target.closest('a.nav-tree-link');
        if (link) closeCategoryDrawer();
      });
    }

    const normalizeMobilePath = value => value.length > 1 && value.endsWith('/') ? value.slice(0, -1) : value;
    const currentPath = normalizeMobilePath(window.location.pathname);
    document.querySelectorAll('[data-mobile-nav-link]').forEach(link => {
      const type = link.dataset.mobileNavLink;
      const href = normalizeMobilePath(new URL(link.href, window.location.origin).pathname);
      const active = (type === 'home' && currentPath === '/') ||
        (type === 'cart' && currentPath === '/cart') ||
        (type === 'account' && ['/account', '/login', '/register'].includes(currentPath));
      if (active) link.setAttribute('aria-current', 'page');
    });

    window.addEventListener('resize', () => {
      if (!isMobile()) closeCategoryDrawer();
    });
  });
})();
