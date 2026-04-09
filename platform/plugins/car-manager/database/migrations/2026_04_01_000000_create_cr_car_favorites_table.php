<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('cr_car_favorites')) {
            Schema::create('cr_car_favorites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('cr_customers')->cascadeOnDelete();
                $table->foreignId('car_id')->constrained('cr_cars')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['customer_id', 'car_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cr_car_favorites');
    }
};
