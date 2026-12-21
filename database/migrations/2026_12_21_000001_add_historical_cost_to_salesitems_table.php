<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salesitems', function (Blueprint $table) {
            if (!Schema::hasColumn('salesitems', 'price_list_id')) {
                $table->unsignedBigInteger('price_list_id')->nullable()->after('itemid');
            }

            if (!Schema::hasColumn('salesitems', 'cost_price_snapshot')) {
                $table->decimal('cost_price_snapshot', 20, 2)->nullable()->after('price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salesitems', function (Blueprint $table) {
            if (Schema::hasColumn('salesitems', 'cost_price_snapshot')) {
                $table->dropColumn('cost_price_snapshot');
            }

            if (Schema::hasColumn('salesitems', 'price_list_id')) {
                $table->dropColumn('price_list_id');
            }
        });
    }
};
