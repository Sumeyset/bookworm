<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Imports and "add a book yourself" look books up by ISBN.
        Schema::table('books', fn (Blueprint $table) => $table->index('isbn'));
    }

    public function down(): void
    {
        Schema::table('books', fn (Blueprint $table) => $table->dropIndex(['isbn']));
    }
};
