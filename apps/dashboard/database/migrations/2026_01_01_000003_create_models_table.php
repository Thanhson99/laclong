<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('provider_model_id');
            $table->json('capabilities')->nullable();
            $table->unsignedInteger('context_window')->nullable();
            $table->string('status')->default('enabled')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'provider_model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('models');
    }
};
