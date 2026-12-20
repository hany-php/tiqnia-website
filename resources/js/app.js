import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

const THEME_STORAGE_KEY = 'tiqnia-theme';

/**
 * Initializes the two-state color scheme toggle when enabled by theme settings.
 * Divergence from the OS color scheme is evaluated strictly on click.
 */
function initThemeToggle() {
  const button = document.querySelector('[data-theme-toggle]');
  const meta = document.querySelector('meta[name="color-scheme"]');

  if (!button || !meta) {
    return;
  }

  const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

  const isCurrentlyDark = () => {
    const content = meta.getAttribute('content');

    if (content === 'dark') {
      return true;
    }

    if (content === 'light') {
      return false;
    }

    return mediaQuery.matches;
  };

  const syncAriaLabel = () => {
    const nextLabel = isCurrentlyDark()
      ? button.getAttribute('data-label-to-light')
      : button.getAttribute('data-label-to-dark');

    if (nextLabel) {
      button.setAttribute('aria-label', nextLabel);
    }
  };

  syncAriaLabel();

  button.addEventListener('click', () => {
    const next = isCurrentlyDark() ? 'light' : 'dark';
    const systemPreference = mediaQuery.matches ? 'dark' : 'light';

    meta.setAttribute('content', next);

    try {
      if (next === systemPreference) {
        localStorage.removeItem(THEME_STORAGE_KEY);
      } else {
        localStorage.setItem(THEME_STORAGE_KEY, next);
      }
    } catch {
      // Ignore storage access errors in restricted browsing modes.
    }

    syncAriaLabel();
  });
}

/**
 * Syncs aria-expanded state and viewport cleanup for the native popover menu.
 */
function initMobileMenuPopover() {
  const popover = document.getElementById('site-mobile-menu');
  const trigger = document.querySelector('[popovertarget="site-mobile-menu"]');

  if (!popover || !trigger) {
    return;
  }

  popover.addEventListener('toggle', (event) => {
    const isOpen = event.newState === 'open';
    trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });

  popover.querySelectorAll('a[href]').forEach((link) => {
    link.addEventListener('click', () => {
      if (typeof popover.hidePopover === 'function' && popover.matches(':popover-open')) {
        popover.hidePopover();
      }
    });
  });

  const desktopMedia = window.matchMedia('(min-width: 768px)');
  desktopMedia.addEventListener('change', (event) => {
    if (event.matches && typeof popover.hidePopover === 'function' && popover.matches(':popover-open')) {
      popover.hidePopover();
    }
  });
}

/**
 * Wires native scroll-snap carousels with previous/next buttons, marker dots,
 * and polite settled-scroll live announcements.
 */
function initCarousels() {
  document.querySelectorAll('[data-tiqnia-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('.tiqnia-carousel-track');
    const slides = Array.from(carousel.querySelectorAll('.tiqnia-carousel-slide'));
    const prevButton = carousel.querySelector('[data-carousel-prev]');
    const nextButton = carousel.querySelector('[data-carousel-next]');
    const markers = Array.from(carousel.querySelectorAll('[data-carousel-marker]'));
    const statusRegion = carousel.querySelector('[data-carousel-status]');

    if (!track || slides.length === 0) {
      return;
    }

    let settledIndex = 0;
    let rafId = 0;

    const findNearestIndex = () => {
      const trackCenter = track.getBoundingClientRect().left + track.clientWidth / 2;
      let bestIndex = 0;
      let bestDistance = Number.POSITIVE_INFINITY;

      slides.forEach((slide, idx) => {
        const rect = slide.getBoundingClientRect();
        const slideCenter = rect.left + rect.width / 2;
        const distance = Math.abs(slideCenter - trackCenter);

        if (distance < bestDistance) {
          bestDistance = distance;
          bestIndex = idx;
        }
      });

      return bestIndex;
    };

    const syncMarkers = (activeIndex) => {
      markers.forEach((marker, idx) => {
        marker.setAttribute('aria-current', idx === activeIndex ? 'true' : 'false');
      });
    };

    const scrollToIndex = (targetIndex) => {
      const count = slides.length;
      const wrapped = ((targetIndex % count) + count) % count;
      const targetSlide = slides[wrapped];

      if (!targetSlide) {
        return;
      }

      syncMarkers(wrapped);
      const trackRect = track.getBoundingClientRect();
      const slideRect = targetSlide.getBoundingClientRect();
      const offset = (slideRect.left + slideRect.width / 2) - (trackRect.left + trackRect.width / 2);

      track.scrollBy({ left: offset });
    };

    const onScrollSettled = () => {
      const current = findNearestIndex();
      syncMarkers(current);

      if (current !== settledIndex && statusRegion) {
        settledIndex = current;
        const label = slides[current]?.getAttribute('data-slide-label') || '';
        statusRegion.textContent = label;
      }
    };

    track.addEventListener('scroll', () => {
      if (rafId) {
        return;
      }

      rafId = window.requestAnimationFrame(() => {
        rafId = 0;
        syncMarkers(findNearestIndex());
      });
    }, { passive: true });

    if ('onscrollend' in window) {
      track.addEventListener('scrollend', onScrollSettled);
    } else {
      let timerId = 0;
      track.addEventListener('scroll', () => {
        window.clearTimeout(timerId);
        timerId = window.setTimeout(onScrollSettled, 140);
      }, { passive: true });
    }

    if (prevButton) {
      prevButton.addEventListener('click', () => {
        scrollToIndex(findNearestIndex() - 1);
      });
    }

    if (nextButton) {
      nextButton.addEventListener('click', () => {
        scrollToIndex(findNearestIndex() + 1);
      });
    }

    markers.forEach((marker, idx) => {
      marker.addEventListener('click', () => {
        scrollToIndex(idx);
      });
    });
  });
}

/**
 * Keeps aria-invalid and aria-describedby synchronized after interaction for
 * native :user-invalid form controls and prevents duplicate submissions.
 */
