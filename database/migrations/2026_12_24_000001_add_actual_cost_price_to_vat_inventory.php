<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_bill_items', function (Blueprint $table) {
            if (!Schema::hasColumn('company_bill_items', 'actual_cost_price')) {
                $table->decimal('actual_cost_price', 20, 2)->nullable()->after('rate');
            }
        });

        Schema::table('vat_stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('vat_stocks', 'actual_cost_price')) {
                $table->decimal('actual_cost_price', 20, 2)->default(0)->after('purchase_rate');
            }
        });

        DB::table('company_bill_items')->whereNull('actual_cost_price')->update(['actual_cost_price' => DB::raw('rate')]);
        DB::table('vat_stocks')->whereNull('actual_cost_price')->update(['actual_cost_price' => DB::raw('purchase_rate')]);
    }

    public function down(): void
    {
        Schema::table('vat_stocks', function (Blueprint $table) {
            if (Schema::hasColumn('vat_stocks', 'actual_cost_price')) $table->dropColumn('actual_cost_price');
        });

        Schema::table('company_bill_items', function (Blueprint $table) {
            if (Schema::hasColumn('company_bill_items', 'actual_cost_price')) $table->dropColumn('actual_cost_price');
        });
    }
};
