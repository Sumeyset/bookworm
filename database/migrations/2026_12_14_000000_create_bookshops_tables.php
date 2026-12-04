<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where readers can borrow or buy a copy. Managed by admins (local partner shops, affiliate codes).
        Schema::create('bookshops', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('emoji', 8)->default('🛍️');
            $table->string('kind', 12)->default('buy'); // buy, borrow, ebook, audio
            // Link with placeholders: {query} {isbn} {title} {author} {code}. If it needs {isbn} and the book has none, search_url is used.
            $table->string('url', 500);
            $table->string('search_url', 500)->nullable();
            $table->string('affiliate_code', 120)->nullable(); // goes into {code}
            $table->json('countries')->nullable(); // ISO codes like ["AZ","TR"]; empty = everywhere
            $table->boolean('is_partner')->default(false); // shown first, with a "Partner" label
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(100);
            $table->timestamps();
        });

        Schema::create('bookshop_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bookshop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->string('country', 2)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        $now = now();
        DB::table('bookshops')->insert(array_map(fn ($row) => $row + ['created_at' => $now, 'updated_at' => $now, 'active' => true], [
            ['name' => 'Borrow free (Open Library)', 'emoji' => '📖', 'kind' => 'borrow', 'url' => 'https://openlibrary.org/search?q={query}', 'search_url' => null, 'affiliate_code' => null, 'countries' => null, 'is_partner' => false, 'sort' => 10],
            ['name' => 'A library near you', 'emoji' => '🏛️', 'kind' => 'borrow', 'url' => 'https://search.worldcat.org/search?q={query}', 'search_url' => null, 'affiliate_code' => null, 'countries' => null, 'is_partner' => false, 'sort' => 20],
            ['name' => 'Amazon (print & Kindle)', 'emoji' => '📦', 'kind' => 'buy', 'url' => 'https://www.amazon.com/s?k={query}&tag={code}', 'search_url' => null, 'affiliate_code' => null, 'countries' => null, 'is_partner' => false, 'sort' => 40],
            ['name' => 'Audible (audiobook)', 'emoji' => '🎧', 'kind' => 'audio', 'url' => 'https://www.audible.com/search?keywords={query}', 'search_url' => null, 'affiliate_code' => null, 'countries' => null, 'is_partner' => false, 'sort' => 50],
            ['name' => 'Bookshop.org (supports indie shops)', 'emoji' => '🛍️', 'kind' => 'buy', 'url' => 'https://bookshop.org/a/{code}/{isbn}', 'search_url' => 'https://bookshop.org/search?keywords={query}', 'affiliate_code' => null, 'countries' => json_encode(['US', 'GB', 'ES']), 'is_partner' => false, 'sort' => 30],
            ['name' => 'Kitapyurdu', 'emoji' => '📚', 'kind' => 'buy', 'url' => 'https://www.kitapyurdu.com/index.php?route=product/search&filter_name={query}', 'search_url' => null, 'affiliate_code' => null, 'countries' => json_encode(['TR']), 'is_partner' => false, 'sort' => 35],
            ['name' => 'Google Books', 'emoji' => '🔎', 'kind' => 'ebook', 'url' => 'https://www.google.com/search?tbm=bks&q={query}', 'search_url' => null, 'affiliate_code' => null, 'countries' => null, 'is_partner' => false, 'sort' => 60],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('bookshop_clicks');
        Schema::dropIfExists('bookshops');
    }
};
