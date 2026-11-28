@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $columns = (int) ($data['columns'] ?? 3);
    $gridColsClass = match ($columns) {
        2 => 'grid-cols-1 md:grid-cols-2',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
    };
    $products = is_array($data['products'] ?? null) ? $data['products'] : [];
    $categories = is_array($data['categories'] ?? null) ? $data['categories'] : [];
    $storefront = is_array($data['storefront'] ?? null) ? $data['storefront'] : [];
    $locale = (string) ($data['locale'] ?? app()->getLocale());
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="store_products"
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

        @if (count($categories) > 0)
            <div class="flex flex-wrap items-center justify-center gap-2.5 mb-8">
                @foreach ($categories as $category)
                    <a
                        href="{{ $category['url'] }}"
                        @class([
                            'inline-flex items-center gap-2 min-h-[40px] px-4 py-1.5 rounded-full text-sm font-semibold border transition-colors',
                            'border-white/25 bg-white/10 text-white hover:bg-white/20' => $inverted,
                            'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted,
                        ])
                    >
                        <span>{{ $category['name'] }}</span>
                        <span @class([
                            'text-xs px-2 py-0.5 rounded-full',
                            'bg-white/15 text-white' => $inverted,
                            'bg-[var(--color-surface)] text-[var(--color-text-muted)]' => ! $inverted,
                        ])>
                            {{ $category['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        @if (count($products) > 0)
            <div class="grid {{ $gridColsClass }} gap-6">
                @foreach ($products as $product)
                    <x-shop.product-card
                        :product="$product"
                        :locale="$locale"
                        heading-tag="h3"
                        :storefront="$storefront"
                    />
                @endforeach
            </div>
        @else
            <div @class([
                'text-center py-10 px-6 rounded-[var(--radius-card)] border',
                'border-white/20 bg-white/5 text-slate-200' => $inverted,
                'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' => ! $inverted,
            ])>
                <p class="text-sm sm:text-base">{{ __('ui.store_empty') }}</p>
            </div>
        @endif

        @if (! empty($data['show_view_all']) && ! empty($data['shop_url']))
            <div class="mt-10 text-center">
                <a
                    href="{{ $data['shop_url'] }}"
                    @class([
                        'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl text-sm font-semibold transition-colors',
                        'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                        'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted,
                    ])
                >
                    <span>{{ __('ui.store_view_all_products') }}</span>
                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                </a>
            </div>
        @endif
    </div>
</section>
