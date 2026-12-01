<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_devices', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->char('tenant_id', 36);
            $table->unsignedBigInteger('outlet_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('device_name', 100)->nullable();
            $table->string('device_id', 255)->unique('uk_pos_devices_device_id');
            $table->string('platform', 20)->default('web');
            $table->string('activation_code', 20)->nullable();
            $table->timestamp('activation_expires_at')->nullable();
            $table->string('device_session_token', 255)->nullable()->comment('token persistent 30 hari untuk device-based login');
            $table->timestamp('device_session_expires')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('tenant_id', 'idx_pos_devices_tenant');
            $table->index('revoked_at', 'idx_pos_devices_revoked');
            $table->index(['device_session_token', 'device_session_expires'], 'idx_pos_devices_session');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('outlet_id')->references('id')->on('outlets')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_devices');
    }
};
