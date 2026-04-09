<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cr_cars', function (Blueprint $table) {
            if (! Schema::hasColumn('cr_cars', 'drive_type')) {
                $table->string('drive_type', 60)->nullable()->after('fuel_type_id');
            }

            if (! Schema::hasColumn('cr_cars', 'cylinders')) {
                $table->unsignedSmallInteger('cylinders')->nullable()->after('drive_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cr_cars', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('cr_cars', 'drive_type')) {
                $columns[] = 'drive_type';
            }

            if (Schema::hasColumn('cr_cars', 'cylinders')) {
                $columns[] = 'cylinders';
            }

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