function initAccessibleContactForms() {
  const forms = document.querySelectorAll('[data-tiqnia-contact-form]');

  if (forms.length === 0) {
    return;
  }

  const announcer = document.createElement('div');
  announcer.setAttribute('aria-live', 'polite');
  announcer.className = 'visually-hidden';
  document.body.append(announcer);

  let announceTimer = 0;
  let announcedField = null;

  const flagged = new WeakSet();
  const announced = new WeakSet();
  const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports('selector(:user-invalid)');
  const fallbackDirty = new WeakMap();

  const spokenText = (node) => {
    const copy = node.cloneNode(true);
    copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
    return (copy.textContent || '').replace(/\s+/g, ' ').trim();
  };

  const linkError = (el, shown) => {
    const errorId = el.dataset.error;
    if (!errorId) {
      return;
    }

    const ids = (el.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .filter((id) => id && id !== errorId);

    if (shown) {
      ids.push(errorId);
    }

    if (ids.length > 0) {
      el.setAttribute('aria-describedby', ids.join(' '));
    } else {
      el.removeAttribute('aria-describedby');
    }
  };

  const announceError = (el) => {
    const error = document.getElementById(el.dataset.error || '');
    if (!error) {
      return;
    }

    const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
    window.clearTimeout(announceTimer);
    announcer.textContent = '';
    announcedField = el;
    announceTimer = window.setTimeout(() => {
      announcer.textContent = label + spokenText(error);
    }, 500);
  };

  const syncAria = (el, shouldAnnounce = false) => {
    if (!el.matches?.('input, select, textarea') || el.type === 'hidden') {
      return;
    }

    const invalid = supportsUserInvalid
      ? el.matches(':user-invalid')
      : el.classList.contains('user-invalid-fallback');

    if (invalid) {
      if (shouldAnnounce && !announced.has(el)) {
        announceError(el);
        announced.add(el);
      }
      el.setAttribute('aria-invalid', 'true');
      linkError(el, true);
      flagged.add(el);
    } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
      el.removeAttribute('data-server-invalid');
      el.setAttribute('aria-invalid', 'false');
      linkError(el, false);
      flagged.delete(el);
      announced.delete(el);

      if (announcedField === el) {
        window.clearTimeout(announceTimer);
        announcer.textContent = '';
      }
    }
  };

  forms.forEach((form) => {
    form.querySelectorAll('input, select, textarea').forEach((el) => {
      if (el.getAttribute('data-server-invalid') === 'true') {
        el.setAttribute('aria-invalid', 'true');
        linkError(el, true);
      } else {
        syncAria(el);
      }
    });

    form.addEventListener('blur', (event) => {
      const target = event.target;
      if (!supportsUserInvalid && target.matches?.('input, select, textarea')) {
        const state = fallbackDirty.get(target) || { interacted: false, blurred: false };
        state.blurred = true;
        fallbackDirty.set(target, state);
        if (state.interacted) {
          target.classList.toggle('user-invalid-fallback', !target.validity.valid);
          target.classList.toggle('user-valid-fallback', target.validity.valid);
        }
      }
      syncAria(target, true);
    }, true);

    form.addEventListener('input', (event) => {
      const target = event.target;
      if (target.matches?.('input, select, textarea')) {
        target.removeAttribute('data-server-invalid');
        if (!supportsUserInvalid) {
          const state = fallbackDirty.get(target) || { interacted: false, blurred: false };
          state.interacted = true;
          fallbackDirty.set(target, state);
          if (state.blurred) {
            target.classList.toggle('user-invalid-fallback', !target.validity.valid);
            target.classList.toggle('user-valid-fallback', target.validity.valid);
          }
        }
        if (target.hasAttribute('aria-invalid')) {
          syncAria(target);
        }
      }
    });

    form.addEventListener('change', (event) => {
      const target = event.target;
      if (!supportsUserInvalid && target.matches?.('input, select, textarea')) {
        target.classList.toggle('user-invalid-fallback', !target.validity.valid);
      }
      syncAria(target, true);
    }, true);

    form.addEventListener('invalid', (event) => {
      const target = event.target;
      announced.add(target);
      if (!supportsUserInvalid) {
        target.classList.add('user-invalid-fallback');
      }
      syncAria(target);
    }, true);

    form.addEventListener('submit', () => {
      if (form.checkValidity()) {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.disabled = true;
        }
      }
    });
  });
}

/**
 * Redirects legacy services.html hash fragments (#fire, #social) to their dedicated pages.
 */
function handleLegacyServiceHashes() {
  const path = window.location.pathname.replace(/\/+$/, '');
  if (path !== '/services' && path !== '/en/services') {
    return;
  }

  const map = {
    '#fire': `${path}/fire-alarm`,
    '#social': `${path}/social-media`,
  };

  const target = map[window.location.hash];
  if (target) {
    window.location.replace(target);
  }
}

/**
 * Registers or unregisters the PWA Service Worker, wires offline retry buttons,
 * and reveals custom install buttons only when the browser supports installation.
 */
function initPwa() {
  const isPwaEnabled = document.documentElement.dataset.pwaEnabled === 'true';

  if ('serviceWorker' in navigator) {
    if (isPwaEnabled) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
          // Service Worker registration failure must never disrupt browsing.
        });
      });
    } else {
      navigator.serviceWorker.getRegistrations().then((registrations) => {
        registrations.forEach((registration) => {
          registration.unregister();
        });
      }).catch(() => {});
    }
  }

  document.querySelectorAll('[data-pwa-retry]').forEach((button) => {
    button.addEventListener('click', () => {
      window.location.reload();
    });
  });

  if (!isPwaEnabled) {
    return;
  }

  const installButtons = Array.from(document.querySelectorAll('[data-pwa-install]'));
  const installContainers = Array.from(document.querySelectorAll('[data-pwa-install-container]'));
  const statusElements = Array.from(document.querySelectorAll('[data-pwa-install-status]'));

  if (installButtons.length === 0) {
    return;
  }

  const isStandalone = window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true;

  if (isStandalone) {
    return;
  }

  const supportsWebInstall = typeof Navigator !== 'undefined'
    && typeof Navigator.prototype.install === 'function';
  let deferredInstallPrompt;

  const setInstallVisible = (visible) => {
    installButtons.forEach((button) => {
      button.hidden = !visible;
    });
    installContainers.forEach((container) => {
      container.hidden = !visible;
    });
  };

  const setInstallDisabled = (disabled) => {
    installButtons.forEach((button) => {
      if (disabled) {
        // Use aria-disabled instead of disabled so activating the button preserves focus.
        button.setAttribute('aria-disabled', 'true');
      } else {
        button.removeAttribute('aria-disabled');
      }
    });
  };

  const setStatus = (message) => {
    statusElements.forEach((el) => {
      el.textContent = message;
    });
  };

  if (supportsWebInstall) {
    setInstallVisible(true);
  }

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;

    if (!supportsWebInstall) {
      setInstallVisible(true);
    }
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = undefined;
    setInstallVisible(false);
  });

  installButtons.forEach((button) => {
    button.addEventListener('click', async () => {
      if (button.getAttribute('aria-disabled') === 'true') {
        return;
      }

      setInstallDisabled(true);

      const installedMessage = button.getAttribute('data-status-installed') || '';
      const abortedMessage = button.getAttribute('data-status-aborted') || '';
      const errorMessage = button.getAttribute('data-status-error') || '';

      try {
        if (supportsWebInstall) {
          // Call directly during click handler to preserve transient user activation.
          await navigator.install();
          setStatus(installedMessage);
          setInstallVisible(false);
        } else if (deferredInstallPrompt) {
          // Discard single-use event before awaiting userChoice.
          const promptEvent = deferredInstallPrompt;
          deferredInstallPrompt = undefined;
          await promptEvent.prompt();
          const { outcome } = await promptEvent.userChoice;

          setStatus(outcome === 'accepted' ? installedMessage : abortedMessage);
          if (!deferredInstallPrompt) {
            setInstallVisible(false);
          }
        }
      } catch (error) {
        if (error && error.name === 'AbortError') {
          setStatus(abortedMessage);
        } else {
          setStatus(errorMessage);
        }
      } finally {
        setInstallDisabled(false);
      }
    });
  });
}

/**
 * Wires instant interactive storefront filtering (live fetch + History pushState,
 * auto-submit controls, debounced text/price inputs, popstate support) and the
 * native mobile modal filter drawer (<dialog closedby="any"> + Safari fallback).
 */
