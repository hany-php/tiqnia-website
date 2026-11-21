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

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initMobileMenuPopover();
  });
} else {
  initThemeToggle();
  initMobileMenuPopover();
}
