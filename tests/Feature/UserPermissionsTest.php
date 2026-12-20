<?php

declare(strict_types=1);

use App\Enums\AdminPermission;
use App\Enums\FulfilmentMethod;
use App\Filament\Pages\ImportStoreInventory;
use App\Filament\Pages\ImportYoutubeVideos;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageNotificationSettings;
use App\Filament\Pages\ManagePwaSettings;
use App\Filament\Pages\ManageSecurityCenter;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Pages\ManageThemeSettings;
use App\Filament\Pages\ManageVideoSettings;
use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Widgets\TiqniaOverviewWidget;
use App\Models\ContentBlock;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\NavigationItem;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\ShippingZone;
use App\Models\StockAlert;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use App\Services\OrderPlacementService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('sanitizes arbitrary permissions against the closed AdminPermission catalog', function (): void {
    $allModulePermissions = [];

    foreach (AdminPermission::modules() as $module) {
        foreach ($module['permissions'] as $perm) {
            $allModulePermissions[] = $perm->value;
        }
    }

    expect(count(AdminPermission::cases()))->toBe(130)
        ->and(count($allModulePermissions))->toBe(130)
        ->and(AdminPermission::sanitize([
            AdminPermission::ProductsView->value,
            'products.view',
            'unknown.permission',
            '../admin',
            123,
            AdminPermission::OrdersConfirm,
        ]))->toBe([
            'products.view',
            'orders.confirm',
        ]);
});

