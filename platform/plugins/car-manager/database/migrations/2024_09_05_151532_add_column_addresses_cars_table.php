<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cr_cars', function (Blueprint $table): void {
            if (! Schema::hasColumn('cr_cars', 'pick_address_id')) {
                $table
                    ->unsignedBigInteger('pick_address_id')
                    ->comment('Id table cr_car_addresses')
                    ->nullable()
                    ->after('current_location');
            }

            if (! Schema::hasIndex('cr_cars', 'cr_pick_address_index')) {
                $table->index('pick_address_id', 'cr_pick_address_index');
            }

            if (! Schema::hasColumn('cr_cars', 'return_address_id')) {
                $table
                    ->unsignedBigInteger('return_address_id')
                    ->comment('Id table cr_car_addresses')
                    ->nullable()
                    ->after('pick_address_id');
            }

            if (! Schema::hasIndex('cr_cars', 'cr_return_address_index')) {
                $table->index('return_address_id', 'cr_return_address_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cr_cars', function (Blueprint $table): void {
            $table->dropIndex('cr_pick_address_index');
            $table->dropColumn('pick_address_id');
            $table->dropIndex('cr_return_address_index');
            $table->dropColumn('return_address_id');
        });
    }
};