function initShopStorefront() {
  const storefront = document.querySelector('[data-shop-storefront]');
  if (!storefront) {
    return;
  }

  const drawer = document.getElementById('shop-filter-drawer');
  const announcer = document.querySelector('[data-shop-live-announcer]');
  let activeController = null;
  let debounceTimer = 0;

  /**
   * Builds a clean GET URL from a form, stripping blank/default parameters.
   *
   * @param {HTMLFormElement} form
   * @return {string}
   */
  const buildFormUrl = (form) => {
    const url = new URL(form.action, window.location.origin);
    url.search = '';
    const formData = new FormData(form);

    for (const [key, rawValue] of formData.entries()) {
      const value = String(rawValue).trim();
      if (value === '' || (key === 'sort' && value === 'default')) {
        continue;
      }
      url.searchParams.set(key, value);
    }

    return url.toString();
  };

  /**
   * Fetches updated storefront HTML and swaps live regions without losing focus
   * inside the currently active text/number input.
   *
   * @param {string} targetUrl
   * @param {{ pushHistory?: boolean, skipRegion?: string | null, scrollToResults?: boolean }} [options]
   */
  const applyShopUrl = async (targetUrl, options = {}) => {
    const {
      pushHistory = true,
      skipRegion = null,
      scrollToResults = false,
    } = options;

    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    const resultsRegion = document.querySelector('[data-shop-live-region="results"]');
    if (resultsRegion) {
      resultsRegion.setAttribute('aria-busy', 'true');
    }

    try {
      const response = await window.fetch(targetUrl, {
        headers: {
          Accept: 'text/html',
          'X-Requested-With': 'XMLHttpRequest',
        },
        signal: activeController.signal,
      });

      if (!response.ok) {
        window.location.assign(targetUrl);
        return;
      }

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');

      const regionNames = [
        'search-hidden-inputs',
        'categories',
        'results',
        'desktop-sidebar',
        'mobile-drawer-body',
      ];

      regionNames.forEach((name) => {
        if (name === skipRegion) {
          // Still update the mobile drawer's live result count button when typing inside mobile drawer.
          if (name === 'mobile-drawer-body') {
            const currentBtn = document.querySelector('[data-shop-live-region="drawer-done-button"]');
            const nextBtn = doc.querySelector('[data-shop-live-region="drawer-done-button"]');
            if (currentBtn && nextBtn) {
              currentBtn.innerHTML = nextBtn.innerHTML;
            }
          }
          return;
        }

        const currentEl = document.querySelector(`[data-shop-live-region="${name}"]`);
        const nextEl = doc.querySelector(`[data-shop-live-region="${name}"]`);
        if (currentEl && nextEl) {
          currentEl.innerHTML = nextEl.innerHTML;
        }
      });

      // Keep top search input value in sync when cleared/changed via chips or Back/Forward.
      if (skipRegion !== 'search-input') {
        const searchInput = document.getElementById('shop-search');
        const nextSearch = doc.getElementById('shop-search');
        if (searchInput && nextSearch && document.activeElement !== searchInput) {
          searchInput.value = nextSearch.value;
        }
      }

      if (pushHistory && targetUrl !== window.location.href) {
        window.history.pushState({ shopUrl: targetUrl }, '', targetUrl);
      }

      const countText = doc.querySelector('[data-testid="shop-results-count"]')?.textContent?.trim() || '';
      if (announcer && countText !== '') {
        announcer.textContent = countText;
      }

      if (scrollToResults && resultsRegion) {
        resultsRegion.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    } catch (error) {
      if (error && error.name === 'AbortError') {
        return;
      }
      window.location.assign(targetUrl);
    } finally {
      const latestResults = document.querySelector('[data-shop-live-region="results"]');
      if (latestResults) {
        latestResults.removeAttribute('aria-busy');
      }
    }
  };

  const resolveSkipRegion = (element) => {
    if (element.closest('[data-shop-live-region="desktop-sidebar"]')) {
      return 'desktop-sidebar';
    }
    if (element.closest('[data-shop-live-region="mobile-drawer-body"]')) {
      return 'mobile-drawer-body';
    }
    if (element.id === 'shop-search') {
      return 'search-input';
    }
    return null;
  };

  // Delegate clicks for mobile drawer open/close, live filter links, and pagination links.
  document.addEventListener('click', (event) => {
    const openBtn = event.target.closest?.('[data-shop-filter-open]');
    if (openBtn && drawer && typeof drawer.showModal === 'function') {
      if (!drawer.open) {
        drawer.showModal();
      }
      return;
    }

    const closeBtn = event.target.closest?.('[data-shop-filter-close]');
    if (closeBtn && drawer && drawer.open) {
      drawer.close();
      return;
    }

    const link = event.target.closest?.('a[data-shop-live-link], [data-shop-pagination] a[href]');
    if (!link) {
      return;
    }

    // Preserve native new-tab / modifier-key behavior.
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
      return;
    }

    event.preventDefault();
    const isPagination = Boolean(link.closest('[data-shop-pagination]'));
    applyShopUrl(link.href, { scrollToResults: isPagination });
  });

  // Delegate instant changes on selects and checkboxes.
  document.addEventListener('change', (event) => {
    const control = event.target;
    if (!control.matches?.('[data-shop-auto-submit]') || !control.form) {
      return;
    }

    window.clearTimeout(debounceTimer);
    applyShopUrl(buildFormUrl(control.form));
  });

  // Delegate debounced live filtering for text/number inputs (model, price min/max, search).
  document.addEventListener('input', (event) => {
    const input = event.target;
    if (!input.matches?.('[data-shop-debounced-submit]') || !input.form) {
      return;
    }

    window.clearTimeout(debounceTimer);
    const form = input.form;
    const skipRegion = resolveSkipRegion(input);
    debounceTimer = window.setTimeout(() => {
      applyShopUrl(buildFormUrl(form), { skipRegion });
    }, 400);
  });

  // Intercept Enter / submit on filter, sort, and search forms to apply smoothly without full reload.
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches?.('[data-shop-filter-form], [data-shop-sort-form], [data-shop-search-form]')) {
      return;
    }

    event.preventDefault();
    window.clearTimeout(debounceTimer);
    applyShopUrl(buildFormUrl(form));
  });

  // Restore catalog state cleanly on browser Back / Forward navigation.
  window.addEventListener('popstate', () => {
    if (window.location.pathname === '/shop' || window.location.pathname === '/en/shop') {
      applyShopUrl(window.location.href, { pushHistory: false });
    }
  });

  if (!drawer || typeof drawer.showModal !== 'function') {
    return;
  }

  // Safari fallback for <dialog closedby="any"> light-dismiss via pointer coordinates.
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const isOutside = (event) => {
      const rect = drawer.getBoundingClientRect();
      return (
        event.clientX < rect.left
        || event.clientX > rect.right
        || event.clientY < rect.top
        || event.clientY > rect.bottom
      );
    };

    let pressedOutside = false;

    drawer.addEventListener('pointerdown', (event) => {
      pressedOutside = isOutside(event);
    });

    drawer.addEventListener('pointerup', (event) => {
      if (pressedOutside && isOutside(event) && drawer.open) {
        drawer.close();
      }
    });
  }

  const desktopMedia = window.matchMedia('(min-width: 1024px)');
  desktopMedia.addEventListener('change', (event) => {
    if (event.matches && drawer.open) {
      drawer.close();
    }
  });
}

