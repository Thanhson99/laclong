<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_login_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_account_id')->constrained()->cascadeOnDelete();
            $table->uuid('job_uuid')->unique();
            $table->string('type')->index();
            $table->string('status')->index();
            $table->string('worker_job_id')->nullable();
            $table->boolean('requires_user_action')->default(false)->index();
            $table->string('verification_type')->nullable();
            $table->unsignedInteger('attempt')->default(1);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_login_jobs');
    }
};
