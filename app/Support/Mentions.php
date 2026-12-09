<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\BookwormNotification;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * @username tags in posts, captions and replies: turned into profile links when shown,
 * and a notification for each tagged reader when written.
 */
class Mentions
{
    /** Letters, digits, "-" and "_" (the username rules), not inside an email address or a longer word. */
    private const PATTERN = '/(?<![\w@.\/])@([A-Za-z0-9_-]{1,30})(?![\w-])/u';

    /** One post can tag up to ten people, so a tag can't be used to spam a crowd. */
    public const LIMIT = 10;

    /** Usernames seen while handling this request (keyed by app instance), so a feed of 20 posts asks the database once per new name. */
    private static array $known = [];

    private static function &known(): array
    {
        $id = spl_object_id(app());
        if (! isset(self::$known[$id])) {
            self::$known = [$id => []];
        }

        return self::$known[$id];
    }

    /** @return list<string> lower-case usernames, in the order they appear */
    public static function usernames(?string $text): array
    {
        if (! $text || ! str_contains($text, '@')) {
            return [];
        }
        preg_match_all(self::PATTERN, $text, $matches);

        return array_slice(array_values(array_unique(array_map('strtolower', $matches[1]))), 0, self::LIMIT);
    }

    /** The text, escaped, with each @tag of a real reader made into a link to their shelf. */
    public static function render(?string $text): HtmlString
    {
        $names = self::usernames($text);
        if (! $names) {
            return new HtmlString(e((string) $text));
        }

        $known = &self::known();
        $missing = array_diff($names, array_keys($known));
        if ($missing) {
            $found = User::whereIn('username', $missing)->pluck('username')->map(fn ($name) => strtolower($name))->all();
            foreach ($missing as $name) {
                $known[$name] = in_array($name, $found, true);
            }
        }

        $html = preg_replace_callback(self::PATTERN, function (array $match) use ($known) {
            $name = strtolower($match[1]);
            if (! ($known[$name] ?? false)) {
                return e($match[0]);
            }

            return '<a href="' . e(route('users.show', $name)) . '" class="bw-mention">@' . e($match[1]) . '</a>';
        }, e((string) $text));

        return new HtmlString($html);
    }

    /**
     * Tell each tagged reader. Skips the writer, readers already told by $skip (e.g. the post's owner,
     * who gets a reply notice anyway), and readers who can't see $owner's posts (private accounts, blocks).
     *
     * @param  Closure(User $author): string  $message  runs in the recipient's language
     * @return Collection<int, User> the readers who were tagged
     */
    public static function notify(?string $text, User $author, User $owner, Closure $message, string $url, array $skip = []): Collection
    {
        $names = self::usernames($text);
        if (! $names) {
            return collect();
        }

        return User::whereIn('username', $names)->get()
            ->reject(fn (User $user) => $user->is($author) || in_array($user->id, $skip, true) || ! $owner->visibleTo($user))
            ->each(fn (User $user) => BookwormNotification::send($user, 'mention', fn () => $message($author), $url, $author))
            ->values();
    }
}
