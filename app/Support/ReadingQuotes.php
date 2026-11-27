<?php

namespace App\Support;

/**
 * A small, built-in shelf of quotes about reading, all from public-domain writers.
 * Used when the daily-quote service can't be reached, so the home page never shows an error.
 */
class ReadingQuotes
{
    public const QUOTES = [
        ['I declare after all there is no enjoyment like reading!', 'Jane Austen'],
        ['There is no Frigate like a Book / To take us Lands away.', 'Emily Dickinson'],
        ['How many a man has dated a new era in his life from the reading of a book.', 'Henry David Thoreau'],
        ['The reading of all good books is like a conversation with the finest minds of past centuries.', 'René Descartes'],
        ['Reading maketh a full man; conference a ready man; and writing an exact man.', 'Francis Bacon'],
        ['What is the use of a book without pictures or conversations?', 'Lewis Carroll'],
        ['Books are the treasured wealth of the world and the fit inheritance of generations and nations.', 'Henry David Thoreau'],
        ['If you have a garden and a library, you have everything you need.', 'Cicero'],
        ['A book is a garden, an orchard, a storehouse, a party, a company by the way.', 'Henry Ward Beecher'],
        ['Some books are to be tasted, others to be swallowed, and some few to be chewed and digested.', 'Francis Bacon'],
        ['Tis the good reader that makes the good book.', 'Ralph Waldo Emerson'],
    ];

    /** The same quote all day, a different one tomorrow. */
    public static function today(): array
    {
        [$text, $author] = self::QUOTES[now()->dayOfYear % count(self::QUOTES)];

        return ['text' => $text, 'author' => $author];
    }
}