/**
 * Wires cart quantity stepper (+/-) buttons and the native <dialog> clear-cart
 * confirmation modal (with Safari light-dismiss fallback).
 */
function initCartInteractions() {
  document.querySelectorAll('[data-cart-qty-form]').forEach((form) => {
    const input = form.querySelector('input[name="quantity"]');
    if (!input) {
      return;
    }

    form.querySelectorAll('[data-qty-step]').forEach((button) => {
      button.addEventListener('click', () => {
        const delta = Number.parseInt(button.getAttribute('data-qty-step') || '0', 10);
        const min = Number.parseInt(input.min || '0', 10);
        const max = Number.parseInt(input.max || '99', 10);
        const current = Number.parseInt(input.value || '1', 10);
        const next = Math.max(min, Math.min(max, (Number.isNaN(current) ? 1 : current) + delta));

        if (next !== current) {
          input.value = String(next);
          form.requestSubmit();
        }
      });
    });
  });

  const dialog = document.getElementById('cart-clear-dialog');
  const openBtn = document.querySelector('[data-cart-clear-open]');
  const cancelBtn = document.querySelector('[data-cart-clear-cancel]');

  if (!dialog || !openBtn || typeof dialog.showModal !== 'function') {
    return;
  }

  openBtn.addEventListener('click', () => {
    if (!dialog.open) {
      dialog.showModal();
    }
  });

  if (cancelBtn) {
    cancelBtn.addEventListener('click', () => {
      if (dialog.open) {
        dialog.close();
      }
    });
  }

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const isOutside = (event) => {
      const rect = dialog.getBoundingClientRect();
      return (
        event.clientX < rect.left
        || event.clientX > rect.right
        || event.clientY < rect.top
        || event.clientY > rect.bottom
      );
    };

    let pressedOutside = false;

    dialog.addEventListener('pointerdown', (event) => {
      pressedOutside = isOutside(event);
    });

    dialog.addEventListener('pointerup', (event) => {
      if (pressedOutside && isOutside(event) && dialog.open) {
        dialog.close();
      }
    });
  }
}

/**
 * Wires interactive in-page product gallery thumbnail switching, prev/next
 * navigation, keyboard arrows, swipe gestures, and the native <dialog> lightbox.
 */
function initProductGallery() {
  document.querySelectorAll('[data-product-gallery]').forEach((root) => {
    const mainImg = root.querySelector('[data-gallery-main-img]');
    const lightbox = root.querySelector('[data-gallery-lightbox]');
    const lightboxImg = root.querySelector('[data-gallery-lightbox-img]');
    const openBtn = root.querySelector('[data-gallery-open-lightbox]');
    const closeBtn = root.querySelector('[data-gallery-lightbox-close]');
    const counters = Array.from(root.querySelectorAll('[data-gallery-counter], [data-gallery-lightbox-counter]'));
    const allThumbs = Array.from(root.querySelectorAll('[data-gallery-thumb]'));

    if (!mainImg) {
      return;
    }

    const slideMap = new Map();
    allThumbs.forEach((btn) => {
      const idx = Number.parseInt(btn.getAttribute('data-gallery-thumb') || '-1', 10);
      const full = btn.getAttribute('data-gallery-full');
      if (idx >= 0 && full && !slideMap.has(idx)) {
        slideMap.set(idx, {
          full,
          alt: btn.getAttribute('data-gallery-alt') || mainImg.alt || '',
        });
      }
    });

    const slides = slideMap.size > 0
      ? Array.from(slideMap.entries()).sort((a, b) => a[0] - b[0]).map(([, item]) => item)
      : [{ full: mainImg.src, alt: mainImg.alt || '' }];

    let activeIndex = 0;

    const showSlide = (nextIndex) => {
      if (slides.length === 0) {
        return;
      }

      activeIndex = ((nextIndex % slides.length) + slides.length) % slides.length;
      const slide = slides[activeIndex];

      mainImg.src = slide.full;
      mainImg.alt = slide.alt;

      if (lightboxImg) {
        lightboxImg.src = slide.full;
        lightboxImg.alt = slide.alt;
      }

      counters.forEach((el) => {
        el.textContent = `${activeIndex + 1} / ${slides.length}`;
      });

      allThumbs.forEach((btn) => {
        const idx = Number.parseInt(btn.getAttribute('data-gallery-thumb') || '-1', 10);
        btn.setAttribute('aria-pressed', idx === activeIndex ? 'true' : 'false');
      });
    };

    allThumbs.forEach((btn) => {
      btn.addEventListener('click', () => {
        const idx = Number.parseInt(btn.getAttribute('data-gallery-thumb') || '0', 10);
        showSlide(idx);
      });
    });

    root.querySelectorAll('[data-gallery-prev]').forEach((btn) => {
      btn.addEventListener('click', () => showSlide(activeIndex - 1));
    });

    root.querySelectorAll('[data-gallery-next]').forEach((btn) => {
      btn.addEventListener('click', () => showSlide(activeIndex + 1));
    });

    if (!lightbox || typeof lightbox.showModal !== 'function') {
      return;
    }

    if (openBtn) {
      openBtn.addEventListener('click', () => {
        showSlide(activeIndex);
        if (!lightbox.open) {
          lightbox.showModal();
        }
      });
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        if (lightbox.open) {
          lightbox.close();
        }
      });
    }

    // Keyboard navigation while lightbox is open (respects RTL/LTR reading direction).
    lightbox.addEventListener('keydown', (event) => {
      if (!lightbox.open || slides.length < 2) {
        return;
      }

      const isRtl = document.documentElement.dir === 'rtl';
      if (event.key === 'ArrowRight') {
        event.preventDefault();
        showSlide(isRtl ? activeIndex - 1 : activeIndex + 1);
      } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showSlide(isRtl ? activeIndex + 1 : activeIndex - 1);
      }
    });

    // Touch / pointer swipe inside the lightbox stage.
    const swipeStage = lightbox.querySelector('[data-gallery-swipe-stage]');
    if (swipeStage && slides.length > 1) {
      let startX = null;
      swipeStage.addEventListener('pointerdown', (event) => {
        if (event.target.closest('button')) {
          return;
        }
        startX = event.clientX;
      });
      swipeStage.addEventListener('pointerup', (event) => {
        if (startX === null) {
          return;
        }
        const deltaX = event.clientX - startX;
        startX = null;
        if (Math.abs(deltaX) < 45) {
          return;
        }
        const isRtl = document.documentElement.dir === 'rtl';
        if (deltaX > 0) {
          showSlide(isRtl ? activeIndex + 1 : activeIndex - 1);
        } else {
          showSlide(isRtl ? activeIndex - 1 : activeIndex + 1);
        }
      });
    }

    // Safari fallback for <dialog closedby="any"> light-dismiss via pointer coordinates.
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      const isOutside = (event) => {
        const rect = lightbox.getBoundingClientRect();
        return (
          event.clientX < rect.left
          || event.clientX > rect.right
          || event.clientY < rect.top
          || event.clientY > rect.bottom
        );
      };

      let pressedOutside = false;
      lightbox.addEventListener('pointerdown', (event) => {
        pressedOutside = isOutside(event);
      });
      lightbox.addEventListener('pointerup', (event) => {
        if (pressedOutside && isOutside(event) && lightbox.open) {
          lightbox.close();
        }
      });
    }
  });
}

