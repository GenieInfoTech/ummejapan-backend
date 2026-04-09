<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('cr_customers')
            ->where('status', 'published')
            ->update(['status' => 'activated']);
    }

    public function down(): void
    {
        // No rollback — 'published' is an invalid status
    }
};
