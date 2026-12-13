<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Normalize blank/whitespace-only barcodes to NULL so multiple
        // barcode-less products never collide under the UNIQUE constraint.
        DB::statement("UPDATE products SET barcode = NULL WHERE barcode IS NOT NULL AND trim(barcode) = ''");

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['barcode']);
            $table->unique('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['barcode']);
            $table->index('barcode');
        });
    }
};