function initCheckoutFulfilment() {
  const root = document.querySelector('[data-checkout-summary]');
  if (!root) {
    return;
  }

  const subtotal = Number.parseInt(root.getAttribute('data-subtotal') || '0', 10) || 0;
  const discount = Number.parseInt(root.getAttribute('data-discount') || '0', 10) || 0;
  const deliveryFee = Number.parseInt(root.getAttribute('data-delivery-fee') || '0', 10) || 0;
  const currency = root.getAttribute('data-currency') || 'EGP';
  const freeLabel = root.getAttribute('data-free-label') || 'Free';

  const radios = Array.from(root.querySelectorAll('input[name="fulfilment"]'));
  const zoneWrapper = root.querySelector('[data-checkout-zone-wrapper]');
  const zoneSelect = root.querySelector('[data-checkout-zone]');
  const zoneMeta = root.querySelector('[data-checkout-zone-meta]');
  const addressInput = root.querySelector('[data-checkout-address]');
  const addressStar = root.querySelector('[data-checkout-address-required]');
  const deliveryEl = root.querySelector('[data-checkout-delivery]');
  const totalEl = root.querySelector('[data-checkout-total]');

  const resolveZoneFee = () => {
    if (!zoneSelect) {
      return deliveryFee;
    }
    const selectedOption = zoneSelect.selectedOptions?.[0];
    if (!selectedOption) {
      return deliveryFee;
    }
    const parsed = Number.parseInt(selectedOption.getAttribute('data-effective-fee') || '', 10);
    return Number.isNaN(parsed) ? deliveryFee : Math.max(0, parsed);
  };

  const sync = () => {
    const checked = radios.find((radio) => radio.checked);
    const isDelivery = checked && checked.value === 'tahta_delivery';
    const activeFee = isDelivery ? resolveZoneFee() : 0;

    if (zoneWrapper) {
      zoneWrapper.classList.toggle('hidden', !isDelivery);
    }
    if (zoneSelect) {
      zoneSelect.disabled = !isDelivery;
    }
    if (zoneMeta && zoneSelect) {
      const opt = zoneSelect.selectedOptions?.[0];
      const eta = opt?.getAttribute('data-eta') || '';
      const threshold = opt?.getAttribute('data-free-threshold') || '';
      const freeApplied = opt?.getAttribute('data-free-applied') === '1';
      const parts = [];
      if (eta !== '') {
        parts.push(eta);
      }
      if (threshold !== '' && !freeApplied && activeFee > 0) {
        parts.push(`• ${threshold}`);
      }
      zoneMeta.textContent = parts.join(' ');
    }
    if (addressInput) {
      addressInput.required = Boolean(isDelivery);
    }
    if (addressStar) {
      addressStar.classList.toggle('hidden', !isDelivery);
    }
    if (deliveryEl) {
      deliveryEl.textContent = activeFee > 0
        ? `${(activeFee / 100).toFixed(2)} ${currency}`
        : freeLabel;
    }
    if (totalEl) {
      const netSubtotal = Math.max(0, subtotal - discount);
      totalEl.textContent = `${((netSubtotal + activeFee) / 100).toFixed(2)} ${currency}`;
    }
  };

  radios.forEach((radio) => radio.addEventListener('change', sync));
  if (zoneSelect) {
    zoneSelect.addEventListener('change', sync);
  }
  sync();
}

/**
 * Wires click-to-load YouTube video facades without eval/Alpine expressions so
 * video playback works reliably under strict public Content Security Policy.
 */
function initVideoFacades() {
  const allowedHosts = new Set(['www.youtube-nocookie.com', 'www.youtube.com']);
  const embedPathPattern = /^\/embed\/[A-Za-z0-9_-]{11}$/;

  document.addEventListener('click', (event) => {
    const playButton = event.target.closest?.('[data-video-play]');
    if (!playButton) {
      return;
    }

    const facade = playButton.closest('[data-video-facade="true"]');
    if (!facade || facade.dataset.videoLoaded === 'true') {
      return;
    }

    const rawEmbedUrl = facade.getAttribute('data-video-embed-url') || '';
    let embedUrl;
    try {
      embedUrl = new URL(rawEmbedUrl);
    } catch {
      return;
    }

    if (
      embedUrl.protocol !== 'https:'
      || !allowedHosts.has(embedUrl.hostname)
      || !embedPathPattern.test(embedUrl.pathname)
    ) {
      return;
    }

    embedUrl.searchParams.set('autoplay', '1');
    embedUrl.searchParams.set('rel', '0');
    embedUrl.searchParams.set('playsinline', '1');

    const iframe = document.createElement('iframe');
    iframe.src = embedUrl.toString();
    iframe.title = facade.getAttribute('data-video-title') || 'YouTube video player';
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    iframe.allowFullscreen = true;
    iframe.className = 'block h-full w-full border-0';

    facade.dataset.videoLoaded = 'true';
    facade.replaceChildren(iframe);
  });
}

/**
 * Prevents jump-to-top navigation on intentional placeholder "#" navigation links
 * without using inline onclick handlers or Alpine expressions (strict CSP safe).
 */
function initNoopLinks() {
  document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[data-noop-link="true"]');
    if (link) {
      event.preventDefault();
    }
  });
}

/**
 * Drives Flexible Section countdown timer widgets using strict CSP-safe DOM
 * updates (zero Alpine eval) and stops intervals cleanly once expired.
 */
function initCountdownTimers() {
  document.querySelectorAll('[data-tiqnia-countdown]').forEach((container) => {
    const targetIso = container.getAttribute('data-countdown-target') || '';
    const targetTime = Date.parse(targetIso);
    const gridEl = container.querySelector('[data-countdown-grid]');
    const expiredEl = container.querySelector('[data-countdown-expired]');
    const daysEl = container.querySelector('[data-countdown-days]');
    const hoursEl = container.querySelector('[data-countdown-hours]');
    const minutesEl = container.querySelector('[data-countdown-minutes]');
    const secondsEl = container.querySelector('[data-countdown-seconds]');

    if (!gridEl || !expiredEl) {
      return;
    }

    let timerId = 0;

    const tick = () => {
      const diff = targetTime - Date.now();
      if (Number.isNaN(diff) || diff <= 0) {
        gridEl.hidden = true;
        expiredEl.hidden = false;
        if (timerId) {
          window.clearInterval(timerId);
          timerId = 0;
        }
        return;
      }

      const days = Math.floor(diff / 86400000);
      const hours = Math.floor((diff % 86400000) / 3600000);
      const minutes = Math.floor((diff % 3600000) / 60000);
      const seconds = Math.floor((diff % 60000) / 1000);

      gridEl.hidden = false;
      expiredEl.hidden = true;

      if (daysEl) daysEl.textContent = String(days);
      if (hoursEl) hoursEl.textContent = String(hours);
      if (minutesEl) minutesEl.textContent = String(minutes);
      if (secondsEl) secondsEl.textContent = String(seconds);
    };

    tick();

    if (!Number.isNaN(targetTime) && targetTime > Date.now()) {
      timerId = window.setInterval(tick, 1000);
    }
  });
}