it('blocks inactive users from panel access and every policy even if marked super admin', function (): void {
    $this->seed(DatabaseSeeder::class);

    $inactive = User::factory()->inactive()->create([
        'is_super_admin' => true,
        'permissions' => AdminPermission::values(),
    ]);

    expect($inactive->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and($inactive->hasPermission(AdminPermission::ProductsView))->toBeFalse()
        ->and($inactive->can('viewAny', Product::class))->toBeFalse()
        ->and($inactive->can('viewAny', User::class))->toBeFalse();

    $this->actingAs($inactive)
        ->get('/admin/products')
        ->assertForbidden();
});

it('enforces default-deny across all admin pages, resources, draft preview, and dashboard stats for a zero-permission user', function (): void {
    $this->seed(DatabaseSeeder::class);

    $draft = Page::query()->create([
        'slug' => 'internal-draft-check',
        'title' => ['ar' => 'مسودة', 'en' => 'Draft'],
        'sections' => ['ar' => [], 'en' => []],
        'is_system' => false,
        'is_published' => false,
        'sort_order' => 99,
    ]);

    $staff = User::factory()->withoutPermissions()->create();
    $this->actingAs($staff);

    expect($staff->canAccessPanel(Filament::getPanel('admin')))->toBeTrue()
        ->and(ManageGeneralSettings::canAccess())->toBeFalse()
        ->and(ManageThemeSettings::canAccess())->toBeFalse()
        ->and(ManageNotificationSettings::canAccess())->toBeFalse()
        ->and(ManageStoreSettings::canAccess())->toBeFalse()
        ->and(ManagePwaSettings::canAccess())->toBeFalse()
        ->and(ManageVideoSettings::canAccess())->toBeFalse()
        ->and(ManageSecurityCenter::canAccess())->toBeFalse()
        ->and(ImportStoreInventory::canAccess())->toBeFalse()
        ->and(ImportYoutubeVideos::canAccess())->toBeFalse()
        ->and(TiqniaOverviewWidget::canView())->toBeFalse()
        ->and(InquiryResource::getNavigationBadge())->toBeNull()
        ->and($staff->can('viewAny', Page::class))->toBeFalse()
        ->and($staff->can('viewAny', ContentBlock::class))->toBeFalse()
        ->and($staff->can('viewAny', NavigationItem::class))->toBeFalse()
        ->and($staff->can('viewAny', Service::class))->toBeFalse()
        ->and($staff->can('viewAny', Project::class))->toBeFalse()
        ->and($staff->can('viewAny', ProjectCategory::class))->toBeFalse()
        ->and($staff->can('viewAny', Product::class))->toBeFalse()
        ->and($staff->can('viewAny', ProductCategory::class))->toBeFalse()
        ->and($staff->can('viewAny', Order::class))->toBeFalse()
        ->and($staff->can('viewAny', ShippingZone::class))->toBeFalse()
        ->and($staff->can('viewAny', Coupon::class))->toBeFalse()
        ->and($staff->can('viewAny', StockAlert::class))->toBeFalse()
        ->and($staff->can('viewAny', Inquiry::class))->toBeFalse()
        ->and($staff->can('viewAny', Testimonial::class))->toBeFalse()
        ->and($staff->can('viewAny', Faq::class))->toBeFalse()
        ->and($staff->can('viewAny', YoutubeChannel::class))->toBeFalse()
        ->and($staff->can('viewAny', YoutubeVideo::class))->toBeFalse()
        ->and($staff->can('viewAny', User::class))->toBeFalse();

    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin/products')->assertForbidden();
    $this->get('/admin/orders')->assertForbidden();
    $this->get('/admin/manage-general-settings')->assertForbidden();
    $this->get('/admin/import-store-inventory')->assertForbidden();
    $this->get('/'.$draft->slug.'?preview=1')->assertNotFound();
});

it('grants exact per-action permissions for products, orders, import/export, settings, and draft preview', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();

    $category = ProductCategory::query()->create([
        'slug' => 'cameras',
        'name' => ['ar' => 'كاميرات', 'en' => 'Cameras'],
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'cam-perm-1',
        'name' => ['ar' => 'كاميرا صلاحيات', 'en' => 'Perm Camera'],
        'sale_price' => 30000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $order = app(OrderPlacementService::class)->place([
        'name' => 'عميل اختبار',
        'phone' => '01012345678',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 1]);

    // 1. Product viewer only: can view list, cannot create/edit/delete/export/import.
    $viewer = User::factory()->withPermissions([AdminPermission::ProductsView])->create();
    $this->actingAs($viewer);

    expect($viewer->can('viewAny', Product::class))->toBeTrue()
        ->and($viewer->can('create', Product::class))->toBeFalse()
        ->and($viewer->can('update', $product))->toBeFalse()
        ->and($viewer->can('delete', $product))->toBeFalse()
        ->and($viewer->can('reorder', Product::class))->toBeFalse()
        ->and(ImportStoreInventory::canAccess())->toBeFalse()
        ->and(TiqniaOverviewWidget::canView())->toBeTrue();

    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertTableActionHidden('exportInventory')
        ->assertTableActionHidden('importInventory');

    // 2. Order confirm staff: can view and confirm, cannot cancel/update/delete.
    $confirmer = User::factory()->withPermissions([
        AdminPermission::OrdersView,
        AdminPermission::OrdersConfirm,
    ])->create();

    expect($confirmer->can('viewAny', Order::class))->toBeTrue()
        ->and($confirmer->can('confirm', $order))->toBeTrue()
        ->and($confirmer->can('cancel', $order))->toBeFalse()
        ->and($confirmer->can('update', $order))->toBeFalse()
        ->and($confirmer->can('delete', $order))->toBeFalse();

    // 3. Export-only staff: can open import/export hub and export products, but blocked from importing or exporting categories.
    $exporter = User::factory()->withPermissions([AdminPermission::ProductsExport])->create();
    $this->actingAs($exporter);

    expect(ImportStoreInventory::canAccess())->toBeTrue();

    Livewire::test(ImportStoreInventory::class)
        ->assertOk()
        ->assertSee(__('ui.admin_import_btn_export_products'))
        ->assertDontSee(__('ui.admin_import_btn_upload_products'))
        ->assertDontSee(__('ui.admin_import_btn_export_categories'))
        ->call('exportCategories')
        ->assertForbidden();

    // 4. Settings isolation: Store settings permission grants ONLY StoreSettings, not General/Theme/Notifications.
    $storeSettingsManager = User::factory()->withPermissions([AdminPermission::SettingsStoreManage])->create();
    $this->actingAs($storeSettingsManager);

    expect(ManageStoreSettings::canAccess())->toBeTrue()
        ->and(ManageGeneralSettings::canAccess())->toBeFalse()
        ->and(ManageThemeSettings::canAccess())->toBeFalse()
        ->and(ManageNotificationSettings::canAccess())->toBeFalse()
        ->and(ManagePwaSettings::canAccess())->toBeFalse()
        ->and(ManageVideoSettings::canAccess())->toBeFalse();
});

it('allows a super admin to create, edit, assign granular permissions, and delete staff users via Filament UserResource', function (): void {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
    $this->actingAs($superAdmin);

    Livewire::test(ListUsers::class)->assertOk();

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'أحمد موظف المتجر',
            'email' => 'store-staff@tiqniacom.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'is_active' => true,
            'is_super_admin' => false,
            'perm_groups' => [
                'products' => [AdminPermission::ProductsView->value, AdminPermission::ProductsUpdate->value],
                'orders' => [AdminPermission::OrdersView->value, AdminPermission::OrdersConfirm->value],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $staff = User::query()->where('email', 'store-staff@tiqniacom.com')->first();
    expect($staff)->not->toBeNull()
        ->and($staff->is_super_admin)->toBeFalse()
        ->and($staff->is_active)->toBeTrue()
        ->and($staff->hasPermission(AdminPermission::ProductsView))->toBeTrue()
        ->and($staff->hasPermission(AdminPermission::ProductsUpdate))->toBeTrue()
        ->and($staff->hasPermission(AdminPermission::ProductsDelete))->toBeFalse()
        ->and($staff->hasPermission(AdminPermission::OrdersConfirm))->toBeTrue()
        ->and($staff->hasPermission(AdminPermission::OrdersCancel))->toBeFalse();

    $originalHash = $staff->password;

    // Editing without a password preserves the existing hash and updates permissions cleanly.
    Livewire::test(EditUser::class, ['record' => $staff->getRouteKey()])
        ->fillForm([
            'name' => 'أحمد مدير المبيعات',
            'password' => '',
            'password_confirmation' => '',
            'perm_groups' => [
                'products' => [AdminPermission::ProductsView->value],
                'orders' => [AdminPermission::OrdersView->value],
                'inquiries' => [AdminPermission::InquiriesView->value, AdminPermission::InquiriesUpdate->value],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $staff->refresh();
    expect($staff->name)->toBe('أحمد مدير المبيعات')
        ->and($staff->password)->toBe($originalHash)
        ->and(Hash::check('StrongPass123!', $staff->password))->toBeTrue()
        ->and($staff->hasPermission(AdminPermission::InquiriesUpdate))->toBeTrue()
        ->and($staff->hasPermission(AdminPermission::ProductsUpdate))->toBeFalse();

    expect($superAdmin->can('delete', $staff))->toBeTrue();
});

it('prevents self-deletion, last super-admin lockout, and privilege escalation by non-super-admins', function (): void {
    $this->seed(DatabaseSeeder::class);

    $onlySuperAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

    // Cannot delete self or demote/deactivate the last active super-admin.
    expect($onlySuperAdmin->isLastActiveSuperAdmin())->toBeTrue()
        ->and($onlySuperAdmin->can('delete', $onlySuperAdmin))->toBeFalse();

    $this->actingAs($onlySuperAdmin);
    $protectedPayload = UserResource::preparePayloadForSave([
        'is_active' => false,
        'is_super_admin' => false,
        'perm_groups' => [],
    ], $onlySuperAdmin);

    expect($protectedPayload['is_active'])->toBeTrue()
        ->and($protectedPayload['is_super_admin'])->toBeTrue();

    // Non-super-admin with user management permissions cannot modify/delete super-admins or escalate permissions.
    $hrManager = User::factory()->withPermissions([
        AdminPermission::UsersView,
        AdminPermission::UsersCreate,
        AdminPermission::UsersUpdate,
        AdminPermission::UsersDelete,
        AdminPermission::ProductsView,
    ])->create();

    $otherStaff = User::factory()->withPermissions([AdminPermission::ProductsView])->create();

    expect($hrManager->can('update', $onlySuperAdmin))->toBeFalse()
        ->and($hrManager->can('delete', $onlySuperAdmin))->toBeFalse()
        ->and($hrManager->can('delete', $hrManager))->toBeFalse()
        ->and($hrManager->can('update', $otherStaff))->toBeTrue()
        ->and($hrManager->can('delete', $otherStaff))->toBeTrue();

    $this->actingAs($hrManager);
    $sanitizedPayload = UserResource::preparePayloadForSave([
        'name' => 'Attempted Escalation',
        'is_active' => true,
        'is_super_admin' => true, // Must be forced to false!
        'perm_groups' => [
            'products' => [AdminPermission::ProductsView->value, AdminPermission::ProductsDelete->value], // ProductsDelete not held by actor!
            'settings' => [AdminPermission::SettingsGeneralManage->value], // Not held by actor!
        ],
    ], $otherStaff);

    expect($sanitizedPayload['is_super_admin'])->toBeFalse()
        ->and($sanitizedPayload['permissions'])->toBe([AdminPermission::ProductsView->value]);
});
