<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cr_customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('cr_customers', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('is_vendor');
            }

            if (! Schema::hasColumn('cr_customers', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('is_verified');
            }

            if (! Schema::hasColumn('cr_customers', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('verified_at');
            }

            if (! Schema::hasColumn('cr_customers', 'verification_note')) {
                $table->text('verification_note')->nullable()->after('verified_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cr_customers', function (Blueprint $table): void {
            $table->dropColumn(['is_verified', 'verified_at', 'verified_by', 'verification_note']);
        });
    }
};
