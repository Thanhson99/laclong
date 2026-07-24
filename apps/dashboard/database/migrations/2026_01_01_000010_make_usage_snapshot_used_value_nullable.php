<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_usage_snapshots', function (Blueprint $table): void {
            $table->decimal('used_value', 16, 4)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('account_usage_snapshots', function (Blueprint $table): void {
            $table->decimal('used_value', 16, 4)->default(0)->change();
        });
    }
};
