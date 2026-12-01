<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->char('id', 36)->primary();
            $table->string('name', 150);
            $table->string('slug', 100)->unique();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('business_type', 50)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('province', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->json('social_media')->nullable();
            $table->string('status', 20)
                ->default('trial')
                ->comment('trial/pending_payment/active/grace/expired/archived/suspended');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('read_only_at')->nullable();
            $table->timestamp('expired_banner_dismissed_at')->nullable();
            $table->text('suspended_reason')->nullable();
            $table->unsignedTinyInteger('setup_step')->default(0)->comment('Setup Awal Owner 0-10');
            $table->timestamp('setup_completed_at')->nullable();
            $table->timestamp('setup_dismissed_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->index('status', 'idx_tenants_status');
            $table->index('trial_ends_at', 'idx_tenants_trial_ends');
            $table->index(['setup_step', 'setup_completed_at'], 'idx_tenants_setup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
