@extends('layouts.app', [
    'seo' => $seo ?? null,
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
])

@section('content')
    <section class="w-full py-12 md:py-16 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[var(--color-text)] mb-4">
                {{ __('ui.blog_page_title') }}
            </h1>
            <p class="max-w-3xl mx-auto text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-8">
                {{ __('ui.blog_page_subtitle') }}
            </p>

            <form
                method="GET"
                action="{{ $baseBlogUrl }}"
                class="max-w-xl mx-auto flex flex-wrap items-center justify-center gap-2 mb-6"
            >
                @if ($activeCategorySlug !== '')
                    <input type="hidden" name="category" value="{{ $activeCategorySlug }}">
                @endif
                <div class="relative flex-1 min-w-[220px]">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="{{ __('ui.blog_search_placeholder') }}"
                        aria-label="{{ __('ui.blog_search_placeholder') }}"
                        class="w-full min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm text-[var(--color-text)] focus:border-[var(--color-primary)] focus:outline-none"
                    >
                </div>
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl bg-[var(--color-primary)] px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-primary-hover)]"
                >
                    <x-ui.material-icon name="search" class="h-4 w-4" />
                    <span>{{ __('ui.blog_search_submit') }}</span>
                </button>
            </form>

            @if (count($categories) > 0)
                <nav aria-label="{{ __('ui.blog_categories_filter_label') }}" class="flex flex-wrap items-center justify-center gap-2.5">
                    <a
                        href="{{ $baseBlogUrl }}"
                        @if ($activeCategorySlug === '') aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                            'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $activeCategorySlug === '',
                            'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => $activeCategorySlug !== '',
                        ])
                    >
                        <x-ui.material-icon name="article" class="w-4 h-4 shrink-0" />
                        <span>{{ __('ui.blog_filter_all') }}</span>
                    </a>

                    @foreach ($categories as $category)
                        @php
                            $isCurrent = $activeCategorySlug === $category['slug'];
                        @endphp
                        <a
                            href="{{ $category['url'] }}"
                            @if ($isCurrent) aria-current="page" @endif
                            @class([
                                'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                                'bg-[var(--color-primary)] text-white border-[var(--color-primary)]' => $isCurrent,
                                'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:border-[var(--color-primary)]' => ! $isCurrent,
                            ])
                        >
                            <x-ui.material-icon :name="$category['icon']" class="w-4 h-4 shrink-0" />
                            <span>{{ $category['name'] }} ({{ $category['postsCount'] }})</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>

    <section class="w-full py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="sr-only">{{ __('ui.blog_page_title') }}</h2>

            @if (count($posts) === 0)
                <div class="max-w-xl mx-auto text-center p-8 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                    <p class="text-base text-[var(--color-text-muted)] mb-5">
                        {{ __('ui.blog_empty_state') }}
                    </p>
                    @if ($activeCategorySlug !== '' || $search !== '')
                        <a
                            href="{{ $baseBlogUrl }}"
                            class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-[var(--color-primary)] text-white text-sm font-semibold hover:bg-[var(--color-primary-hover)] transition-colors"
                        >
                            {{ __('ui.blog_reset_filters') }}
                        </a>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($posts as $post)
                        <x-blog.post-card :post="$post" :show-reading-time="$showReadingTime" :eager="$loop->index < 3" />
                    @endforeach
                </div>

                @if ($paginator->hasPages())
                    <div class="mt-10">
                        {{ $paginator->links('components.ui.pagination') }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
