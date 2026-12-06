<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pen and highlighter strokes readers draw on their own books' pages.
     * One row per stroke, so undo and the eraser only touch what they need.
     */
    public function up(): void
    {
        Schema::create('reader_drawings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_pdf_id')->constrained()->cascadeOnDelete();
            // Where the stroke lives: "pdf:12" (a page of the original), "book:4821" (next to a word
            // in the book view) or "epub:<cfi>" (a page of an EPUB).
            $table->string('page_key', 191);
            $table->json('stroke');
            $table->timestamps();

            $table->index(['user_id', 'book_pdf_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reader_drawings');
    }
};
