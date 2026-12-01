<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->unsignedInteger('party_size')->default(1);
            $table->string('invitation_token', 64)->nullable()->unique();
            $table->timestamp('rsvp_at')->nullable();
            $table->string('is_attending')->default('pending')->change();
        });

        Schema::table('table_groups', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->default(10);
            $table->string('number')->nullable();
            $table->unique(['main_category_id', 'number']);
        });

        DB::table('guests')->whereNull('invitation_token')->orderBy('id')->chunkById(500, function ($guests) {
            foreach ($guests as $guest) {
                DB::table('guests')->where('id', $guest->id)->update(['invitation_token' => Str::random(64)]);
            }
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->foreign('table_group_id')->references('id')->on('table_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropForeign(['table_group_id']);
            $table->dropUnique(['invitation_token']);
            $table->dropColumn(['party_size', 'invitation_token', 'rsvp_at']);
            $table->string('is_attending')->default('yes')->change();
        });

        Schema::table('table_groups', function (Blueprint $table) {
            $table->dropUnique(['main_category_id', 'number']);
            $table->dropColumn(['capacity', 'number']);
        });
    }
};
