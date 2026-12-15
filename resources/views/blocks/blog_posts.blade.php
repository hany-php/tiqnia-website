@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $cols = (int) ($data['columns'] ?? 3);
    $gridClass = $cols === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
    $posts = is_array($data['posts'] ?? null) ? $data['posts'] : [];
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="blog_posts"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if (($data['heading'] ?? '') !== '' || ($data['subheading'] ?? '') !== '')
            <div class="max-w-3xl mx-auto text-center mb-10">
                @if (($data['heading'] ?? '') !== '')
                    <{{ $headingTag }} @class([
                        'text-2xl sm:text-3xl lg:text-4xl font-bold mb-4',
                        'text-white' => $inverted,
                        'text-[var(--color-text)]' => ! $inverted,
                    ])>
                        {{ $data['heading'] }}
                    </{{ $headingTag }}>
                @endif

                @if (($data['subheading'] ?? '') !== '')
                    <p @class([
                        'text-base sm:text-lg leading-relaxed',
                        'text-slate-200' => $inverted,
                        'text-[var(--color-text-muted)]' => ! $inverted,
                    ])>
                        {{ $data['subheading'] }}
                    </p>
                @endif
            </div>
        @endif

        @if (count($posts) > 0)
            <div class="grid {{ $gridClass }} gap-6">
                @foreach ($posts as $post)
                    <x-blog.post-card
                        :post="$post"
                        :show-reading-time="(bool) ($data['show_reading_time'] ?? true)"
                    />
                @endforeach
            </div>
        @else
            <div @class([
                'text-center py-10 px-6 rounded-[var(--radius-card)] border',
                'border-white/20 bg-white/5 text-slate-200' => $inverted,
                'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' => ! $inverted,
            ])>
                <p class="text-sm sm:text-base">{{ __('ui.blog_empty_state') }}</p>
            </div>
        @endif

        @if (! empty($data['show_view_all']) && ! empty($data['blog_url']))
            <div class="mt-8 text-center">
                <a
                    href="{{ $data['blog_url'] }}"
                    @class([
                        'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl text-sm font-semibold transition-colors',
                        'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                        'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted,
                    ])
                >
                    <span>{{ __('ui.blog_view_all_btn') }}</span>
                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                </a>
            </div>
        @endif
    </div>
</section>
