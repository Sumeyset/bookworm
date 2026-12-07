<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['comments', 'reviews', 'posts'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->boolean('is_spoiler')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (['comments', 'reviews', 'posts'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('is_spoiler');
            });
        }
    }
};
