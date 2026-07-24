<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('account_code')->unique();
            $table->string('email')->index();
            $table->string('display_name')->nullable();
            $table->string('plan')->nullable();
            $table->string('auth_driver')->default('codex');
            $table->string('credential_reference')->nullable();
            $table->string('login_status')->default('PENDING')->index();
            $table->string('verification_status')->default('UNKNOWN')->index();
            $table->string('session_status')->default('UNKNOWN')->index();
            $table->boolean('enabled')->default(true)->index();
            $table->unsignedInteger('priority')->default(100);
            $table->string('browser_profile_path')->nullable();
            $table->string('codex_home_path')->nullable();
            $table->timestamp('cooldown_until')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_error_code')->nullable();
            $table->text('last_error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_accounts');
    }
};
