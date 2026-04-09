<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('cr_car_price_ranges')) { Schema::create('cr_car_price_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('cr_cars')->cascadeOnDelete();
            $table->unsignedInteger('min_days');
            $table->unsignedInteger('max_days')->nullable();
            $table->decimal('price_per_day', 15, 2);
            $table->timestamps();
            $table->unique(['car_id', 'min_days']);
        }); }
    }

    public function down(): void
    {
        Schema::dropIfExists('cr_car_price_ranges');
    }
};
