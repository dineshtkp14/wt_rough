<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pricelists', 'category')) {
            Schema::table('pricelists', function (Blueprint $table) {
                $table->string('category', 100)->nullable()->after('itemname')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pricelists', 'category')) {
            Schema::table('pricelists', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
