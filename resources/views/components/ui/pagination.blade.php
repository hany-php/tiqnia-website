@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('ui.pagination_nav_label') }}" class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <p class="text-sm text-[var(--color-text-muted)]">
            {{ __('ui.pagination_showing', [
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total(),
            ]) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1.5">
            {{-- Previous Page Link --}}
            <li>
                @if ($paginator->onFirstPage())
                    <button
                        type="button"
                        disabled
                        aria-label="{{ __('ui.pagination_previous') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-medium text-[var(--color-text-muted)] opacity-50 cursor-not-allowed"
                    >
                        {{ __('ui.pagination_previous') }}
                    </button>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                    >
                        {{ __('ui.pagination_previous') }}
                    </a>
                @endif
            </li>

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li>
                        <span class="inline-flex items-center justify-center min-h-[44px] px-2 text-sm text-[var(--color-text-muted)]" aria-hidden="true">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page === $paginator->currentPage())
                                <span
                                    aria-current="page"
                                    class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-lg bg-[var(--color-primary)] text-sm font-bold text-white"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    aria-label="{{ __('ui.pagination_goto_page', ['page' => $page]) }}"
                                    class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                                >
                                    {{ $page }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            <li>
                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                    >
                        {{ __('ui.pagination_next') }}
                    </a>
                @else
                    <button
                        type="button"
                        disabled
                        aria-label="{{ __('ui.pagination_next') }}"
                        class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-sm font-medium text-[var(--color-text-muted)] opacity-50 cursor-not-allowed"
                    >
                        {{ __('ui.pagination_next') }}
                    </button>
                @endif
            </li>
        </ul>
    </nav>
@endif
