<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_verifications', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->char('tenant_id', 36)->nullable();
            $table->string('target', 255);
            $table->string('channel', 20)->comment('whatsapp/email');
            $table->string('purpose', 30)->comment('register/login/reset');
            $table->string('code_hash', 255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['target', 'purpose'], 'idx_otp_target_purpose');
            $table->index('expires_at', 'idx_otp_expires');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_verifications');
    }
};
