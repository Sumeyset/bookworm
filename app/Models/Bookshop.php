<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** A place to borrow or buy a copy (a partner bookshop, a library, or a store with an affiliate code). */
class Bookshop extends Model
{
    public const KINDS = ['buy' => 'Buy', 'borrow' => 'Borrow', 'ebook' => 'E-book', 'audio' => 'Audiobook'];

    protected $fillable = ['name', 'emoji', 'kind', 'url', 'search_url', 'affiliate_code', 'countries', 'is_partner', 'active', 'sort'];

    protected function casts(): array
    {
        return ['countries' => 'array', 'is_partner' => 'boolean', 'active' => 'boolean'];
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(BookshopClick::class);
    }

    /** The reader's country (from their time zone), e.g. "AZ"; null if unknown. */
    public static function countryOf(?User $user): ?string
    {
        try {
            $code = $user?->timezone ? (new \DateTimeZone($user->timezone))->getLocation()['country_code'] ?? null : null;
        } catch (\Throwable) {
            $code = null;
        }

        return $code && $code !== '??' ? $code : null;
    }

    /** Shops for this reader: their country's and the everywhere ones; partners first. */
    public static function forReader(?User $user): Collection
    {
        $country = self::countryOf($user);

        return self::where('active', true)->orderByDesc('is_partner')->orderBy('sort')->orderBy('name')->get()
            ->filter(fn (Bookshop $shop) => empty($shop->countries) || ($country && in_array($country, $shop->countries, true)))
            ->values();
    }

    /** The shop's link for a book. */
    public function linkFor(Book $book): string
    {
        $template = $this->url;
        // No affiliate code yet: use the plain search link, or drop the empty "tag=" part.
        if (str_contains($template, '{code}') && blank($this->affiliate_code)) {
            $template = $this->search_url ?: preg_replace('/[?&][a-z_]+=\{code\}/i', '', $template);
        }
        // Links that need an ISBN fall back to searching when the book has none.
        if (str_contains($template, '{isbn}') && ! $book->isbn) {
            $template = $this->search_url ?: str_replace('{isbn}', '{query}', $template);
        }
        $query = $book->isbn ?: trim($book->title . ' ' . $book->author_name);

        return strtr($template, [
            '{query}' => rawurlencode($query),
            '{isbn}' => rawurlencode((string) $book->isbn),
            '{title}' => rawurlencode($book->title),
            '{author}' => rawurlencode((string) $book->author_name),
            '{code}' => rawurlencode((string) $this->affiliate_code),
        ]);
    }
}
