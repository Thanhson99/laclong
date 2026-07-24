<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routing_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('strategy');
            $table->json('rules')->nullable();
            $table->string('status')->default('enabled')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routing_policies');
    }
};
