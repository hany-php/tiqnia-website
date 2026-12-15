@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => $page->seoTitle ?? ($page->title.' | '.$shell->companyName),
    'description' => $page->seoDescription ?? $shell->tagline,
])

@section('content')
    @if ($page->isPreview)
        <div
            data-testid="page-preview-banner"
            role="status"
            class="bg-[var(--color-accent-tint)] border-b border-[var(--color-accent-border)] text-[var(--color-accent-text)] px-4 py-2.5 text-sm font-semibold"
        >
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-3">
                <span>{{ __('ui.page_preview_banner') }}</span>
                @if (empty($studioMode))
                    <x-ui.preview-close-button />
                @endif
            </div>
        </div>
    @endif

    @foreach ($page->sections as $index => $section)
        @if (! empty($studioMode))
            <div data-studio-section="{{ $index }}" data-studio-label="{{ $section['type']->label() }}" draggable="true" class="relative transition-all">
        @endif
        @include($section['view'], [
            'data' => $section['data'],
            'background' => $section['background'],
            'anchorId' => $section['anchorId'],
            'shell' => $shell,
            'isFirstHeading' => $index === 0,
            'blockIndex' => $index,
            'studioMode' => ! empty($studioMode),
        ])
        @if (! empty($studioMode))
            </div>
        @endif
    @endforeach

    @if (! empty($studioMode))
        <style>
            [data-studio-section] { cursor: pointer; position: relative; }
            [data-studio-section]:hover { outline: 2px dashed var(--color-primary, #3d4199); outline-offset: -2px; }
            [data-studio-section].is-studio-selected { outline: 3px solid var(--color-accent, #e8458f); outline-offset: -3px; }
            [data-studio-section].is-dragging,
            [data-studio-widget].is-dragging { opacity: 0.45; }
            [data-studio-section].is-drag-target {
                outline: 2px dashed #06b6d4;
                outline-offset: -2px;
                background-color: rgba(6, 182, 212, 0.05);
            }

            [data-studio-widget] { cursor: grab; position: relative; transition: outline 0.12s ease, box-shadow 0.12s ease, opacity 0.12s ease; }
            [data-studio-widget]:hover { outline: 2px dashed #06b6d4; outline-offset: 2px; border-radius: 0.5rem; }
            [data-studio-widget].is-studio-widget-selected { outline: 2px solid #22d3ee; outline-offset: 2px; border-radius: 0.5rem; }
            [data-studio-widget].is-drag-target {
                outline: 2px dashed #10b981;
                outline-offset: 2px;
                border-radius: 0.5rem;
                background-color: rgba(16, 185, 129, 0.08);
            }

            .tiqnia-drop-indicator {
                position: fixed;
                z-index: 9999;
                pointer-events: none;
                display: none;
                align-items: center;
                justify-content: center;
                height: 4px;
                border-radius: 9999px;
                background: linear-gradient(90deg, #06b6d4, #10b981, #06b6d4);
                box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.85), 0 0 14px rgba(6, 182, 212, 0.85);
                transition: top 0.06s ease-out, left 0.06s ease-out, width 0.06s ease-out;
            }
            .tiqnia-drop-indicator::before,
            .tiqnia-drop-indicator::after {
                content: '';
                position: absolute;
                top: 50%;
                width: 12px;
                height: 12px;
                border-radius: 9999px;
                background: #06b6d4;
                border: 2px solid #ffffff;
                transform: translateY(-50%);
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
            }
            .tiqnia-drop-indicator::before { left: -6px; }
            .tiqnia-drop-indicator::after { right: -6px; }
            .tiqnia-drop-indicator.is-widget {
                background: linear-gradient(90deg, #10b981, #22d3ee, #10b981);
                box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.85), 0 0 14px rgba(16, 185, 129, 0.85);
            }
            .tiqnia-drop-indicator.is-widget::before,
            .tiqnia-drop-indicator.is-widget::after {
                background: #10b981;
            }
            .tiqnia-drop-indicator-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 12px;
                border-radius: 9999px;
                background: #0f172a;
                color: #ffffff;
                font-size: 12px;
                font-weight: 700;
                white-space: nowrap;
                box-shadow: 0 6px 18px rgba(15, 23, 42, 0.4);
                border: 1.5px solid #22d3ee;
            }
            .tiqnia-drop-indicator.is-widget .tiqnia-drop-indicator-pill {
                background: #065f46;
                border-color: #34d399;
            }

            .tiqnia-preview-bar {
                position: absolute;
                top: 6px;
                inset-inline-start: 8px;
                z-index: 45;
                display: none;
                align-items: center;
                gap: 4px;
                padding: 3px 6px;
                border-radius: 9999px;
                background: #1c1f24;
                color: #f3f4f6;
                font-size: 11px;
                font-weight: 700;
                box-shadow: 0 4px 12px rgba(0,0,0,0.35);
                pointer-events: auto;
            }
            [data-studio-section]:hover > .tiqnia-preview-bar,
            [data-studio-section].is-studio-selected > .tiqnia-preview-bar,
            [data-studio-widget]:hover > .tiqnia-preview-bar,
            [data-studio-widget].is-studio-widget-selected > .tiqnia-preview-bar {
                display: inline-flex;
            }
            .tiqnia-preview-bar.is-widget-bar {
                top: -12px;
                inset-inline-start: 4px;
                background: #0f766e;
            }
            .tiqnia-preview-bar button {
                border: 0;
                background: transparent;
                color: #f3f4f6;
                cursor: pointer;
                padding: 2px 5px;
                border-radius: 9999px;
                font-size: 11px;
                line-height: 1;
            }
            .tiqnia-preview-bar button:hover { background: rgba(255,255,255,0.18); }
            .tiqnia-preview-bar button.is-del:hover { background: #dc2626; }
            .tiqnia-preview-drag { cursor: grab; opacity: 0.85; padding: 0 3px; }
        </style>
        <script>
            (function () {
                const origin = window.location.origin;
                const post = (payload) => {
                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage(payload, origin);
                    }
                };
                const scrollKey = 'tiqnia-studio-scroll:' + window.location.pathname;

                function decorateStudioElements(searchQuery) {
                    const params = new URLSearchParams(searchQuery || window.location.search);
                    const selSec = params.get('selected');
                    const selW = params.get('selectedWidget');

                    document.querySelectorAll('.tiqnia-preview-bar').forEach((b) => b.remove());
                    document.querySelectorAll('.is-studio-selected').forEach((el) => el.classList.remove('is-studio-selected'));
                    document.querySelectorAll('.is-studio-widget-selected').forEach((el) => el.classList.remove('is-studio-widget-selected'));

                    if (selSec !== null) {
                        const secEl = document.querySelector('[data-studio-section="' + selSec + '"]');
                        if (secEl) secEl.classList.add('is-studio-selected');
                        if (selW !== null && secEl) {
                            const wEl = secEl.querySelector('[data-studio-widget="' + selW + '"]');
                            if (wEl) wEl.classList.add('is-studio-widget-selected');
                        }
                    }

                    document.querySelectorAll('[data-studio-section]').forEach((sec) => {
                        const idx = Number(sec.getAttribute('data-studio-section'));
                        const label = sec.getAttribute('data-studio-label') || 'Section';
                        const bar = document.createElement('div');
                        bar.className = 'tiqnia-preview-bar';
                        bar.innerHTML =
                            '<span class="tiqnia-preview-drag" title="اسحب لتحريك القسم">⋮⋮</span>' +
                            '<span>' + label + '</span>' +
                            '<button type="button" data-act="sec-up" title="أعلى">↑</button>' +
                            '<button type="button" data-act="sec-down" title="أسفل">↓</button>' +
                            '<button type="button" data-act="sec-del" class="is-del" title="حذف القسم">🗑</button>';
                        bar.addEventListener('click', (e) => {
                            const btn = e.target.closest('button');
                            if (!btn) return;
                            e.preventDefault();
                            e.stopPropagation();
                            const act = btn.getAttribute('data-act');
                            if (act === 'sec-up') post({ type: 'tiqnia-studio-move-section', index: idx, direction: 'up' });
                            if (act === 'sec-down') post({ type: 'tiqnia-studio-move-section', index: idx, direction: 'down' });
                            if (act === 'sec-del') post({ type: 'tiqnia-studio-delete-section', index: idx });
                        });
                        sec.prepend(bar);
                    });

                    document.querySelectorAll('[data-studio-widget]').forEach((wEl) => {
                        const wIdx = Number(wEl.getAttribute('data-studio-widget'));
                        const sIdx = Number(wEl.getAttribute('data-studio-parent-section'));
                        const wType = wEl.getAttribute('data-flex-widget') || 'widget';
                        const bar = document.createElement('div');
                        bar.className = 'tiqnia-preview-bar is-widget-bar';
                        bar.innerHTML =
                            '<span class="tiqnia-preview-drag" title="اسحب لتحريك العنصر">⋮⋮</span>' +
                            '<span>' + wType + '</span>' +
                            '<button type="button" data-act="w-up" title="أعلى">↑</button>' +
                            '<button type="button" data-act="w-down" title="أسفل">↓</button>' +
                            '<button type="button" data-act="w-del" class="is-del" title="حذف العنصر">🗑</button>';
                        bar.addEventListener('click', (e) => {
                            const btn = e.target.closest('button');
                            if (!btn) return;
                            e.preventDefault();
                            e.stopPropagation();
                            const act = btn.getAttribute('data-act');
                            if (act === 'w-up') post({ type: 'tiqnia-studio-reorder-widget', sectionIndex: sIdx, from: wIdx, to: Math.max(0, wIdx - 1) });
                            if (act === 'w-down') post({ type: 'tiqnia-studio-reorder-widget', sectionIndex: sIdx, from: wIdx, to: wIdx + 1 });
                            if (act === 'w-del') post({ type: 'tiqnia-studio-delete-widget', sectionIndex: sIdx, widgetIndex: wIdx });
                        });
                        wEl.prepend(bar);
                    });
                }

                decorateStudioElements(window.location.search);

                // Zero-flash soft refresh from parent studio
                let softRefreshCtrl = null;
                window.addEventListener('message', async (event) => {
                    if (event.origin !== origin || !event.data || event.data.type !== 'tiqnia-studio-soft-refresh') return;
                    const nextUrl = event.data.url;
                    if (!nextUrl) return;
                    try {
                        if (softRefreshCtrl) softRefreshCtrl.abort();
                        softRefreshCtrl = new AbortController();
                        const res = await fetch(nextUrl, { credentials: 'same-origin', signal: softRefreshCtrl.signal });
                        if (!res.ok) return;
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newMain = doc.querySelector('#main-content');
                        const curMain = document.querySelector('#main-content');
                        if (newMain && curMain) {
                            const y = window.scrollY;
                            curMain.innerHTML = newMain.innerHTML;
                            // Sync theme style tag too
                            const newStyles = doc.querySelectorAll('head style');
                            const curStyles = document.querySelectorAll('head style');
                            if (newStyles.length && curStyles.length) {
                                curStyles[0].textContent = newStyles[0].textContent;
                            }
                            const parsed = new URL(nextUrl, origin);
                            decorateStudioElements(parsed.search);
                            window.scrollTo(0, y);
                        }
                    } catch (e) {}
                });

                // Drag & Drop (both in-preview reorder AND sidebar->preview insertion)
                const dropLabels = {
                    before: @json(__('ui.admin_studio_drop_before')),
                    after: @json(__('ui.admin_studio_drop_after')),
                    end: @json(__('ui.admin_studio_drop_end')),
                };

                const dropIndicator = document.createElement('div');
                dropIndicator.className = 'tiqnia-drop-indicator';
                dropIndicator.setAttribute('aria-hidden', 'true');
                dropIndicator.innerHTML = '<span class="tiqnia-drop-indicator-pill"></span>';
                document.body.appendChild(dropIndicator);
                const dropPill = dropIndicator.querySelector('.tiqnia-drop-indicator-pill');

                let dragKind = null;
                let dragFrom = null;
                let dragParentSec = null;
                let lastDropPos = 'before';
                let lastDropTarget = null;

                function clearDropIndicator() {
                    dropIndicator.style.display = 'none';
                    dropIndicator.classList.remove('is-widget');
                    document.querySelectorAll('.is-drag-target').forEach((el) => el.classList.remove('is-drag-target'));
                    lastDropTarget = null;
                }

                function showDropIndicator(targetEl, pos, isWidget, labelText) {
                    document.querySelectorAll('.is-drag-target').forEach((el) => {
                        if (el !== targetEl) el.classList.remove('is-drag-target');
                    });

                    if (targetEl && targetEl.matches('[data-studio-widget], [data-studio-section]')) {
                        targetEl.classList.add('is-drag-target');
                        const rect = targetEl.getBoundingClientRect();
                        const lineY = pos === 'after' ? rect.bottom : rect.top;
                        const clampedY = Math.max(18, Math.min(window.innerHeight - 18, lineY));
                        const insetX = Math.max(12, rect.left + 8);
                        const barWidth = Math.max(120, Math.min(window.innerWidth - 24, rect.width - 16));

                        dropIndicator.style.top = (clampedY - 2) + 'px';
                        dropIndicator.style.left = insetX + 'px';
                        dropIndicator.style.width = barWidth + 'px';
                        dropIndicator.classList.toggle('is-widget', isWidget);
                        dropIndicator.style.display = 'flex';
                        if (dropPill) {
                            const arrow = pos === 'after' ? '↓' : '↑';
                            const prefix = pos === 'after' ? dropLabels.after : dropLabels.before;
                            dropPill.textContent = arrow + ' ' + prefix + ' ' + labelText;
                        }
                    } else {
                        const sections = document.querySelectorAll('[data-studio-section]');
                        const lastSec = sections.length > 0 ? sections[sections.length - 1] : null;
                        const y = lastSec ? Math.min(window.innerHeight - 28, lastSec.getBoundingClientRect().bottom + 4) : 120;
                        dropIndicator.style.top = Math.max(24, y) + 'px';
                        dropIndicator.style.left = '24px';
                        dropIndicator.style.width = Math.max(160, window.innerWidth - 48) + 'px';
                        dropIndicator.classList.remove('is-widget');
                        dropIndicator.style.display = 'flex';
                        if (dropPill) {
                            dropPill.textContent = '+ ' + dropLabels.end;
                        }
                    }
                }

                document.addEventListener('dragstart', (e) => {
                    const wEl = e.target.closest('[data-studio-widget]');
                    if (wEl) {
                        dragKind = 'widget';
                        dragFrom = Number(wEl.getAttribute('data-studio-widget'));
                        dragParentSec = Number(wEl.getAttribute('data-studio-parent-section'));
                        wEl.classList.add('is-dragging');
                        e.stopPropagation();
                        return;
                    }
                    const sEl = e.target.closest('[data-studio-section]');
                    if (sEl) {
                        dragKind = 'section';
                        dragFrom = Number(sEl.getAttribute('data-studio-section'));
                        dragParentSec = null;
                        sEl.classList.add('is-dragging');
                    }
                });

                document.addEventListener('dragend', () => {
                    document.querySelectorAll('.is-dragging').forEach((el) => el.classList.remove('is-dragging'));
                    clearDropIndicator();
                    dragKind = null;
                    dragFrom = null;
                    dragParentSec = null;
                });

                document.addEventListener('dragleave', (e) => {
                    if (e.relatedTarget === null || !document.documentElement.contains(e.relatedTarget)) {
                        clearDropIndicator();
                    }
                });

                document.addEventListener('dragover', (e) => {
                    const wEl = dragKind === 'section' ? null : e.target.closest('[data-studio-widget]');
                    const sEl = e.target.closest('[data-studio-section]');
                    const target = wEl || sEl || document.querySelector('#main-content');
                    if (!target) return;

                    e.preventDefault();
                    if (e.dataTransfer) {
                        e.dataTransfer.dropEffect = dragKind ? 'move' : 'copy';
                    }

                    // Smooth edge auto-scroll when dragging near top/bottom of preview viewport
                    if (e.clientY < 64) {
                        window.scrollBy(0, -14);
                    } else if (e.clientY > window.innerHeight - 64) {
                        window.scrollBy(0, 14);
                    }

                    if (wEl) {
                        const rect = wEl.getBoundingClientRect();
                        lastDropPos = (e.clientY - rect.top) > (rect.height / 2) ? 'after' : 'before';
                        lastDropTarget = wEl;
                        const label = wEl.getAttribute('data-flex-widget') || 'widget';
                        showDropIndicator(wEl, lastDropPos, true, label);
                    } else if (sEl) {
                        const rect = sEl.getBoundingClientRect();
                        lastDropPos = (e.clientY - rect.top) > (rect.height / 2) ? 'after' : 'before';
                        lastDropTarget = sEl;
                        const label = sEl.getAttribute('data-studio-label') || 'Section';
                        showDropIndicator(sEl, lastDropPos, false, label);
                    } else {
                        lastDropPos = 'end';
                        lastDropTarget = null;
                        showDropIndicator(null, 'end', false, '');
                    }
                });

                document.addEventListener('drop', (e) => {
                    e.preventDefault();
                    const dropPos = lastDropPos;
                    const dropTarget = lastDropTarget;
                    document.querySelectorAll('.is-dragging').forEach((el) => el.classList.remove('is-dragging'));
                    clearDropIndicator();

                    // Check if dropped from the Sidebar palette
                    const rawTransfer = e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
                    if (rawTransfer && rawTransfer.startsWith('{')) {
                        try {
                            const payload = JSON.parse(rawTransfer);
                            if (payload && payload.source === 'sidebar') {
                                if (payload.kind === 'block') {
                                    const sEl = e.target.closest('[data-studio-section]') || (dropTarget && dropTarget.closest ? dropTarget.closest('[data-studio-section]') : null);
                                    const baseIdx = sEl ? Number(sEl.getAttribute('data-studio-section')) : null;
                                    const atIndex = baseIdx === null ? null : (dropPos === 'after' ? baseIdx + 1 : baseIdx);
                                    post({ type: 'tiqnia-studio-drop-block', blockType: payload.type, atIndex });
                                    return;
                                }
                                if (payload.kind === 'widget') {
                                    const wEl = e.target.closest('[data-studio-widget]') || (dropTarget && dropTarget.matches && dropTarget.matches('[data-studio-widget]') ? dropTarget : null);
                                    const sEl = e.target.closest('[data-studio-section]') || (dropTarget && dropTarget.closest ? dropTarget.closest('[data-studio-section]') : null);
                                    const sectionIndex = wEl
                                        ? Number(wEl.getAttribute('data-studio-parent-section'))
                                        : (sEl ? Number(sEl.getAttribute('data-studio-section')) : null);
                                    const baseWIdx = wEl ? Number(wEl.getAttribute('data-studio-widget')) : null;
                                    const atWidgetIndex = baseWIdx === null ? null : (dropPos === 'after' ? baseWIdx + 1 : baseWIdx);
                                    post({ type: 'tiqnia-studio-drop-widget', widgetType: payload.type, sectionIndex, atWidgetIndex });
                                    return;
                                }
                            }
                        } catch (err) {}
                    }

                    if (!dragKind) return;
                    if (dragKind === 'widget') {
                        const target = e.target.closest('[data-studio-widget]');
                        if (target) {
                            const rawTo = Number(target.getAttribute('data-studio-widget'));
                            const tSec = Number(target.getAttribute('data-studio-parent-section'));
                            if (tSec === dragParentSec) {
                                const total = document.querySelectorAll('[data-studio-widget][data-studio-parent-section="' + dragParentSec + '"]').length;
                                let to = dropPos === 'after'
                                    ? (dragFrom < rawTo ? rawTo : rawTo + 1)
                                    : (dragFrom < rawTo ? rawTo - 1 : rawTo);
                                to = Math.max(0, Math.min(total - 1, to));
                                if (dragFrom !== to) {
                                    post({ type: 'tiqnia-studio-reorder-widget', sectionIndex: dragParentSec, from: dragFrom, to });
                                }
                            }
                        }
                    } else if (dragKind === 'section') {
                        const target = e.target.closest('[data-studio-section]');
                        if (target) {
                            const rawTo = Number(target.getAttribute('data-studio-section'));
                            const total = document.querySelectorAll('[data-studio-section]').length;
                            let to = dropPos === 'after'
                                ? (dragFrom < rawTo ? rawTo : rawTo + 1)
                                : (dragFrom < rawTo ? rawTo - 1 : rawTo);
                            to = Math.max(0, Math.min(total - 1, to));
                            if (dragFrom !== to) {
                                post({ type: 'tiqnia-studio-reorder-section', from: dragFrom, to });
                            }
                        }
                    }
                    dragKind = null;
                    dragFrom = null;
                    dragParentSec = null;
                });

                document.addEventListener('click', (e) => {
                    if (e.target.closest('.tiqnia-preview-bar')) return;
                    const linkOrButton = e.target.closest('a, button[type=submit]');
                    if (linkOrButton) e.preventDefault();

                    const wEl = e.target.closest('[data-studio-widget]');
                    if (wEl) {
                        e.preventDefault();
                        e.stopPropagation();
                        document.querySelectorAll('.is-studio-widget-selected').forEach((el) => el.classList.remove('is-studio-widget-selected'));
                        wEl.classList.add('is-studio-widget-selected');
                        post({
                            type: 'tiqnia-studio-select-widget',
                            sectionIndex: Number(wEl.getAttribute('data-studio-parent-section')),
                            widgetIndex: Number(wEl.getAttribute('data-studio-widget')),
                        });
                        return;
                    }

                    const section = e.target.closest('[data-studio-section]');
                    if (!section) return;
                    e.preventDefault();
                    e.stopPropagation();
                    document.querySelectorAll('.is-studio-selected').forEach((el) => el.classList.remove('is-studio-selected'));
                    section.classList.add('is-studio-selected');
                    post({
                        type: 'tiqnia-studio-select',
                        index: Number(section.getAttribute('data-studio-section')),
                    });
                }, true);

                document.addEventListener('submit', (e) => e.preventDefault(), true);
            })();
        </script>
    @endif
@endsection
