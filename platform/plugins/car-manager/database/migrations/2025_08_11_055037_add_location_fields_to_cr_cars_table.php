<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cr_cars', function (Blueprint $table): void {
            if (! Schema::hasColumn('cr_cars', 'country_id')) {
                $table->unsignedBigInteger('country_id')->nullable()->after('location');
            }

            if (! Schema::hasColumn('cr_cars', 'state_id')) {
                $table->unsignedBigInteger('state_id')->nullable()->after('country_id');
            }

            if (! Schema::hasColumn('cr_cars', 'city_id')) {
                $table->unsignedBigInteger('city_id')->nullable()->after('state_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cr_cars', function (Blueprint $table): void {
            $table->dropColumn(['country_id', 'state_id', 'city_id']);
        });
    }
};
