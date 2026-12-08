<?php

namespace App\Support;

/**
 * A small, built-in shelf of quotes about reading, all from public-domain writers, translated
 * into every language Bookworm speaks (lang/*.json). Shown in the footer (a different one each
 * page) and on the home page when the reader's language isn't English or the daily-quote service is down.
 */
class ReadingQuotes
{
    /** [quote, author] in English; both are translation keys. */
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
        ['A room without books is like a body without a soul.', 'Cicero'],
        ['Reading is to the mind what exercise is to the body.', 'Joseph Addison'],
        ['Books are the quietest and most constant of friends.', 'Charles W. Eliot'],
        ['Once you learn to read, you will be forever free.', 'Frederick Douglass'],
        ['The man who does not read good books has no advantage over the man who cannot read them.', 'Mark Twain'],
        ['It is what you read when you don’t have to that determines what you will be when you can’t help it.', 'Oscar Wilde'],
        ['Wear the old coat and buy the new book.', 'Austin Phelps'],
    ];

    /** The same quote all day, a different one tomorrow. */
    public static function today(): array
    {
        return self::pick(now()->dayOfYear % count(self::QUOTES));
    }

    /** Any quote, different from page to page. */
    public static function random(): array
    {
        return self::pick(random_int(0, count(self::QUOTES) - 1));
    }

    /** @return array{text: string, author: string} in the reader's language */
    private static function pick(int $index): array
    {
        [$text, $author] = self::QUOTES[$index];

        return ['text' => __($text), 'author' => __($author)];
    }
}
