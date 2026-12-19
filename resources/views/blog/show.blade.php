@extends('layouts.app', [
    'seo' => $seo ?? null,
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
])

@section('content')
    @if ($isPreview)
        <div class="w-full bg-amber-600 text-white py-2.5 px-4 text-sm font-semibold" role="status">
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-3">
                <span>{{ __('ui.blog_preview_banner') }}</span>
                <x-ui.preview-close-button />
            </div>
        </div>
    @endif

    <article class="w-full">
        <header class="w-full py-10 md:py-14 border-b border-[var(--color-border)] bg-[var(--color-surface-card)]">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <nav aria-label="{{ __('ui.breadcrumb_label') }}" class="mb-5 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-[var(--color-text-muted)]">
                    <a href="{{ $locale === 'en' ? '/en' : '/' }}" class="hover:text-[var(--color-primary)] transition-colors">
                        {{ __('ui.breadcrumb_home') }}
                    </a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ $baseBlogUrl }}" class="hover:text-[var(--color-primary)] transition-colors">
                        {{ __('ui.blog_page_title') }}
                    </a>
                    @if (! empty($post['categoryName']))
                        <span aria-hidden="true">/</span>
                        <a href="{{ $post['categoryUrl'] }}" class="hover:text-[var(--color-primary)] transition-colors">
                            {{ $post['categoryName'] }}
                        </a>
                    @endif
                </nav>

                @if (! empty($post['categoryName']))
                    <a
                        href="{{ $post['categoryUrl'] }}"
                        class="mb-4 inline-flex items-center gap-1.5 rounded-full border border-[var(--color-primary)]/30 bg-[var(--color-primary)]/10 px-3.5 py-1 text-xs font-semibold text-[var(--color-primary)] hover:bg-[var(--color-primary)] hover:text-white transition-colors"
                    >
                        <x-ui.material-icon name="article" class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ $post['categoryName'] }}</span>
                    </a>
                @endif

                <h1 class="text-2xl sm:text-4xl lg:text-[2.6rem] font-bold text-[var(--color-text)] leading-tight mb-4">
                    {{ $post['title'] }}
                </h1>

                @if (! empty($post['excerpt']))
                    <p class="text-base sm:text-lg text-[var(--color-text-muted)] leading-relaxed mb-5">
                        {{ $post['excerpt'] }}
                    </p>
                @endif

                <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-[var(--color-text-muted)]">
                    <span class="inline-flex items-center gap-1.5 font-medium text-[var(--color-text)]">
                        <x-ui.material-icon name="person" class="h-4 w-4 shrink-0 text-[var(--color-primary)]" />
                        <span>{{ $post['authorName'] }}</span>
                    </span>
                    @if (! empty($post['publishedAtHuman']))
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.material-icon name="calendar_today" class="h-4 w-4 shrink-0" />
                            <time datetime="{{ $post['publishedAtIso'] }}" dir="ltr">{{ $post['publishedAtHuman'] }}</time>
                        </span>
                    @endif
                    @if ($showReadingTime)
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.material-icon name="schedule" class="h-4 w-4 shrink-0" />
                            <span>{{ __('ui.blog_reading_time', ['minutes' => $post['readingTimeMinutes']]) }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </header>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="{{ $showToc ? 'lg:col-span-8' : 'lg:col-span-10 lg:col-start-2' }} space-y-8">
                    @if (! empty($post['coverHeroUrl']))
                        <div class="overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-slate-900">
                            <img
                                src="{{ $post['coverHeroUrl'] }}"
                                alt="{{ $post['title'] }}"
                                width="1280"
                                height="720"
                                fetchpriority="high"
                                decoding="async"
                                class="w-full h-auto max-h-[460px] object-cover"
                            >
                        </div>
                    @endif

                    @if ($featuredVideo !== null)
                        <section class="space-y-3">
                            <h2 class="text-lg font-bold text-[var(--color-text)]">
                                {{ __('ui.blog_attached_video_heading') }}
                            </h2>
                            <x-videos.player :video="$featuredVideo" />
                        </section>
                    @endif

                    <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-6 sm:p-8">
                        <div class="space-y-4 text-base leading-relaxed text-[var(--color-text)] [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:mt-8 [&_h2]:mb-3 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:mt-6 [&_h3]:mb-2 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:space-y-1.5 [&_ol]:list-decimal [&_ol]:ps-6 [&_ol]:space-y-1.5 [&_a]:text-[var(--color-primary)] [&_a]:underline [&_blockquote]:border-s-4 [&_blockquote]:border-[var(--color-primary)] [&_blockquote]:ps-4 [&_blockquote]:italic [&_blockquote]:text-[var(--color-text-muted)] [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-slate-900 [&_pre]:p-4 [&_pre]:text-slate-100 [&_pre]:text-sm [&_code]:rounded [&_code]:bg-[var(--color-surface)] [&_code]:px-1.5 [&_code]:py-0.5 [&_img]:rounded-xl [&_img]:max-w-full">
                            {!! $post['bodyHtml'] !!}
                        </div>

                        @if (count($post['tags']) > 0)
                            <div class="mt-8 pt-6 border-t border-[var(--color-border)] flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-[var(--color-text-muted)]">
                                    {{ __('ui.blog_tags_label') }}:
                                </span>
                                @foreach ($post['tags'] as $tag)
                                    <a
                                        href="{{ $baseBlogUrl.'?q='.urlencode($tag) }}"
                                        class="inline-flex items-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1 text-xs font-medium text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)] transition-colors"
                                    >
                                        #{{ $tag }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($featuredPlaylist !== null)
                        <section class="space-y-4">
                            <h2 class="text-xl font-bold text-[var(--color-text)]">
                                {{ __('ui.blog_attached_playlist_heading') }}
                            </h2>
                            <div class="max-w-md">
                                <x-videos.playlist-card :playlist="$featuredPlaylist" />
                            </div>
                        </section>
                    @endif

                    @if (count($relatedProducts) > 0)
                        <section class="space-y-4">
                            <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)]">
                                {{ __('ui.blog_related_products_heading') }}
                            </h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                @foreach ($relatedProducts as $product)
                                    <article class="flex flex-col rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-4 gap-3">
                                        <a href="{{ $product['url'] }}" class="font-bold text-base text-[var(--color-text)] hover:text-[var(--color-primary)] transition-colors">
                                            {{ $product['name'] }}
                                        </a>
                                        <div class="flex items-center justify-between gap-2 text-sm">
                                            <span class="font-bold text-[var(--color-primary)]">
                                                {{ $product['hasPrice'] ? $product['formattedSalePrice'] : __('ui.store_price_on_request') }}
                                            </span>
                                            <a
                                                href="{{ $product['url'] }}"
                                                class="inline-flex min-h-[40px] items-center gap-1 rounded-xl bg-[var(--color-primary)] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[var(--color-primary-hover)] transition-colors"
                                            >
                                                <span>{{ __('ui.blog_view_product_btn') }}</span>
                                                <x-ui.material-icon name="arrow_forward" class="h-3.5 w-3.5" />
                                            </a>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if (count($relatedServices) > 0)
                        <section class="space-y-4">
                            <h2 class="text-xl sm:text-2xl font-bold text-[var(--color-text)]">
                                {{ __('ui.blog_related_services_heading') }}
                            </h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                @foreach ($relatedServices as $service)
                                    <a
                                        href="{{ $service['url'] }}"
                                        class="flex items-start gap-3.5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5 hover:border-[var(--color-primary)] transition-colors"
                                    >
                                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                                            <x-ui.material-icon :name="$service['icon']" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0 space-y-1">
                                            <h3 class="text-base font-bold text-[var(--color-text)]">{{ $service['title'] }}</h3>
                                            @if ($service['summary'] !== '')
                                                <p class="text-xs sm:text-sm text-[var(--color-text-muted)] line-clamp-2">{{ $service['summary'] }}</p>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- Direct Consultation CTA --}}
                    <div class="rounded-[var(--radius-card)] border border-[var(--color-primary)]/25 bg-[var(--color-primary)]/5 p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="space-y-1">
                            <h2 class="text-lg font-bold text-[var(--color-text)]">{{ __('ui.blog_cta_heading') }}</h2>
                            <p class="text-sm text-[var(--color-text-muted)]">{{ __('ui.blog_cta_subtitle') }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2.5 shrink-0">
                            <a
                                href="{{ $shell->whatsappHref }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-primary-hover)] transition-colors"
                            >
                                <x-ui.material-icon name="chat" class="h-4 w-4 shrink-0" />
                                <span>{{ __('ui.whatsapp_cta') }}</span>
                            </a>
                            <a
                                href="{{ $locale === 'en' ? '/en/contact' : '/contact' }}"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)] px-5 py-2.5 text-sm font-semibold text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                            >
                                <span>{{ __('ui.nav_contact') }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                @if ($showToc)
                    <aside class="lg:col-span-4 lg:sticky lg:top-24">
                        <nav aria-label="{{ __('ui.blog_toc_heading') }}" class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-5">
                            <h2 class="text-base font-bold text-[var(--color-text)] mb-3 pb-2.5 border-b border-[var(--color-border)]">
                                {{ __('ui.blog_toc_heading') }}
                            </h2>
                            <ol class="space-y-2 text-sm">
                                @foreach ($post['toc'] as $heading)
                                    <li class="{{ $heading['level'] === 3 ? 'ps-4' : '' }}">
                                        <a
                                            href="#{{ $heading['id'] }}"
                                            class="block py-1 text-[var(--color-text-muted)] hover:text-[var(--color-primary)] transition-colors"
                                        >
                                            {{ $heading['text'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    </aside>
                @endif
            </div>

            @if (count($relatedPosts) > 0)
                <section class="mt-14 pt-10 border-t border-[var(--color-border)] space-y-6">
                    <h2 class="text-2xl font-bold text-[var(--color-text)]">
                        {{ __('ui.blog_related_posts_heading') }}
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @foreach ($relatedPosts as $related)
                            <x-blog.post-card :post="$related" :show-reading-time="$showReadingTime" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </article>
@endsection
