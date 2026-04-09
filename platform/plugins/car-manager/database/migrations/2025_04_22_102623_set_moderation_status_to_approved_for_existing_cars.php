<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    public function up(): void
    {
        // Only update cars without a moderation status (first-time migration)
        DB::table('cr_cars')
            ->whereNull('moderation_status')
            ->update(['moderation_status' => 'approved']);
    }
};
