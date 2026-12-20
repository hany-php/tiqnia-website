@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="order_tracking"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-orders.track-widget
            :action="$data['action'] ?? url('/track-order')"
            :shell="$shell"
            :heading="$data['heading'] ?? __('ui.track_order_page_title')"
            :subheading="$data['subheading'] ?? __('ui.track_order_page_subtitle')"
            :inverted="$inverted"
            :show-heading="true"
            :heading-tag="$headingTag"
        />
    </div>
</section>
