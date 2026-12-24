<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_bill_items', function (Blueprint $table) {
            if (!Schema::hasColumn('company_bill_items', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('item_name')->constrained('item_categories')->nullOnDelete();
            }
        });

        Schema::table('vat_stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('vat_stocks', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('item_name')->constrained('item_categories')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('vat_stocks', function (Blueprint $table) {
            if (Schema::hasColumn('vat_stocks', 'category_id')) $table->dropForeign(['category_id'])->dropColumn('category_id');
        });

        Schema::table('company_bill_items', function (Blueprint $table) {
            if (Schema::hasColumn('company_bill_items', 'category_id')) $table->dropForeign(['category_id'])->dropColumn('category_id');
        });
    }
};