function initAjaxAddToCart() {
  const forms = document.querySelectorAll('form[data-ajax-cart-form="true"]');
  const steppers = document.querySelectorAll('[data-cart-stepper="true"]');
  if (forms.length === 0 && steppers.length === 0) {
    return;
  }

  let toastEl = null;
  let toastTimer = null;

  const ensureToast = () => {
    if (toastEl) {
      return toastEl;
    }

    toastEl = document.createElement('div');
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.setAttribute('data-testid', 'cart-toast');
    toastEl.className = 'fixed bottom-4 inset-x-4 sm:inset-x-auto sm:end-6 sm:max-w-md z-50 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-3.5 shadow-xl transition-all duration-200 opacity-0 translate-y-3 pointer-events-none';
    document.body.appendChild(toastEl);
    return toastEl;
  };

  const showToast = (html, isError = false, persistent = false) => {
    const el = ensureToast();
    el.innerHTML = html;
    el.classList.toggle('border-red-300', isError);
    el.classList.toggle('bg-red-50', isError);
    el.classList.remove('opacity-0', 'translate-y-3', 'pointer-events-none');
    el.classList.add('opacity-100', 'translate-y-0');

    if (toastTimer) {
      window.clearTimeout(toastTimer);
      toastTimer = null;
    }

    if (!persistent) {
      toastTimer = window.setTimeout(() => {
        el.classList.remove('opacity-100', 'translate-y-0');
        el.classList.add('opacity-0', 'translate-y-3', 'pointer-events-none');
      }, 4200);
    }
  };

  const renderPersistentCartBar = (summaryText, cartUrl, checkoutUrl, viewCartLabel, checkoutLabel) => {
    const safeSummary = String(summaryText || '').replace(/</g, '&lt;');
    const safeCartLabel = String(viewCartLabel || 'Cart').replace(/</g, '&lt;');
    const safeCheckoutLabel = String(checkoutLabel || 'Checkout').replace(/</g, '&lt;');
    const safeCartUrl = String(cartUrl || '/cart');
    const safeCheckoutUrl = String(checkoutUrl || '/checkout');

    showToast(
      '<div class="flex flex-col gap-2.5">'
        + '<div class="flex items-center justify-between gap-2">'
        + '<span class="text-sm font-bold text-emerald-700 dark:text-emerald-400">✓ ' + safeSummary + '</span>'
        + '</div>'
        + '<div class="flex items-center gap-2">'
        + '<a href="' + safeCartUrl + '" class="flex-1 inline-flex min-h-[40px] items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1.5 text-xs font-bold text-[var(--color-text)] hover:border-[var(--color-primary)]">' + safeCartLabel + '</a>'
        + '<a href="' + safeCheckoutUrl + '" class="flex-1 inline-flex min-h-[40px] items-center justify-center rounded-xl bg-[var(--color-primary)] px-3 py-1.5 text-xs font-bold text-white hover:bg-[var(--color-primary-hover)]">' + safeCheckoutLabel + '</a>'
        + '</div>'
        + '</div>',
      false,
      true,
    );
  };

  // If visitor already has items in cart on page load, show persistent bar immediately
  const firstForm = forms[0];
  const initialCartTotal = firstForm ? Number(firstForm.dataset.cartTotal || '0') : 0;
  if (firstForm && initialCartTotal > 0) {
    renderPersistentCartBar(
      firstForm.dataset.cartSummary || '',
      firstForm.dataset.cartUrl || '/cart',
      firstForm.dataset.checkoutUrl || '/checkout',
      firstForm.dataset.viewCartLabel || 'Cart',
      firstForm.dataset.checkoutLabel || 'Checkout',
    );
  }

  const updateNavbarCartCount = (count) => {
    const cartLink = document.querySelector('[data-testid="navbar-cart-link"]');
    if (!cartLink) {
      return;
    }

    let badge = cartLink.querySelector('[data-testid="navbar-cart-count"]');
    if (count <= 0) {
      if (badge) {
        badge.remove();
      }
      return;
    }

    if (!badge) {
      badge = document.createElement('span');
      badge.setAttribute('data-testid', 'navbar-cart-count');
      badge.className = 'absolute -top-1.5 -end-1.5 inline-flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-[var(--color-primary)] text-white text-xs font-bold leading-none';
      cartLink.appendChild(badge);
    }

    badge.textContent = String(count);
  };

  const syncCartControlsForProduct = (productId, qty) => {
    if (!productId) {
      return;
    }

    document.querySelectorAll(`[data-cart-control][data-product-id="${CSS.escape(String(productId))}"]`).forEach((control) => {
      const addForm = control.querySelector('form[action*="/cart/add"]');
      const stepper = control.querySelector('[data-cart-stepper="true"]');
      if (!stepper) {
        return;
      }

      const maxQty = Math.max(1, Number(stepper.dataset.maxQty || '99'));
      const countEl = stepper.querySelector('[data-cart-stepper-count]');
      const decBtn = stepper.querySelector('[data-cart-step="dec"]');
      const incBtn = stepper.querySelector('[data-cart-step="inc"]');
      const removeIcon = decBtn ? decBtn.querySelector('[data-icon-remove]') : null;
      const decIcon = decBtn ? decBtn.querySelector('[data-icon-dec]') : null;

      stepper.dataset.qty = String(qty);

      if (qty > 0) {
        if (addForm) {
          addForm.classList.remove('flex', 'block');
          addForm.classList.add('hidden');
        }
        stepper.classList.remove('hidden');
        stepper.classList.add('inline-flex');

        if (countEl) {
          countEl.textContent = String(qty);
        }

        if (decBtn) {
          const nextLabel = qty <= 1
            ? (stepper.dataset.labelRemove || 'Remove')
            : (stepper.dataset.labelDecrease || 'Decrease');
          decBtn.setAttribute('aria-label', nextLabel);
          decBtn.setAttribute('title', nextLabel);
        }

        if (removeIcon && decIcon) {
          removeIcon.className = qty <= 1 ? 'inline-flex text-[var(--color-error)]' : 'hidden';
          decIcon.className = qty > 1 ? 'inline-flex' : 'hidden';
        }

        if (incBtn) {
          incBtn.disabled = qty >= maxQty;
        }
      } else {
        stepper.classList.remove('inline-flex');
        stepper.classList.add('hidden');
        if (addForm) {
          const displayClass = addForm.dataset.displayClass || 'block';
          addForm.classList.remove('hidden');
          addForm.classList.add(displayClass);
        }
      }
    });
  };

  forms.forEach((form) => {
    if (form.dataset.ajaxCartBound === 'true') {
      return;
    }
    form.dataset.ajaxCartBound = 'true';

    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const submitBtn = form.querySelector('button[type="submit"]');
      const productId = form.dataset.productId || form.querySelector('input[name="product_id"]')?.value || '';

      if (submitBtn) {
        submitBtn.disabled = true;
      }

      try {
        const res = await fetch(form.action, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new FormData(form),
          credentials: 'same-origin',
        });

        const payload = await res.json().catch(() => null);

        if (!res.ok || !payload || !payload.ok) {
          const errMsg = (payload && payload.message) ? payload.message : 'Unable to add item to cart.';
          showToast('<p class="text-sm font-semibold text-red-700">' + errMsg.replace(/</g, '&lt;') + '</p>', true);
          return;
        }

        updateNavbarCartCount(payload.itemCount || 0);

        if (productId && typeof payload.productQuantity === 'number') {
          syncCartControlsForProduct(productId, payload.productQuantity);
        } else if (submitBtn) {
          const labelSpan = submitBtn.querySelector('span');
          if (labelSpan && payload.productButtonLabel) {
            labelSpan.textContent = payload.productButtonLabel;
            submitBtn.dataset.inCart = 'true';
            submitBtn.classList.remove('bg-[var(--color-primary)]', 'hover:bg-[var(--color-primary-hover)]');
            submitBtn.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
          }
        }

        renderPersistentCartBar(
          payload.floatingSummary || payload.message || '',
          payload.cartUrl || '/cart',
          payload.checkoutUrl || '/checkout',
          payload.viewCartLabel || 'Cart',
          payload.checkoutLabel || 'Checkout',
        );
      } catch (_err) {
        form.submit();
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
      }
    });
  });

  steppers.forEach((stepper) => {
    if (stepper.dataset.cartStepperBound === 'true') {
      return;
    }
    stepper.dataset.cartStepperBound = 'true';

    stepper.addEventListener('click', async (event) => {
      const stepBtn = event.target.closest?.('button[data-cart-step]');
      if (!stepBtn || stepBtn.disabled) {
        return;
      }

      const productId = stepper.dataset.productId || '';
      const updateUrl = stepper.dataset.updateUrl || '';
      const csrf = stepper.dataset.csrf || '';
      const currentQty = Math.max(0, Number(stepper.dataset.qty || '0'));
      const maxQty = Math.max(1, Number(stepper.dataset.maxQty || '99'));
      const direction = stepBtn.dataset.cartStep;
      const nextQty = direction === 'inc'
        ? Math.min(maxQty, currentQty + 1)
        : Math.max(0, currentQty - 1);

      if (!productId || !updateUrl || nextQty === currentQty) {
        return;
      }

      const allButtons = stepper.querySelectorAll('button[data-cart-step]');
      allButtons.forEach((btn) => {
        btn.disabled = true;
      });

      try {
        const body = new FormData();
        body.append('_token', csrf);
        body.append('product_id', productId);
        body.append('quantity', String(nextQty));

        const res = await fetch(updateUrl, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body,
          credentials: 'same-origin',
        });

        const payload = await res.json().catch(() => null);

        if (!res.ok || !payload || !payload.ok) {
          const errMsg = (payload && payload.message) ? payload.message : 'Unable to update cart quantity.';
          showToast('<p class="text-sm font-semibold text-red-700">' + errMsg.replace(/</g, '&lt;') + '</p>', true);
          return;
        }

        const confirmedQty = Number(payload.productQuantity ?? nextQty);
        syncCartControlsForProduct(productId, confirmedQty);
        updateNavbarCartCount(payload.itemCount || 0);

        if ((payload.itemCount || 0) > 0) {
          renderPersistentCartBar(
            payload.floatingSummary || payload.message || '',
            payload.cartUrl || '/cart',
            payload.checkoutUrl || '/checkout',
            payload.viewCartLabel || 'Cart',
            payload.checkoutLabel || 'Checkout',
          );
        } else {
          const safeMsg = String(payload.message || '').replace(/</g, '&lt;');
          showToast('<p class="text-sm font-semibold text-[var(--color-text)]">' + safeMsg + '</p>', false, false);
        }
      } finally {
        const latestQty = Math.max(0, Number(stepper.dataset.qty || '0'));
        const decBtn = stepper.querySelector('[data-cart-step="dec"]');
        const incBtn = stepper.querySelector('[data-cart-step="inc"]');
        if (decBtn) {
          decBtn.disabled = false;
        }
        if (incBtn) {
          incBtn.disabled = latestQty >= maxQty;
        }
      }
    });
  });
}

