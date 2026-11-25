@php
    $pwaEnabled = false;
    $pwaThemeColor = '#3D4199';
    $pwaShortName = 'تقنية';

    try {
        /** @var \App\Settings\PwaSettings $pwaSettings */
        $pwaSettings = app(\App\Settings\PwaSettings::class);
        /** @var \App\Services\PwaManifestBuilder $manifestBuilder */
        $manifestBuilder = app(\App\Services\PwaManifestBuilder::class);

        $pwaEnabled = $pwaSettings->enabled && $pwaSettings->enable_admin_pwa;
        $pwaThemeColor = $manifestBuilder->resolveThemeColor();
        $pwaShortName = $pwaSettings->localizedValue($pwaSettings->short_name, app()->getLocale()) ?: 'تقنية';
    } catch (\Throwable) {
        $pwaEnabled = false;
    }
@endphp
<meta name="theme-color" content="{{ $pwaThemeColor }}">
@if ($pwaEnabled)
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/pwa/apple-touch-icon.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $pwaShortName }}">
@endif
<script>
    (function () {
        var enabled = @js($pwaEnabled);
        if ('serviceWorker' in navigator) {
            if (enabled) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
                });
            } else {
                navigator.serviceWorker.getRegistrations().then(function (regs) {
                    regs.forEach(function (reg) { reg.unregister(); });
                }).catch(function () {});
            }
        }

        if (!enabled) {
            return;
        }

        var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (isStandalone) {
            return;
        }

        var supportsWebInstall = typeof Navigator !== 'undefined' && typeof Navigator.prototype.install === 'function';
        var deferredPrompt = null;

        function getButton() {
            return document.querySelector('[data-admin-pwa-install]');
        }

        function syncVisibility(visible) {
            var btn = getButton();
            if (btn) {
                btn.hidden = !visible;
            }
        }

        window.addEventListener('DOMContentLoaded', function () {
            if (supportsWebInstall || deferredPrompt) {
                syncVisibility(true);
            }
        });

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;
            if (!supportsWebInstall) {
                syncVisibility(true);
            }
        });

        window.addEventListener('appinstalled', function () {
            deferredPrompt = null;
            syncVisibility(false);
        });

        document.addEventListener('click', function (event) {
            var btn = event.target && event.target.closest ? event.target.closest('[data-admin-pwa-install]') : null;
            if (!btn || btn.getAttribute('aria-disabled') === 'true') {
                return;
            }

            btn.setAttribute('aria-disabled', 'true');

            var promise;
            if (supportsWebInstall) {
                promise = navigator.install().then(function () {
                    syncVisibility(false);
                });
            } else if (deferredPrompt) {
                var promptEvent = deferredPrompt;
                deferredPrompt = null;
                promise = promptEvent.prompt().then(function () {
                    return promptEvent.userChoice;
                }).then(function () {
                    if (!deferredPrompt) {
                        syncVisibility(false);
                    }
                });
            } else {
                promise = Promise.resolve();
            }

            promise.catch(function () {}).finally(function () {
                btn.removeAttribute('aria-disabled');
            });
        });
    })();
</script>
