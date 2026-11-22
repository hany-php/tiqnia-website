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
        @include($section['view'], [
            'data' => $section['data'],
            'background' => $section['background'],
            'anchorId' => $section['anchorId'],
            'shell' => $shell,
            'isFirstHeading' => $index === 0,
            'blockIndex' => $index,
        ])
    @endforeach
@endsection
