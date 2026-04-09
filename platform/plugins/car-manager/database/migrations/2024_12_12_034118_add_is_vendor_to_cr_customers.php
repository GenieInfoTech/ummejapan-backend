<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cr_customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('cr_customers', 'is_vendor')) {
                $table->boolean('is_vendor')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('cr_customers', function (Blueprint $table): void {
            $table->dropColumn('is_vendor');
        });
    }
};
