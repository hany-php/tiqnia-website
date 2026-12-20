@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
    $cols = (int) ($data['columns'] ?? 3);
    $gridClass = $cols === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
    $bundles = is_array($data['bundles'] ?? null) ? $data['bundles'] : [];
    $locale = (string) ($data['locale'] ?? app()->getLocale());
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="product_bundles"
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

        @if (count($bundles) > 0)
            <div class="grid {{ $gridClass }} gap-6">
                @foreach ($bundles as $bundle)
                    @php
                        $bundleTitle = (string) $bundle->getTranslation('name', $locale, true);
                        $bundleCover = $bundle->coverUrl('card');
                        $effectiveStock = $bundle->effectiveStock();
                        $savingsPercent = $bundle->savingsPercent();
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] shadow-xs transition-all hover:border-[var(--color-primary)] hover:shadow-md">
                        <div class="relative aspect-[16/10] overflow-hidden border-b border-[var(--color-border)] bg-[var(--color-surface)]">
                            @if ($bundleCover !== null)
                                <img src="{{ $bundleCover }}" alt="{{ $bundleTitle }}" width="720" height="480" loading="lazy" class="h-full w-full object-contain">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-[var(--color-primary-text)]">
                                    <x-ui.material-icon name="inventory" class="w-16 h-16 opacity-60" />
                                </div>
                            @endif

                            @if ($savingsPercent > 0)
                                <span class="absolute top-3 start-3 inline-flex items-center gap-1 rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-1 text-xs font-extrabold text-[var(--color-error)]" dir="ltr">
                                    <x-ui.material-icon name="local_offer" class="w-3.5 h-3.5" />
                                    <span>-{{ $savingsPercent }}%</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5 gap-4">
                            <div class="space-y-2">
                                <h3 class="text-lg font-extrabold text-[var(--color-text)] leading-snug">
                                    <a href="{{ $bundle->publicUrl($locale) }}" class="hover:text-[var(--color-primary-text)]">{{ $bundleTitle }}</a>
                                </h3>
                                <p class="text-xs font-medium text-[var(--color-text-muted)]">
                                    {{ __('ui.bundle_includes_count', ['count' => $bundle->items->count()]) }}
                                </p>
                            </div>

                            <div class="space-y-3 border-t border-[var(--color-border)] pt-4">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <span class="tiqnia-price-text text-xl font-extrabold">{{ $bundle->formattedBundlePrice($locale) }}</span>
                                        @if ($bundle->savingsAmount() > 0)
                                            <span class="text-xs text-[var(--color-text-muted)] line-through">{{ $bundle->formattedComponentsTotal($locale) }}</span>
                                        @endif
                                    </div>
                                    @if ($effectiveStock > 0)
                                        <span class="text-xs font-bold text-[var(--color-success)]">{{ __('ui.store_in_stock') }}</span>
                                    @else
                                        <span class="text-xs font-bold text-[var(--color-error)]">{{ __('ui.store_out_of_stock') }}</span>
                                    @endif
                                </div>

                                <a
                                    href="{{ $bundle->publicUrl($locale) }}"
                                    class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-4 py-2 text-sm font-bold text-white transition-colors"
                                >
                                    <span>{{ __('ui.bundle_view_details') }}</span>
                                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div @class([
                'text-center py-10 px-6 rounded-[var(--radius-card)] border',
                'border-white/20 bg-white/5 text-slate-200' => $inverted,
                'border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' => ! $inverted,
            ])>
                <p class="text-sm sm:text-base">{{ __('ui.bundles_empty_state') }}</p>
            </div>
        @endif

        @if (! empty($data['show_view_all']) && ! empty($data['bundles_url']))
            <div class="mt-8 text-center">
                <a
                    href="{{ $data['bundles_url'] }}"
                    @class([
                        'inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl text-sm font-semibold transition-colors',
                        'bg-white text-[var(--color-primary)] hover:bg-slate-100' => $inverted,
                        'border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text)] hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]' => ! $inverted,
                    ])
                >
                    <span>{{ __('ui.bundles_view_all_btn') }}</span>
                    <x-ui.material-icon name="arrow_forward" class="w-4 h-4 shrink-0" />
                </a>
            </div>
        @endif
    </div>
</section>