function initAnalyticsBeacons() {
  const pageLocale = document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'ar';

  const sendBeaconEvent = (eventName) => {
    const body = new FormData();
    body.append('event_name', eventName);
    body.append('locale', pageLocale);

    if (typeof navigator.sendBeacon === 'function') {
      navigator.sendBeacon('/analytics/event', body);
      return;
    }

    fetch('/analytics/event', {
      method: 'POST',
      body,
      keepalive: true,
      credentials: 'omit',
    }).catch(() => {});
  };

  if (document.body && document.body.dataset.analyticsBound !== 'true') {
    document.body.dataset.analyticsBound = 'true';

    document.body.addEventListener('click', (event) => {
      const target = event.target instanceof Element ? event.target : null;
      if (!target) {
        return;
      }

      const link = target.closest('a[href]');
      if (link) {
        const href = link.getAttribute('href') || '';
        if (href.startsWith('https://wa.me/') || href.startsWith('https://api.whatsapp.com/')) {
          sendBeaconEvent('whatsapp_click');
          return;
        }
        if (href.startsWith('tel:')) {
          sendBeaconEvent('phone_click');
          return;
        }
      }

      if (target.closest('[data-video-play]')) {
        sendBeaconEvent('video_play');
      }
    });

    document.body.addEventListener('submit', (event) => {
      const form = event.target instanceof HTMLFormElement ? event.target : null;
      if (!form) {
        return;
      }

      const action = form.getAttribute('action') || '';
      if (action.endsWith('/cart/add')) {
        sendBeaconEvent('add_to_cart');
      }
    });
  }
}

function returnToPreviousPage(fallbackUrl = '/admin') {
  try {
    if (window.opener && !window.opener.closed) {
      window.opener.focus();
      window.close();
      return;
    }
  } catch (_err) {
    // Ignore cross-window access errors and fall back cleanly.
  }

  window.close();
  window.setTimeout(() => {
    if (!window.closed) {
      if (document.referrer && document.referrer.startsWith(window.location.origin)) {
        window.location.href = document.referrer;
      } else if (fallbackUrl) {
        window.location.href = fallbackUrl;
      }
    }
  }, 150);
}

function initPreviewCloseButtons() {
  document.querySelectorAll('[data-preview-close="true"]').forEach((button) => {
    if (button.dataset.previewCloseBound === 'true') {
      return;
    }
    button.dataset.previewCloseBound = 'true';

    button.addEventListener('click', (event) => {
      event.preventDefault();
      const fallbackUrl = button.dataset.fallbackUrl || button.getAttribute('href') || '/admin';
      returnToPreviousPage(fallbackUrl);
    });
  });
}

function initPrintButtons() {
  document.querySelectorAll('[data-print-trigger="true"]').forEach((button) => {
    if (button.dataset.printBound === 'true') {
      return;
    }
    button.dataset.printBound = 'true';
    button.addEventListener('click', () => {
      const closeAfterPrint = button.dataset.closeAfterPrint === 'true';
      const fallbackUrl = button.dataset.fallbackUrl || null;

      if (closeAfterPrint) {
        let handled = false;
        const finishPrint = () => {
          if (handled) {
            return;
          }
          handled = true;
          returnToPreviousPage(fallbackUrl);
        };

        window.addEventListener('afterprint', finishPrint, { once: true });
        window.print();
        return;
      }

      window.print();
    });
  });
}

