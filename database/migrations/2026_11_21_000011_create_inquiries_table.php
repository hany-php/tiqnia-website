<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('service_slug', 80)->nullable();
            $table->text('message');
            $table->string('locale', 5)->default('ar');
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('consent_accepted_at');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
