<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Books a publisher or bookshop pays to show in the feed, always labelled "Sponsored". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsored_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('sponsor', 120);
            $table->string('blurb', 240)->nullable();
            $table->string('url', 500)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();
            $table->index(['active', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsored_books');
    }
};
