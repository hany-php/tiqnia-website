# ADR-0010: Admin User Management & Granular Per-User Permissions (Zero-Dependency Enum RBAC)

- **Status:** Accepted (25 Nov 2026 — owner requested)
- **Deciders:** Hany Hassan (owner)
- **Context:** Until now, any authenticated record in `users` had unrestricted access to every Filament resource, settings page, store action, and dashboard widget (`User::canAccessPanel()` returned `true`, and `AuthorizesAdminCrud` only checked panel access). The owner needs full user management inside `/admin` (create, edit, activate/deactivate, delete users) with granular, per-user permissions covering every module and action in the application (view, create, update, delete, reorder, export, import, order confirm/cancel, settings management, and user management).

## Decision

Implement a strongly-typed, zero-dependency permission system directly on `App\Models\User` backed by a closed PHP enum `App\Enums\AdminPermission`:

1. **Schema additions on `users`** (`2026_11_25_000002_add_access_control_to_users_table.php`):
   - `is_active` (`boolean`, default `true`) — deactivating a user immediately denies `/admin` access (`canAccessPanel()` returns `false`) and every policy check.
   - `is_super_admin` (`boolean`, default `false`) — grants full unrestricted access across all modules; existing users are backfilled to `true` during migration, and `DatabaseSeeder` ensures the bootstrap owner account is an active super-admin.
   - `permissions` (`json`, nullable) — list of allowlisted `AdminPermission` enum values stored per user and sanitized against `AdminPermission::values()` on save.
2. **Closed Permission Catalog (`App\Enums\AdminPermission`)**:
   - 66 explicit permissions organized across 13 module groups (covering all 16 admin resources/pages: Pages, Navigation, Services, Projects, Project Categories, Products, Product Categories, Orders, Inquiries, Testimonials, FAQs, 4 Settings pages, and Users).
   - Every Eloquent Policy (`AuthorizesAdminCrud`, `PagePolicy`, `NavigationItemPolicy`, `InquiryPolicy`, `OrderPolicy`, `OrderItemPolicy`, `UserPolicy`), every Filament Settings/Utility Page (`ManageGeneralSettings`, `ManageThemeSettings`, `ManageNotificationSettings`, `ManageStoreSettings`, `ImportStoreInventory`), special table/header actions (`confirmOrder`, `cancelOrder`, `exportInventory`, `importInventory`, `exportCategories`, `importCategories`, inline toggles), and `TiqniaOverviewWidget` stats check the exact corresponding `AdminPermission`.
3. **Anti-Escalation & Lockout Safety Rules**:
   - Default-deny everywhere: newly created users from `/admin/users/create` start with `is_super_admin = false` and only the explicitly selected permissions.
   - A user can never delete or deactivate themselves.
   - The last active super-admin can never be deleted, deactivated, or stripped of `is_super_admin`.
   - A non-super-admin cannot edit or delete a super-admin, cannot toggle `is_super_admin`, and cannot grant permissions they do not themselves possess.
4. **Filament UI (`App\Filament\Resources\UserResource`)**:
   - Provides full CRUD with optional password rotation, quick permission presets (Content Editor, Store Manager, Sales & Orders Staff, Read-Only Auditor), and per-module `CheckboxList` sections with bulk toggle ("Select all / Deselect all").

## Consequences

- **Positive:** Zero new third-party packages (`composer.json` untouched, zero extra audit surface), 100% static-analysis visibility (Larastan level 6 verifies every permission enum case), instant O(1) in-memory permission checks with zero extra SQL queries per request, and exact per-button/per-widget granularity.
- **Negative:** Adding a brand-new admin module in future phases requires adding its permission cases to `AdminPermission` and referencing them in its Policy/Page (enforced via Pest tests).

## Alternatives Considered

- **`spatie/laravel-permission` + `filament-shield`:** Rejected — adds 2+ third-party packages, 5 extra database tables, pivot joins, and cache-sync complexity for a single-tenant corporate/store CMS with a small admin team where per-user permissions + quick presets are simpler, faster, and safer.
