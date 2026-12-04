<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_pdfs', fn (Blueprint $table) => $table->unsignedBigInteger('size_bytes')->default(0));
        // Fill in sizes for files already uploaded.
        DB::table('book_pdfs')->orderBy('id')->each(function ($row) {
            $disk = Storage::disk('local');
            DB::table('book_pdfs')->where('id', $row->id)->update(['size_bytes' => $disk->exists($row->path) ? $disk->size($row->path) : 0]);
        });
    }

    public function down(): void
    {
        Schema::table('book_pdfs', fn (Blueprint $table) => $table->dropColumn('size_bytes'));
    }
};
