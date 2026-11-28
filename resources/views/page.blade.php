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
            class="bg-[var(--color-accent-tint)] border-b border-[var(--color-accent-border)] text-[var(--color-accent-text)] px-4 py-2.5 text-center text-sm font-semibold"
        >
            {{ __('ui.page_preview_banner') }}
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
            [data-studio-section].is-drag-over { box-shadow: inset 0 4px 0 0 #22d3ee; }

            [data-studio-widget] { cursor: grab; position: relative; transition: outline 0.12s ease, box-shadow 0.12s ease; }
            [data-studio-widget]:hover { outline: 2px dashed #06b6d4; outline-offset: 2px; border-radius: 0.5rem; }
            [data-studio-widget].is-studio-widget-selected { outline: 2px solid #22d3ee; outline-offset: 2px; border-radius: 0.5rem; }
            [data-studio-widget].is-drag-over { box-shadow: 0 -4px 0 0 #22d3ee; }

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
                let dragKind = null;
                let dragFrom = null;
                let dragParentSec = null;

                document.addEventListener('dragstart', (e) => {
                    const wEl = e.target.closest('[data-studio-widget]');
                    if (wEl) {
                        dragKind = 'widget';
                        dragFrom = Number(wEl.getAttribute('data-studio-widget'));
                        dragParentSec = Number(wEl.getAttribute('data-studio-parent-section'));
                        e.stopPropagation();
                        return;
                    }
                    const sEl = e.target.closest('[data-studio-section]');
                    if (sEl) {
                        dragKind = 'section';
                        dragFrom = Number(sEl.getAttribute('data-studio-section'));
                        dragParentSec = null;
                    }
                });

                document.addEventListener('dragover', (e) => {
                    const target = e.target.closest('[data-studio-widget]') || e.target.closest('[data-studio-section]') || document.querySelector('#main-content');
                    if (!target) return;
                    e.preventDefault();
                    document.querySelectorAll('.is-drag-over').forEach((el) => el.classList.remove('is-drag-over'));
                    if (target.matches('[data-studio-widget], [data-studio-section]')) {
                        target.classList.add('is-drag-over');
                    }
                });

                document.addEventListener('drop', (e) => {
                    e.preventDefault();
                    document.querySelectorAll('.is-drag-over').forEach((el) => el.classList.remove('is-drag-over'));

                    // Check if dropped from the Sidebar palette
                    const rawTransfer = e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
                    if (rawTransfer && rawTransfer.startsWith('{')) {
                        try {
                            const payload = JSON.parse(rawTransfer);
                            if (payload && payload.source === 'sidebar') {
                                if (payload.kind === 'block') {
                                    const sEl = e.target.closest('[data-studio-section]');
                                    const atIndex = sEl ? Number(sEl.getAttribute('data-studio-section')) : null;
                                    post({ type: 'tiqnia-studio-drop-block', blockType: payload.type, atIndex });
                                    return;
                                }
                                if (payload.kind === 'widget') {
                                    const wEl = e.target.closest('[data-studio-widget]');
                                    const sEl = e.target.closest('[data-studio-section]');
                                    const sectionIndex = wEl
                                        ? Number(wEl.getAttribute('data-studio-parent-section'))
                                        : (sEl ? Number(sEl.getAttribute('data-studio-section')) : null);
                                    const atWidgetIndex = wEl ? Number(wEl.getAttribute('data-studio-widget')) : null;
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
                            const to = Number(target.getAttribute('data-studio-widget'));
                            const tSec = Number(target.getAttribute('data-studio-parent-section'));
                            if (tSec === dragParentSec && dragFrom !== to) {
                                post({ type: 'tiqnia-studio-reorder-widget', sectionIndex: dragParentSec, from: dragFrom, to });
                            }
                        }
                    } else if (dragKind === 'section') {
                        const target = e.target.closest('[data-studio-section]');
                        if (target) {
                            const to = Number(target.getAttribute('data-studio-section'));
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
