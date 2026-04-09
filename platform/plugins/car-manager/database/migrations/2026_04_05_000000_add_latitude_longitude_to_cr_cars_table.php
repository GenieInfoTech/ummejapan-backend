<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cr_cars', function (Blueprint $table) {
            if (! Schema::hasColumn('cr_cars', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('address');
            }

            if (! Schema::hasColumn('cr_cars', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });

        // Add index for map queries (whereNotNull lat/lng)
        Schema::table('cr_cars', function (Blueprint $table) {
            $indexes = Schema::getIndexes('cr_cars');
            $indexNames = array_column($indexes, 'name');

            if (! in_array('cr_cars_latitude_longitude_index', $indexNames)) {
                $table->index(['latitude', 'longitude']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('cr_cars', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('cr_cars', 'latitude')) {
                $columns[] = 'latitude';
            }

            if (Schema::hasColumn('cr_cars', 'longitude')) {
                $columns[] = 'longitude';
            }

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
