<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cr_services', function (Blueprint $table): void {
            if (! Schema::hasColumn('cr_services', 'currency_id')) {
                $table->foreignId('currency_id')->nullable()->after('price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cr_services', function (Blueprint $table): void {
            $table->dropColumn('currency_id');
        });
    }
};
