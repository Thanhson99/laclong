<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_usage_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_account_id')->constrained()->cascadeOnDelete();
            $table->string('limit_type');
            $table->decimal('used_value', 16, 4)->nullable();
            $table->decimal('remaining_value', 16, 4)->nullable();
            $table->decimal('used_percent', 5, 2)->nullable();
            $table->timestamp('reset_at')->nullable();
            $table->string('source');
            $table->json('raw_metadata')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_usage_snapshots');
    }
};
