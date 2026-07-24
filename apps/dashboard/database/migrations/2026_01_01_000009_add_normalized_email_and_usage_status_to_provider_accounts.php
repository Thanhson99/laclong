<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_accounts', function (Blueprint $table): void {
            $table->string('normalized_email')->nullable()->after('email');
            $table->string('usage_status')->nullable()->index()->after('session_status');
            $table->timestamp('usage_checked_at')->nullable()->after('usage_status');
            $table->timestamp('usage_reset_at')->nullable()->after('usage_checked_at');
            $table->timestamp('usage_retry_at')->nullable()->after('usage_reset_at');
            $table->string('usage_error_code')->nullable()->after('usage_retry_at');
            $table->text('usage_message')->nullable()->after('usage_error_code');
        });

        DB::table('provider_accounts')->orderBy('id')->each(function (object $account): void {
            DB::table('provider_accounts')
                ->where('id', $account->id)
                ->update(['normalized_email' => mb_strtolower(trim((string) $account->email))]);
        });

        Schema::table('provider_accounts', function (Blueprint $table): void {
            if ($this->hasDuplicateProviderEmails()) {
                $table->index(['provider_id', 'normalized_email'], 'provider_accounts_provider_email_index');

                return;
            }

            $table->unique(['provider_id', 'normalized_email'], 'provider_accounts_provider_email_unique');
        });
    }

    public function down(): void
    {
        $this->dropProviderEmailIndex();

        Schema::table('provider_accounts', function (Blueprint $table): void {
            $table->dropIndex(['usage_status']);
            $table->dropColumn([
                'normalized_email',
                'usage_status',
                'usage_checked_at',
                'usage_reset_at',
                'usage_retry_at',
                'usage_error_code',
                'usage_message',
            ]);
        });
    }

    private function hasDuplicateProviderEmails(): bool
    {
        return DB::table('provider_accounts')
            ->select('provider_id', 'normalized_email')
            ->whereNull('deleted_at')
            ->whereNotNull('normalized_email')
            ->groupBy('provider_id', 'normalized_email')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
    }

    private function dropProviderEmailIndex(): void
    {
        foreach (['provider_accounts_provider_email_unique', 'provider_accounts_provider_email_index'] as $name) {
            try {
                Schema::table('provider_accounts', fn (Blueprint $table) => $table->dropIndex($name));
            } catch (Throwable) {
                //
            }
        }
    }
};
