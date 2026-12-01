<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Replace Laravel starter default users/password_reset_tokens tables cleanly if present
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->char('tenant_id', 36);
            $table->string('name', 150);
            $table->string('email', 255);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password_hash', 255);
            $table->string('phone', 20)->nullable();
            $table->string('role', 30)->default('cashier')->comment('owner/admin/cashier');
            $table->string('pin_hash', 255)->nullable()->comment('PIN 6 digit kasir POS (Argon2id)');
            $table->unsignedTinyInteger('pin_failed_attempts')->default(0)->comment('untuk lockout PIN');
            $table->timestamp('pin_locked_until')->nullable()->comment('lockout 15 menit setelah 5 gagal');
            $table->string('avatar_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('onboarding_step')->default(0);
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->boolean('onboarding_skipped_survey')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->unique(['tenant_id', 'email'], 'uk_tenant_email');
            $table->index(['tenant_id', 'role'], 'idx_tenant_role');
            $table->index(['tenant_id', 'is_active'], 'idx_tenant_active');
            $table->index('onboarding_completed_at', 'idx_onboarding');
            $table->index('pin_locked_until', 'idx_pin_locked');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        // Circular Dependency #1: tenants.owner_user_id -> users.id
        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreign('owner_user_id', 'fk_tenants_owner')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table): void {
                $table->dropForeign('fk_tenants_owner');
            });
        }

        Schema::dropIfExists('users');
    }
};
