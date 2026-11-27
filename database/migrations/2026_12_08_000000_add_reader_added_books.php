<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // Books readers add themselves when Open Library doesn't have them.
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('added_by');
            $table->dropColumn('description');
        });
    }
};
