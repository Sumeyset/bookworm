<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The "Everyone" feed reads the newest posts across all readers: index that order. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->index(['created_at', 'id']));
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropIndex(['created_at', 'id']));
    }
};
