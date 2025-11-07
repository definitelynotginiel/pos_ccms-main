<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('menuses', 'slug')) {
            Schema::table('menuses', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('name');
            });

            DB::table('menuses')->get()->each(function ($menu) {
                DB::table('menuses')
                    ->where('id', $menu->id)
                    ->update(['slug' => 'menu-' . $menu->id]);
            });

            Schema::table('menuses', function (Blueprint $table) {
                $table->string('slug')->unique()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('menuses', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