function initWishlistToggles() {
  if (!document.body || document.body.dataset.wishlistBound === 'true') {
    return;
  }
  document.body.dataset.wishlistBound = 'true';

  const heartOutlinePath = 'm480-120-58-52q-101-91-167-157T150-447.5Q111-500 95.5-544T80-634q0-94 63-157t157-63q52 0 99 22t81 62q34-40 81-62t99-22q94 0 157 63t63 157q0 46-15.5 90T810-447.5Q771-395 705-329T538-172l-58 52Zm0-108q96-86 158-147.5t98-107q36-45.5 50-81t14-70.5q0-60-40-100t-100-40q-47 0-87 26.5T518-680h-76q-15-41-55-67.5T300-774q-60 0-100 40t-40 100q0 35 14 70.5t50 81q36 45.5 98 107T480-228Zm0-273Z';
  const heartFilledPath = 'm480-120-58-52q-101-91-167-157T150-447.5Q111-500 95.5-544T80-634q0-94 63-157t157-63q52 0 99 22t81 62q34-40 81-62t99-22q94 0 157 63t63 157q0 46-15.5 90T810-447.5Q771-395 705-329T538-172l-58 52Z';

  const syncNavbarWishlistCount = (count) => {
    const link = document.querySelector('[data-testid="navbar-wishlist-link"]');
    if (!link) {
      return;
    }

    let badge = link.querySelector('[data-testid="navbar-wishlist-count"]');
    if (!badge && count > 0) {
      badge = document.createElement('span');
      badge.setAttribute('data-testid', 'navbar-wishlist-count');
      badge.className = 'absolute -top-1.5 -end-1.5 inline-flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-[var(--color-accent)] text-white text-xs font-bold leading-none';
      link.appendChild(badge);
    }

    if (badge) {
      if (count <= 0) {
        badge.remove();
      } else {
        badge.textContent = String(count);
      }
    }
  };

  document.body.addEventListener('submit', async (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    if (!form || form.dataset.wishlistForm !== 'true') {
      return;
    }

    event.preventDefault();
    const button = form.querySelector('[data-wishlist-button]');
    if (button) {
      button.disabled = true;
    }

    try {
      const res = await fetch(form.action, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: new FormData(form),
        credentials: 'same-origin',
      });

      const payload = await res.json().catch(() => null);
      if (!res.ok || !payload || !payload.ok) {
        form.submit();
        return;
      }

      const active = Boolean(payload.wishlisted);
      if (button) {
        button.dataset.wishlisted = active ? 'true' : 'false';
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        if (payload.label) {
          button.setAttribute('aria-label', payload.label);
        }
        button.classList.toggle('border-[var(--color-accent)]', active);
        button.classList.toggle('bg-[var(--color-accent-tint)]', active);
        button.classList.toggle('text-[var(--color-accent)]', active);
        button.classList.toggle('border-[var(--color-border)]', !active);
        button.classList.toggle('bg-[var(--color-surface)]', !active);

        const pathEl = button.querySelector('svg path');
        if (pathEl) {
          pathEl.setAttribute('d', active ? heartFilledPath : heartOutlinePath);
        }
      }

      syncNavbarWishlistCount(Number(payload.count || 0));
    } catch (_err) {
      form.submit();
    } finally {
      if (button) {
        button.disabled = false;
      }
    }
  });
}

function initCompareToggles() {
  if (!document.body || document.body.dataset.compareBound === 'true') {
    return;
  }
  document.body.dataset.compareBound = 'true';

  document.body.addEventListener('submit', async (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    if (!form || form.dataset.compareForm !== 'true') {
      return;
    }

    event.preventDefault();
    const button = form.querySelector('[data-compare-button]');
    if (button) {
      button.disabled = true;
    }

    try {
      const res = await fetch(form.action, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: new FormData(form),
        credentials: 'same-origin',
      });

      const payload = await res.json().catch(() => null);
      if (!payload) {
        form.submit();
        return;
      }

      if (res.ok && payload.ok && button) {
        const active = Boolean(payload.comparing);
        button.dataset.comparing = active ? 'true' : 'false';
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.classList.toggle('border-[var(--color-primary)]', active);
        button.classList.toggle('bg-[var(--color-primary)]/10', active);
        button.classList.toggle('text-[var(--color-primary-text)]', active);
        button.classList.toggle('border-[var(--color-border)]', !active);
        button.classList.toggle('bg-[var(--color-surface)]', !active);
        button.classList.toggle('text-[var(--color-text-muted)]', !active);
        const span = button.querySelector('span');
        if (span && payload.label) {
          span.textContent = payload.label;
        }
      }

      if (payload.message) {
        let toast = document.getElementById('tiqnia-compare-toast');
        if (!toast) {
          toast = document.createElement('div');
          toast.id = 'tiqnia-compare-toast';
          toast.setAttribute('role', 'status');
          toast.setAttribute('aria-live', 'polite');
          toast.className = 'fixed bottom-4 inset-x-4 sm:inset-x-auto sm:start-6 sm:max-w-sm z-50 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-card)] px-4 py-3 text-sm shadow-xl';
          document.body.appendChild(toast);
        }

        const msgSpan = document.createElement('span');
        msgSpan.className = payload.ok ? 'font-semibold text-[var(--color-text)]' : 'font-semibold text-[var(--color-error)]';
        msgSpan.textContent = String(payload.message);

        toast.replaceChildren(msgSpan);
        if (payload.compareUrl && Number(payload.count || 0) > 0) {
          const link = document.createElement('a');
          link.href = String(payload.compareUrl);
          link.className = 'shrink-0 rounded-lg bg-[var(--color-primary)] px-3 py-1.5 text-xs font-bold text-white hover:bg-[var(--color-primary-hover)]';
          link.textContent = String(payload.openLabel || 'Compare');
          toast.appendChild(link);
        }

        toast.hidden = false;
        window.clearTimeout(Number(toast.dataset.hideTimer || '0'));
        const hideTimer = window.setTimeout(() => {
          toast.hidden = true;
        }, 4500);
        toast.dataset.hideTimer = String(hideTimer);
      }
    } catch (_err) {
      form.submit();
    } finally {
      if (button) {
        button.disabled = false;
      }
    }
  });
}

function bootTiqniaUi() {
  handleLegacyServiceHashes();
  initNoopLinks();
  initCountdownTimers();
  initThemeToggle();
  initMobileMenuPopover();
  initCarousels();
  initAccessibleContactForms();
  initPwa();
  initShopStorefront();
  initProductGallery();
  initCartInteractions();
  initAjaxAddToCart();
  initWishlistToggles();
  initCompareToggles();
  initCheckoutFulfilment();
  initVideoFacades();
  initPreviewCloseButtons();
  initPrintButtons();
  initAnalyticsBeacons();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootTiqniaUi);
} else {
  bootTiqniaUi();
}
