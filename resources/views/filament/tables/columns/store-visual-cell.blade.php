@php
    use App\Models\Product;
    use App\Models\ProductCategory;
    use App\Models\Project;
    use App\Models\ProjectCategory;
    use App\Models\Service;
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
    } elseif ($record instanceof Project) {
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
        $iconName = $record->resolvedIcon();
    } elseif ($record instanceof ProjectCategory) {
        $own = $record->coverUrl('thumb');
        if ($own !== null) {
            $thumbUrl = $own;
            $statusKind = 'own';
        }
        $iconName = $record->resolvedIcon();
    } elseif ($record instanceof Service) {
        $own = $record->resolvedCover('thumb');
        if ($own !== null) {
            $thumbUrl = $own;
            $statusKind = 'own';
        }
        $iconName = $record->resolvedIcon();
    }

    $badgeLabel = match ($statusKind) {
        'own' => __('ui.admin_visual_status_own'),
        'category' => __('ui.admin_visual_status_category'),
        default => __('ui.admin_visual_status_icon'),
    };
@endphp

<div class="tiqnia-admin-visual-wrap" title="{{ $badgeLabel }}" aria-label="{{ $badgeLabel }}">
    @if ($thumbUrl !== null)
        <div class="tiqnia-admin-visual-box {{ $statusKind === 'own' ? 'tiqnia-admin-visual-box--own' : 'tiqnia-admin-visual-box--category' }}">
            <img
                src="{{ $thumbUrl }}"
                alt=""
                width="56"
                height="40"
                loading="lazy"
                class="tiqnia-admin-visual-img"
            >
            <span
                class="tiqnia-admin-visual-dot {{ $statusKind === 'own' ? 'tiqnia-admin-visual-dot--own' : 'tiqnia-admin-visual-dot--category' }}"
                aria-hidden="true"
            ></span>
        </div>
    @else
        <div class="tiqnia-admin-visual-box tiqnia-admin-visual-box--icon">
            <x-ui.material-icon :name="$iconName" class="tiqnia-admin-visual-icon" />
        </div>
    @endif
</div>
