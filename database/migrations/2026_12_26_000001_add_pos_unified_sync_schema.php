<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite-safe: add sync_uuid nullable first, backfill UUIDs, then add unique index.
        Schema::table('product_categories', static function (Blueprint $table): void {
            $table->string('sync_uuid', 36)->nullable()->after('id');
            $table->unsignedInteger('version')->default(1)->after('is_active');
            $table->string('last_origin', 16)->default('website')->after('version')->index();
            $table->softDeletes()->after('updated_at')->index();

            $table->index(['updated_at', 'id'], 'product_categories_updated_id_index');
            $table->index(['last_origin', 'updated_at', 'id'], 'product_categories_origin_updated_id_index');
        });

        DB::table('product_categories')
            ->whereNull('sync_uuid')
            ->orderBy('id')
            ->chunkById(200, static function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('product_categories')
                        ->where('id', $row->id)
                        ->update(['sync_uuid' => (string) Str::uuid()]);
                }
            });

        Schema::table('product_categories', static function (Blueprint $table): void {
            $table->unique('sync_uuid', 'product_categories_sync_uuid_unique');
        });

        Schema::table('products', static function (Blueprint $table): void {
            $table->string('sync_uuid', 36)->nullable()->after('id');
            $table->string('sku', 100)->nullable()->after('barcode')->index();
            $table->string('brand', 120)->nullable()->after('sku')->index();
            $table->string('model', 160)->nullable()->after('brand');
            $table->json('short_description')->nullable()->after('name');
            $table->unsignedInteger('version')->default(1)->after('sort_order');
            $table->string('last_origin', 16)->default('website')->after('version')->index();
            $table->softDeletes()->after('updated_at')->index();

            $table->index(['updated_at', 'id'], 'products_updated_id_index');
            $table->index(['last_origin', 'updated_at', 'id'], 'products_origin_updated_id_index');
        });

        DB::table('products')
            ->whereNull('sync_uuid')
            ->orderBy('id')
            ->chunkById(200, static function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('products')
                        ->where('id', $row->id)
                        ->update(['sync_uuid' => (string) Str::uuid()]);
                }
            });

        Schema::table('products', static function (Blueprint $table): void {
            $table->unique('sync_uuid', 'products_sync_uuid_unique');
        });

        Schema::create('pos_media_assets', static function (Blueprint $table): void {
            $table->id();
            $table->string('media_id', 64)->unique();
            $table->string('media_uuid', 36)->index();
            $table->string('entity_type', 16); // 'product' | 'category'
            $table->unsignedBigInteger('entity_id');
            $table->string('entity_sync_uuid', 36)->index();
            $table->unsignedBigInteger('spatie_media_id')->nullable()->unique();
            $table->foreign('spatie_media_id')
                ->references('id')
                ->on('media')
                ->nullOnDelete();
            $table->string('role', 24); // 'cover' | 'gallery' | 'category_cover'
            $table->unsignedInteger('sort_order')->default(0);
            $table->char('source_sha256', 64)->index();
            $table->char('stored_sha256', 64)->index();
            $table->string('mime_type', 32)->default('image/webp');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('disk', 32)->default('public');
            $table->string('relative_path', 255)->nullable();
            $table->timestamps();
            $table->softDeletes()->index();

            $table->index(['entity_type', 'entity_id', 'deleted_at'], 'pos_media_assets_entity_deleted_index');
        });

        Schema::create('pos_idempotency_keys', static function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 64)->default('');
            $table->string('endpoint', 100);
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->unsignedSmallInteger('response_status');
            $table->longText('response_body');
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();

            $table->unique(['client_id', 'endpoint', 'idempotency_key'], 'pos_idempotency_unique');
        });

        Schema::create('pos_sync_clients', static function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 64)->unique();
            $table->string('last_categories_cursor', 255)->nullable();
            $table->string('last_products_cursor', 255)->nullable();
            $table->timestamp('last_categories_acked_at')->nullable();
            $table->timestamp('last_products_acked_at')->nullable();
            $table->unsignedInteger('last_acked_category_events_count')->default(0);
            $table->unsignedInteger('last_acked_product_events_count')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sync_clients');
        Schema::dropIfExists('pos_idempotency_keys');
        Schema::dropIfExists('pos_media_assets');

        Schema::table('products', static function (Blueprint $table): void {
            $table->dropUnique('products_sync_uuid_unique');
            $table->dropIndex('products_updated_id_index');
            $table->dropIndex('products_origin_updated_id_index');
            $table->dropIndex(['sku']);
            $table->dropIndex(['brand']);
            $table->dropIndex(['last_origin']);
            $table->dropIndex(['deleted_at']);
            $table->dropColumn([
                'sync_uuid',
                'sku',
                'brand',
                'model',
                'short_description',
                'version',
                'last_origin',
                'deleted_at',
            ]);
        });

        Schema::table('product_categories', static function (Blueprint $table): void {
            $table->dropUnique('product_categories_sync_uuid_unique');
            $table->dropIndex('product_categories_updated_id_index');
            $table->dropIndex('product_categories_origin_updated_id_index');
            $table->dropIndex(['last_origin']);
            $table->dropIndex(['deleted_at']);
            $table->dropColumn([
                'sync_uuid',
                'version',
                'last_origin',
                'deleted_at',
            ]);
        });
    }
};
