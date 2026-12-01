<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->char('tenant_id', 36);
            $table->string('name', 150);
            $table->string('code', 50);
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('timezone', 50)->default('Asia/Jakarta');
            $table->boolean('tax_inclusive')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code'], 'uk_outlets_tenant_code');
            $table->index('tenant_id', 'idx_outlets_tenant');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlets');
    }
};
