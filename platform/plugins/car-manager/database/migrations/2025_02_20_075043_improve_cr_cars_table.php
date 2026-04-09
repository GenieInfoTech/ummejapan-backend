<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // These ->change() calls modify column types for existing columns.
        // Guard with hasColumn to avoid errors if columns are absent.
        if (Schema::hasColumn('cr_cars', 'number_of_seats') && Schema::hasColumn('cr_cars', 'number_of_doors')) {
            Schema::table('cr_cars', function (Blueprint $table): void {
                $table->unsignedInteger('number_of_seats')->nullable()->change();
                $table->unsignedInteger('number_of_doors')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('cr_cars', function (Blueprint $table): void {
            $table->unsignedTinyInteger('number_of_seats')->nullable()->change();
            $table->unsignedTinyInteger('number_of_doors')->nullable()->change();
        });
    }
};
