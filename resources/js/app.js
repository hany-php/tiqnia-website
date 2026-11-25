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

function bootTiqniaUi() {
  handleLegacyServiceHashes();
  initThemeToggle();
  initMobileMenuPopover();
  initCarousels();
  initAccessibleContactForms();
  initPwa();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootTiqniaUi);
} else {
  bootTiqniaUi();
}
