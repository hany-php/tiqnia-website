@php
    use App\Models\Product;
    use App\Models\ProductCategory;
    use App\Services\ProductPlaceholderResolver;

    $record = $getRecord();
    $resolver = app(ProductPlaceholderResolver::class);

    $thumbUrl = null;
    $statusKind = 'icon'; // 'own' | 'category' | 'icon'
    $iconName = 'inventory_2';

    if ($record instanceof Product) {
        $own = $record->coverUrl('thumb');
        if ($own !== null) {
            $thumbUrl = $own;
            $statusKind = 'own';
        } else {
            $catCover = $record->category?->coverUrl('thumb');
            if ($catCover !== null) {
                $thumbUrl = $catCover;
                $statusKind = 'category';
            }
        }
        $iconName = $resolver->forProduct($record)['icon'];
    } elseif ($record instanceof ProductCategory) {
        $own = $record->coverUrl('thumb');
        if ($own !== null) {
            $thumbUrl = $own;
            $statusKind = 'own';
        }
        $iconName = $resolver->iconForCategory($record);
    }

    $badgeLabel = match ($statusKind) {
        'own' => __('ui.admin_visual_status_own'),
        'category' => __('ui.admin_visual_status_category'),
        default => __('ui.admin_visual_status_icon'),
    };
@endphp

<div class="inline-flex items-center justify-center py-1" title="{{ $badgeLabel }}" aria-label="{{ $badgeLabel }}">
    @if ($thumbUrl !== null)
        <div class="relative h-10 w-14 shrink-0 overflow-hidden rounded-lg border {{ $statusKind === 'own' ? 'border-emerald-400/70' : 'border-sky-400/70' }} bg-slate-100 dark:bg-slate-800">
            <img
                src="{{ $thumbUrl }}"
                alt=""
                width="56"
                height="40"
                loading="lazy"
                class="h-full w-full object-cover"
            >
            <span
                class="absolute bottom-0.5 end-0.5 h-2.5 w-2.5 rounded-full ring-2 ring-white dark:ring-slate-900 {{ $statusKind === 'own' ? 'bg-emerald-500' : 'bg-sky-500' }}"
                aria-hidden="true"
            ></span>
        </div>
    @else
        <div class="relative flex h-10 w-14 shrink-0 items-center justify-center rounded-lg border border-dashed border-indigo-400/60 bg-indigo-50/70 text-indigo-700 dark:border-indigo-400/40 dark:bg-indigo-950/50 dark:text-indigo-300">
            <x-ui.material-icon :name="$iconName" class="h-5 w-5" />
        </div>
    @endif
</div>
