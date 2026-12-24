<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vat_stock_category')) {
            Schema::create('vat_stock_category', function (Blueprint $table) {
                $table->foreignId('vat_stock_id')->constrained('vat_stocks')->cascadeOnDelete();
                $table->foreignId('item_category_id')->constrained('item_categories')->cascadeOnDelete();
                $table->primary(['vat_stock_id', 'item_category_id']);
            });
        }

        DB::table('vat_stocks')->whereNotNull('category_id')->orderBy('id')->eachById(function ($stock) {
            DB::table('vat_stock_category')->updateOrInsert([
                'vat_stock_id' => $stock->id,
                'item_category_id' => $stock->category_id,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vat_stock_category');
    }
};
