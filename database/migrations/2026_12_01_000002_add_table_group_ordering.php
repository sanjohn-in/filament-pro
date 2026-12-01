<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_groups', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('name_is_auto')->default(false);
        });

        $categoryIds = DB::table('table_groups')->select('main_category_id')->distinct()->get();

        foreach ($categoryIds as $category) {
            $tablesQuery = DB::table('table_groups');
            $category->main_category_id === null
                ? $tablesQuery->whereNull('main_category_id')
                : $tablesQuery->where('main_category_id', $category->main_category_id);

            $tables = $tablesQuery->orderBy('id')->get(['id']);

            foreach ($tables as $table) {
                $update = DB::table('table_groups')->where('id', $table->id);
                $category->main_category_id === null
                    ? $update->whereNull('main_category_id')
                    : $update->where('main_category_id', $category->main_category_id);
                $update->update(['number' => '__reorder__' . $table->id]);
            }

            foreach ($tables as $index => $table) {
                $position = $index + 1;
                $update = DB::table('table_groups')->where('id', $table->id);
                $category->main_category_id === null
                    ? $update->whereNull('main_category_id')
                    : $update->where('main_category_id', $category->main_category_id);
                $update->update([
                    'number' => (string) $position,
                    'sort_order' => $position,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('table_groups', function (Blueprint $table) {
            $table->dropColumn(['sort_order', 'name_is_auto']);
        });
    }
};
