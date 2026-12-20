@props(['data', 'background', 'anchorId' => null, 'shell', 'isFirstHeading' => false])

@php
    $inverted = $background->isInverted();
    $headingTag = $isFirstHeading ? 'h1' : 'h2';
@endphp

<section
    @if ($anchorId) id="{{ $anchorId }}" @endif
    data-block-type="warranty_lookup"
    class="w-full py-14 md:py-20 {{ $background->sectionClasses() }}"
>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-warranty.lookup-widget
            :action="$data['action'] ?? url('/warranty')"
            :heading="$data['heading'] ?? __('ui.warranty_page_title')"
            :subheading="$data['subheading'] ?? __('ui.warranty_page_subtitle')"
            :inverted="$inverted"
            :show-heading="true"
            :heading-tag="$headingTag"
        />
    </div>
</section>
