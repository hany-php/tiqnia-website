<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminPermission: string
{
    // Content — Pages
    case PagesView = 'pages.view';
    case PagesCreate = 'pages.create';
    case PagesUpdate = 'pages.update';
    case PagesDelete = 'pages.delete';
    case PagesReorder = 'pages.reorder';

    // Content — Custom Blocks
    case ContentBlocksView = 'content_blocks.view';
    case ContentBlocksCreate = 'content_blocks.create';
    case ContentBlocksUpdate = 'content_blocks.update';
    case ContentBlocksDelete = 'content_blocks.delete';
    case ContentBlocksReorder = 'content_blocks.reorder';

    // Content — Navigation
    case NavigationView = 'navigation.view';
    case NavigationCreate = 'navigation.create';
    case NavigationUpdate = 'navigation.update';
    case NavigationDelete = 'navigation.delete';
    case NavigationReorder = 'navigation.reorder';

    // Catalog — Services
    case ServicesView = 'services.view';
    case ServicesCreate = 'services.create';
    case ServicesUpdate = 'services.update';
    case ServicesDelete = 'services.delete';
    case ServicesReorder = 'services.reorder';

    // Catalog — Projects
    case ProjectsView = 'projects.view';
    case ProjectsCreate = 'projects.create';
    case ProjectsUpdate = 'projects.update';
    case ProjectsDelete = 'projects.delete';
    case ProjectsReorder = 'projects.reorder';

    // Catalog — Project Categories
    case ProjectCategoriesView = 'project_categories.view';
    case ProjectCategoriesCreate = 'project_categories.create';
    case ProjectCategoriesUpdate = 'project_categories.update';
    case ProjectCategoriesDelete = 'project_categories.delete';
    case ProjectCategoriesReorder = 'project_categories.reorder';

    // Videos — YouTube Channels & Videos
    case VideosView = 'videos.view';
    case VideosCreate = 'videos.create';
    case VideosUpdate = 'videos.update';
    case VideosDelete = 'videos.delete';
    case VideosReorder = 'videos.reorder';
    case VideosImport = 'videos.import';

    // Videos — Saved Playlists
    case VideoPlaylistsView = 'video_playlists.view';
    case VideoPlaylistsCreate = 'video_playlists.create';
    case VideoPlaylistsUpdate = 'video_playlists.update';
    case VideoPlaylistsDelete = 'video_playlists.delete';
    case VideoPlaylistsReorder = 'video_playlists.reorder';

    // Blog — Categories
    case BlogCategoriesView = 'blog_categories.view';
    case BlogCategoriesCreate = 'blog_categories.create';
    case BlogCategoriesUpdate = 'blog_categories.update';
    case BlogCategoriesDelete = 'blog_categories.delete';
    case BlogCategoriesReorder = 'blog_categories.reorder';

    // Blog — Posts
    case BlogPostsView = 'blog_posts.view';
    case BlogPostsCreate = 'blog_posts.create';
    case BlogPostsUpdate = 'blog_posts.update';
    case BlogPostsDelete = 'blog_posts.delete';
    case BlogPostsReorder = 'blog_posts.reorder';

    // Store — Products
    case ProductsView = 'products.view';
    case ProductsCreate = 'products.create';
    case ProductsUpdate = 'products.update';
    case ProductsDelete = 'products.delete';
    case ProductsReorder = 'products.reorder';
    case ProductsExport = 'products.export';
    case ProductsImport = 'products.import';

    // Store — Product Categories
    case ProductCategoriesView = 'product_categories.view';
    case ProductCategoriesCreate = 'product_categories.create';
    case ProductCategoriesUpdate = 'product_categories.update';
    case ProductCategoriesDelete = 'product_categories.delete';
    case ProductCategoriesReorder = 'product_categories.reorder';
    case ProductCategoriesExport = 'product_categories.export';
    case ProductCategoriesImport = 'product_categories.import';

    // Store — Orders
    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersUpdate = 'orders.update';
    case OrdersConfirm = 'orders.confirm';
    case OrdersCancel = 'orders.cancel';
    case OrdersDelete = 'orders.delete';

    // Store — Shipping Zones
    case ShippingZonesView = 'shipping_zones.view';
    case ShippingZonesCreate = 'shipping_zones.create';
    case ShippingZonesUpdate = 'shipping_zones.update';
    case ShippingZonesDelete = 'shipping_zones.delete';
    case ShippingZonesReorder = 'shipping_zones.reorder';

    // Store — Promo Coupons
    case CouponsView = 'coupons.view';
    case CouponsCreate = 'coupons.create';
    case CouponsUpdate = 'coupons.update';
    case CouponsDelete = 'coupons.delete';

    // Store — Stock Alerts
    case StockAlertsView = 'stock_alerts.view';
    case StockAlertsDelete = 'stock_alerts.delete';

    // Store — Product Reviews
    case ProductReviewsView = 'product_reviews.view';
    case ProductReviewsUpdate = 'product_reviews.update';
    case ProductReviewsDelete = 'product_reviews.delete';

    // Store — Product Bundles
    case ProductBundlesView = 'product_bundles.view';
    case ProductBundlesCreate = 'product_bundles.create';
    case ProductBundlesUpdate = 'product_bundles.update';
    case ProductBundlesDelete = 'product_bundles.delete';
    case ProductBundlesReorder = 'product_bundles.reorder';

    // Store — Order Returns
    case OrderReturnsView = 'order_returns.view';
    case OrderReturnsCreate = 'order_returns.create';
    case OrderReturnsUpdate = 'order_returns.update';
    case OrderReturnsDelete = 'order_returns.delete';

    // Store — Abandoned Carts
    case AbandonedCartsView = 'abandoned_carts.view';
    case AbandonedCartsUpdate = 'abandoned_carts.update';
    case AbandonedCartsDelete = 'abandoned_carts.delete';

    // Store — Customers
    case CustomersView = 'customers.view';
    case CustomersUpdate = 'customers.update';
    case CustomersDelete = 'customers.delete';

    // Store — TechZone-POS Stock Sync
    case PosSyncView = 'pos_sync.view';
    case PosSyncManage = 'pos_sync.manage';

    // Analytics & Business Reports
    case ReportsView = 'reports.view';
    case ReportsFinancialView = 'reports.financial.view';
    case ReportsExport = 'reports.export';

    // Engagement — Inquiries
    case InquiriesView = 'inquiries.view';
    case InquiriesUpdate = 'inquiries.update';
    case InquiriesDelete = 'inquiries.delete';

    // Engagement — Testimonials
    case TestimonialsView = 'testimonials.view';
    case TestimonialsCreate = 'testimonials.create';
    case TestimonialsUpdate = 'testimonials.update';
    case TestimonialsDelete = 'testimonials.delete';
    case TestimonialsReorder = 'testimonials.reorder';

    // Engagement — FAQs
    case FaqsView = 'faqs.view';
    case FaqsCreate = 'faqs.create';
    case FaqsUpdate = 'faqs.update';
    case FaqsDelete = 'faqs.delete';
    case FaqsReorder = 'faqs.reorder';

    // Settings
    case SettingsGeneralManage = 'settings.general.manage';
    case SettingsThemeManage = 'settings.theme.manage';
    case SettingsNotificationsManage = 'settings.notifications.manage';
    case SettingsStoreManage = 'settings.store.manage';
    case SettingsPwaManage = 'settings.pwa.manage';
    case SettingsVideosManage = 'settings.videos.manage';
    case SettingsBlogManage = 'settings.blog.manage';
    case SecurityAuditManage = 'security.audit.manage';

    // Access Control — Users
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }

    /**
     * Filters arbitrary input to a deduplicated list of valid AdminPermission string values.
     *
     * @return list<string>
     */
    public static function sanitize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $allowed = array_fill_keys(self::values(), true);
        $clean = [];

        foreach ($raw as $item) {
            $value = $item instanceof self ? $item->value : (is_string($item) ? trim($item) : '');

            if ($value !== '' && isset($allowed[$value])) {
                $clean[$value] = $value;
            }
        }

        return array_values($clean);
    }

    /**
     * Module definitions used to render grouped permission checklists in Filament.
     *
     * @return array<string, array{labelKey: string, permissions: list<self>}>
     */
    public static function modules(): array
    {
        return [
            'pages' => [
                'labelKey' => 'ui.admin_pages_label',
                'permissions' => [
                    self::PagesView,
                    self::PagesCreate,
                    self::PagesUpdate,
                    self::PagesDelete,
                    self::PagesReorder,
                ],
            ],
            'content_blocks' => [
                'labelKey' => 'ui.admin_content_blocks_label',
                'permissions' => [
                    self::ContentBlocksView,
                    self::ContentBlocksCreate,
                    self::ContentBlocksUpdate,
                    self::ContentBlocksDelete,
                    self::ContentBlocksReorder,
                ],
            ],
            'navigation' => [
                'labelKey' => 'ui.admin_nav_items_label',
                'permissions' => [
                    self::NavigationView,
                    self::NavigationCreate,
                    self::NavigationUpdate,
                    self::NavigationDelete,
                    self::NavigationReorder,
                ],
            ],
            'services' => [
                'labelKey' => 'ui.admin_services_label',
                'permissions' => [
                    self::ServicesView,
                    self::ServicesCreate,
                    self::ServicesUpdate,
                    self::ServicesDelete,
                    self::ServicesReorder,
                ],
            ],
            'projects' => [
                'labelKey' => 'ui.admin_projects_label',
                'permissions' => [
                    self::ProjectsView,
                    self::ProjectsCreate,
                    self::ProjectsUpdate,
                    self::ProjectsDelete,
                    self::ProjectsReorder,
                ],
            ],
            'project_categories' => [
                'labelKey' => 'ui.admin_project_categories_label',
                'permissions' => [
                    self::ProjectCategoriesView,
                    self::ProjectCategoriesCreate,
                    self::ProjectCategoriesUpdate,
                    self::ProjectCategoriesDelete,
                    self::ProjectCategoriesReorder,
                ],
            ],
            'videos' => [
                'labelKey' => 'ui.admin_videos_label',
                'permissions' => [
                    self::VideosView,
                    self::VideosCreate,
                    self::VideosUpdate,
                    self::VideosDelete,
                    self::VideosReorder,
                    self::VideosImport,
                ],
            ],
            'video_playlists' => [
                'labelKey' => 'ui.admin_video_playlists_label',
                'permissions' => [
                    self::VideoPlaylistsView,
                    self::VideoPlaylistsCreate,
                    self::VideoPlaylistsUpdate,
                    self::VideoPlaylistsDelete,
                    self::VideoPlaylistsReorder,
                ],
            ],
            'blog_categories' => [
                'labelKey' => 'ui.admin_blog_categories_label',
                'permissions' => [
                    self::BlogCategoriesView,
                    self::BlogCategoriesCreate,
                    self::BlogCategoriesUpdate,
                    self::BlogCategoriesDelete,
                    self::BlogCategoriesReorder,
                ],
            ],
            'blog_posts' => [
                'labelKey' => 'ui.admin_blog_posts_label',
                'permissions' => [
                    self::BlogPostsView,
                    self::BlogPostsCreate,
                    self::BlogPostsUpdate,
                    self::BlogPostsDelete,
                    self::BlogPostsReorder,
                ],
            ],
            'products' => [
                'labelKey' => 'ui.admin_products_label',
                'permissions' => [
                    self::ProductsView,
                    self::ProductsCreate,
                    self::ProductsUpdate,
                    self::ProductsDelete,
                    self::ProductsReorder,
                    self::ProductsExport,
                    self::ProductsImport,
                ],
            ],
            'product_categories' => [
                'labelKey' => 'ui.admin_product_categories_label',
                'permissions' => [
                    self::ProductCategoriesView,
                    self::ProductCategoriesCreate,
                    self::ProductCategoriesUpdate,
                    self::ProductCategoriesDelete,
                    self::ProductCategoriesReorder,
                    self::ProductCategoriesExport,
                    self::ProductCategoriesImport,
                ],
            ],
            'orders' => [
                'labelKey' => 'ui.admin_orders_label',
                'permissions' => [
                    self::OrdersView,
                    self::OrdersCreate,
                    self::OrdersUpdate,
                    self::OrdersConfirm,
                    self::OrdersCancel,
                    self::OrdersDelete,
                ],
            ],
            'shipping_zones' => [
                'labelKey' => 'ui.admin_shipping_zones_label',
                'permissions' => [
                    self::ShippingZonesView,
                    self::ShippingZonesCreate,
                    self::ShippingZonesUpdate,
                    self::ShippingZonesDelete,
                    self::ShippingZonesReorder,
                ],
            ],
            'coupons' => [
                'labelKey' => 'ui.admin_coupons_label',
                'permissions' => [
                    self::CouponsView,
                    self::CouponsCreate,
                    self::CouponsUpdate,
                    self::CouponsDelete,
                ],
            ],
            'stock_alerts' => [
                'labelKey' => 'ui.admin_stock_alerts_label',
                'permissions' => [
                    self::StockAlertsView,
                    self::StockAlertsDelete,
                ],
            ],
            'product_reviews' => [
                'labelKey' => 'ui.admin_reviews_label',
                'permissions' => [
                    self::ProductReviewsView,
                    self::ProductReviewsUpdate,
                    self::ProductReviewsDelete,
                ],
            ],
            'product_bundles' => [
                'labelKey' => 'ui.admin_bundles_label',
                'permissions' => [
                    self::ProductBundlesView,
                    self::ProductBundlesCreate,
                    self::ProductBundlesUpdate,
                    self::ProductBundlesDelete,
                    self::ProductBundlesReorder,
                ],
            ],
            'order_returns' => [
                'labelKey' => 'ui.admin_returns_label',
                'permissions' => [
                    self::OrderReturnsView,
                    self::OrderReturnsCreate,
                    self::OrderReturnsUpdate,
                    self::OrderReturnsDelete,
                ],
            ],
            'abandoned_carts' => [
                'labelKey' => 'ui.admin_abandoned_carts_label',
                'permissions' => [
                    self::AbandonedCartsView,
                    self::AbandonedCartsUpdate,
                    self::AbandonedCartsDelete,
                ],
            ],
            'customers' => [
                'labelKey' => 'ui.admin_customers_label',
                'permissions' => [
                    self::CustomersView,
                    self::CustomersUpdate,
                    self::CustomersDelete,
                ],
            ],
            'pos_sync' => [
                'labelKey' => 'ui.admin_pos_sync_label',
                'permissions' => [
                    self::PosSyncView,
                    self::PosSyncManage,
                ],
            ],
            'reports' => [
                'labelKey' => 'ui.admin_reports_label',
                'permissions' => [
                    self::ReportsView,
                    self::ReportsFinancialView,
                    self::ReportsExport,
                ],
            ],
            'inquiries' => [
                'labelKey' => 'ui.admin_inquiries_label',
                'permissions' => [
                    self::InquiriesView,
                    self::InquiriesUpdate,
                    self::InquiriesDelete,
                ],
            ],
            'testimonials' => [
                'labelKey' => 'ui.admin_testimonials_label',
                'permissions' => [
                    self::TestimonialsView,
                    self::TestimonialsCreate,
                    self::TestimonialsUpdate,
                    self::TestimonialsDelete,
                    self::TestimonialsReorder,
                ],
            ],
            'faqs' => [
                'labelKey' => 'ui.admin_faqs_label',
                'permissions' => [
                    self::FaqsView,
                    self::FaqsCreate,
                    self::FaqsUpdate,
                    self::FaqsDelete,
                    self::FaqsReorder,
                ],
            ],
            'settings' => [
                'labelKey' => 'ui.admin_nav_group_settings',
                'permissions' => [
                    self::SettingsGeneralManage,
                    self::SettingsThemeManage,
                    self::SettingsNotificationsManage,
                    self::SettingsStoreManage,
                    self::SettingsPwaManage,
                    self::SettingsVideosManage,
                    self::SettingsBlogManage,
                    self::SecurityAuditManage,
                ],
            ],
            'users' => [
                'labelKey' => 'ui.admin_users_label',
                'permissions' => [
                    self::UsersView,
                    self::UsersCreate,
                    self::UsersUpdate,
                    self::UsersDelete,
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function optionsForModule(string $moduleKey): array
    {
        $modules = self::modules();

        if (! isset($modules[$moduleKey])) {
            return [];
        }

        $options = [];

        foreach ($modules[$moduleKey]['permissions'] as $permission) {
            $options[$permission->value] = $permission->label();
        }

        return $options;
    }

    /**
     * Quick permission presets that pre-fill checkboxes in UserResource.
     *
     * @return array<string, list<string>>
     */
    public static function presets(): array
    {
        return [
            'content_editor' => [
                self::PagesView->value,
                self::PagesCreate->value,
                self::PagesUpdate->value,
                self::PagesReorder->value,
                self::ContentBlocksView->value,
                self::ContentBlocksCreate->value,
                self::ContentBlocksUpdate->value,
                self::ContentBlocksReorder->value,
                self::NavigationView->value,
                self::NavigationUpdate->value,
                self::NavigationReorder->value,
                self::ServicesView->value,
                self::ServicesCreate->value,
                self::ServicesUpdate->value,
                self::ServicesReorder->value,
                self::ProjectsView->value,
                self::ProjectsCreate->value,
                self::ProjectsUpdate->value,
                self::ProjectsReorder->value,
                self::ProjectCategoriesView->value,
                self::ProjectCategoriesCreate->value,
                self::ProjectCategoriesUpdate->value,
                self::TestimonialsView->value,
                self::TestimonialsCreate->value,
                self::TestimonialsUpdate->value,
                self::FaqsView->value,
                self::FaqsCreate->value,
                self::FaqsUpdate->value,
                self::VideosView->value,
                self::VideosCreate->value,
                self::VideosUpdate->value,
                self::VideosReorder->value,
                self::VideosImport->value,
                self::VideoPlaylistsView->value,
                self::VideoPlaylistsCreate->value,
                self::VideoPlaylistsUpdate->value,
                self::VideoPlaylistsReorder->value,
                self::BlogCategoriesView->value,
                self::BlogCategoriesCreate->value,
                self::BlogCategoriesUpdate->value,
                self::BlogCategoriesReorder->value,
                self::BlogPostsView->value,
                self::BlogPostsCreate->value,
                self::BlogPostsUpdate->value,
                self::BlogPostsReorder->value,
            ],
            'store_manager' => [
                self::ProductsView->value,
                self::ProductsCreate->value,
                self::ProductsUpdate->value,
                self::ProductsDelete->value,
                self::ProductsReorder->value,
                self::ProductsExport->value,
                self::ProductsImport->value,
                self::ProductCategoriesView->value,
                self::ProductCategoriesCreate->value,
                self::ProductCategoriesUpdate->value,
                self::ProductCategoriesDelete->value,
                self::ProductCategoriesReorder->value,
                self::ProductCategoriesExport->value,
                self::ProductCategoriesImport->value,
                self::OrdersView->value,
                self::OrdersCreate->value,
                self::OrdersUpdate->value,
                self::OrdersConfirm->value,
                self::OrdersCancel->value,
                self::ShippingZonesView->value,
                self::ShippingZonesCreate->value,
                self::ShippingZonesUpdate->value,
                self::ShippingZonesDelete->value,
                self::ShippingZonesReorder->value,
                self::CouponsView->value,
                self::CouponsCreate->value,
                self::CouponsUpdate->value,
                self::CouponsDelete->value,
                self::StockAlertsView->value,
                self::StockAlertsDelete->value,
                self::ProductReviewsView->value,
                self::ProductReviewsUpdate->value,
                self::ProductReviewsDelete->value,
                self::ProductBundlesView->value,
                self::ProductBundlesCreate->value,
                self::ProductBundlesUpdate->value,
                self::ProductBundlesDelete->value,
                self::ProductBundlesReorder->value,
                self::OrderReturnsView->value,
                self::OrderReturnsCreate->value,
                self::OrderReturnsUpdate->value,
                self::OrderReturnsDelete->value,
                self::AbandonedCartsView->value,
                self::AbandonedCartsUpdate->value,
                self::AbandonedCartsDelete->value,
                self::CustomersView->value,
                self::CustomersUpdate->value,
                self::PosSyncView->value,
                self::ReportsView->value,
                self::ReportsExport->value,
                self::SettingsStoreManage->value,
            ],
            'sales_staff' => [
                self::ProductsView->value,
                self::ProductCategoriesView->value,
                self::OrdersView->value,
                self::OrdersCreate->value,
                self::OrdersUpdate->value,
                self::OrdersConfirm->value,
                self::ShippingZonesView->value,
                self::CouponsView->value,
                self::StockAlertsView->value,
                self::CustomersView->value,
                self::ProductReviewsView->value,
                self::ProductBundlesView->value,
                self::OrderReturnsView->value,
                self::AbandonedCartsView->value,
                self::AbandonedCartsUpdate->value,
                self::InquiriesView->value,
                self::InquiriesUpdate->value,
            ],
            'viewer_only' => [
                self::PagesView->value,
                self::ContentBlocksView->value,
                self::NavigationView->value,
                self::ServicesView->value,
                self::ProjectsView->value,
                self::ProjectCategoriesView->value,
                self::ProductsView->value,
                self::ProductCategoriesView->value,
                self::OrdersView->value,
                self::ShippingZonesView->value,
                self::CouponsView->value,
                self::StockAlertsView->value,
                self::InquiriesView->value,
                self::ProductReviewsView->value,
                self::ProductBundlesView->value,
                self::OrderReturnsView->value,
                self::AbandonedCartsView->value,
                self::TestimonialsView->value,
                self::FaqsView->value,
                self::VideosView->value,
                self::VideoPlaylistsView->value,
                self::BlogCategoriesView->value,
                self::BlogPostsView->value,
                self::CustomersView->value,
                self::PosSyncView->value,
                self::ReportsView->value,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function presetOptions(): array
    {
        return [
            'content_editor' => __('ui.admin_user_preset_content_editor'),
            'store_manager' => __('ui.admin_user_preset_store_manager'),
            'sales_staff' => __('ui.admin_user_preset_sales_staff'),
            'viewer_only' => __('ui.admin_user_preset_viewer_only'),
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::SettingsGeneralManage => __('ui.admin_general_settings_nav'),
            self::SettingsThemeManage => __('ui.admin_theme_settings_nav'),
            self::SettingsNotificationsManage => __('ui.admin_notification_settings_nav'),
            self::SettingsStoreManage => __('ui.admin_store_settings_nav'),
            self::SettingsPwaManage => __('ui.admin_pwa_settings_nav'),
            self::SettingsVideosManage => __('ui.admin_video_settings_nav'),
            self::SettingsBlogManage => __('ui.admin_blog_settings_nav'),
            self::ReportsFinancialView => __('ui.admin_perm_reports_financial_view'),
            self::SecurityAuditManage => __('ui.admin_security_center_nav'),
            default => $this->actionLabel(),
        };
    }

    private function actionLabel(): string
    {
        $parts = explode('.', $this->value);
        $action = end($parts);

        return match ($action) {
            'view' => __('ui.admin_perm_action_view'),
            'create' => __('ui.admin_perm_action_create'),
            'update' => __('ui.admin_perm_action_update'),
            'delete' => __('ui.admin_perm_action_delete'),
            'reorder' => __('ui.admin_perm_action_reorder'),
            'export' => __('ui.admin_perm_action_export'),
            'import' => __('ui.admin_perm_action_import'),
            'confirm' => __('ui.admin_perm_action_confirm'),
            'cancel' => __('ui.admin_perm_action_cancel'),
            default => $this->value,
        };
    }
}
