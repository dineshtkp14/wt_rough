<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pricelists', 'category_id')) {
            Schema::table('pricelists', function (Blueprint $table) {
                $table->foreignId('category_id')->nullable()->after('category')->constrained('item_categories')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('pricelists', 'category')) {
            DB::table('pricelists')->whereNotNull('category')->where('category', '<>', '')->select('category')->distinct()->get()->each(function ($row) {
                $name = trim($row->category);
                if ($name === '') return;
                $existing = DB::table('item_categories')->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
                $categoryId = $existing?->id ?? DB::table('item_categories')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('pricelists')->where('category', $row->category)->whereNull('category_id')->update(['category_id' => $categoryId]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('pricelists', function (Blueprint $table) {
            if (Schema::hasColumn('pricelists', 'category_id')) $table->dropForeign(['category_id'])->dropColumn('category_id');
        });
    }
};
