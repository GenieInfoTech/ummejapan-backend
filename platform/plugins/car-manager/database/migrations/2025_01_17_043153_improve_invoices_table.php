<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Only modify column nullability if the columns already exist (they were added in a prior migration).
        // The ->change() calls are safe to re-run because changing nullable on an already-nullable column is a no-op in practice,
        // but we guard with hasColumn to avoid errors if the column is somehow absent.
        if (Schema::hasColumn('cr_invoices', 'customer_email') && Schema::hasColumn('cr_invoices', 'customer_phone')) {
            Schema::table('cr_invoices', function (Blueprint $table): void {
                $table->string('customer_email')->nullable()->change();
                $table->string('customer_phone')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('cr_invoices', function (Blueprint $table): void {
            $table->string('customer_email')->change();
            $table->string('customer_phone')->change();
        });
    }
};
