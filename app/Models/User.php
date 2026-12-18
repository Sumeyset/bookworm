<?php

namespace App\Models;

use App\Notifications\BookwormNotification;
use App\Support\Pro;
use App\Support\Streak;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'bio',
        'is_public',
        'preferred_genres',
        'yearly_reading_goal',
        'onboarding_completed_at',
        'tree_shelf_names',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'known_devices',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferred_genres' => 'array',
            'tree_shelf_names' => 'array',
            'onboarding_completed_at' => 'datetime',
            'is_public' => 'boolean',
            'streak_reminder' => 'boolean',
            'is_private' => 'boolean',
            'decor_positions' => 'array',
            'pro_until' => 'datetime',
            'pro_gifted_until' => 'datetime',
            'billing_event_at' => 'datetime',
            'pro_cancels_at' => 'datetime',
            'weekly_email' => 'boolean',
            'muted_notifications' => 'array',
            'muted_words' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'known_devices' => 'array',
            'last_digest_at' => 'datetime',
            'hide_activity' => 'boolean',
            'is_admin' => 'boolean',
            'suspended_at' => 'datetime',
            'last_reminded_on' => 'date',
        ];
    }

    /** Find a reader by username or email, ignoring case (for the artisan commands). */
    public static function findByLogin(string $search): ?self
    {
        $search = mb_strtolower(trim($search));

        return static::whereRaw('LOWER(username) = ?', [$search])->orWhereRaw('LOWER(email) = ?', [$search])->first();
    }

    public function getTreeShelfName(int $slot, ?string $default = null): string
    {
        $names = $this->tree_shelf_names ?? [];
        if (! empty($names[$slot])) {
            return $names[$slot];
        }

        $defaultNames = [
            0 => 'Rooted Favorites',
            1 => 'Currently Reading',
            2 => 'Up Next',
            3 => 'Cozy Mysteries',
            4 => 'Big Ideas',
            5 => 'Poetry & Bedside',
            6 => 'Classics Corner',
            7 => 'Sci-Fi & Futures',
            8 => 'Heart & Hearth',
            9 => 'Ancient Wisdom',
            10 => 'Starry Night Tales',
            11 => 'Canopy Crown',
        ];

        return $default ?? __($defaultNames[$slot] ?? 'Shelf :n', ['n' => $slot + 1]);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function bookPdfs(): HasMany
    {
        return $this->hasMany(BookPdf::class);
    }

    public function shelfItems(): HasMany
    {
        return $this->hasMany(UserBookShelf::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function readingSessions(): HasMany
    {
        return $this->hasMany(ReadingSession::class);
    }

    public function buddyReads(): BelongsToMany
    {
        return $this->belongsToMany(BuddyRead::class)->withPivot('joined_at')->withTimestamps();
    }

    /** Days in a row (ending today or yesterday) with reading logged; streak freezes count. */
    public function readingStreak(): int
    {
        return Streak::current($this);
    }

    public function quoteCards(): HasMany
    {
        return $this->hasMany(QuoteCard::class);
    }

    /**
     * Reader search, Instagram style: best matches first.
     * Exact username, then usernames starting with the text, then names starting
     * with it, then a word in the name, then anything containing it. Readers the
     * viewer follows and well-followed readers come first within each group.
     */
    public function scopeSearchReaders(Builder $query, string $term, User $viewer): Builder
    {
        $term = mb_strtolower(ltrim(trim($term), '@'));
        // "!" escapes % and _ so they're searched as plain characters (works in MySQL and SQLite).
        $like = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);

        return $query
            ->whereKeyNot($viewer->id)
            ->whereNotIn('users.id', $viewer->blockedWithIds())
            ->whereNull('suspended_at')
            ->where(fn ($users) => $users
                ->whereRaw("LOWER(username) LIKE ? ESCAPE '!'", ['%' . $like . '%'])
                ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%' . $like . '%']))
            ->withCount('followers')
            ->withExists(['followers as followed_by_viewer' => fn ($followers) => $followers->where('user_follows.follower_id', $viewer->id)])
            ->orderByRaw(
                "CASE WHEN LOWER(username) = ? THEN 0 WHEN LOWER(username) LIKE ? ESCAPE '!' THEN 1 WHEN LOWER(name) LIKE ? ESCAPE '!' THEN 2 WHEN LOWER(name) LIKE ? ESCAPE '!' THEN 3 ELSE 4 END",
                [$term, $like . '%', $like . '%', '% ' . $like . '%'],
            )
            ->orderByDesc('followed_by_viewer')
            ->orderByDesc('followers_count')
            ->orderBy('name');
    }

    public function acornEvents(): HasMany
    {
        return $this->hasMany(AcornEvent::class);
    }

    public function decorations(): HasMany
    {
        return $this->hasMany(UserDecoration::class);
    }

    public function bookClubs(): BelongsToMany
    {
        return $this->belongsToMany(BookClub::class, 'book_club_members')->withPivot(['role', 'joined_at'])->withTimestamps();
    }

    public function badges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class)->withPivot(['last_read_at', 'accepted_at'])->withTimestamps();
    }

    /** How many conversations have messages this reader hasn't seen (accepted chats only). */
    public function unreadConversationCount(): int
    {
        return $this->conversations()
            ->whereNotNull('conversation_user.accepted_at')
            ->whereHas('messages', fn ($messages) => $messages
                ->where('messages.user_id', '!=', $this->id)
                ->where(fn ($unread) => $unread
                    ->whereNull('conversation_user.last_read_at')
                    ->orWhereColumn('messages.created_at', '>', 'conversation_user.last_read_at')))
            ->count();
    }

    public function messageRequestCount(): int
    {
        return $this->conversations()->whereNull('conversation_user.accepted_at')->whereHas('messages')->count();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'user_follows',
            'followed_id',
            'follower_id',
        )->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'user_follows',
            'follower_id',
            'followed_id',
        )->withTimestamps();
    }

    public function isPro(): bool
    {
        return Pro::active($this);
    }

    /* ---------------- privacy and safety ---------------- */

    /** Readers this reader blocked. */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    /** Follow requests waiting for this (private) reader to approve. */
    public function followRequests(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follow_requests', 'target_id', 'requester_id')->withTimestamps();
    }

    public function sentFollowRequests(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follow_requests', 'requester_id', 'target_id')->withTimestamps();
    }

    private ?Collection $blockedWithCache = null;

    /** Everyone this reader blocked or was blocked by: they don't see each other. */
    public function blockedWithIds(): Collection
    {
        return $this->blockedWithCache ??= DB::table('user_blocks')
            ->where('blocker_id', $this->id)->pluck('blocked_id')
            ->merge(DB::table('user_blocks')->where('blocked_id', $this->id)->pluck('blocker_id'))
            ->unique()->values();
    }

    public function isBlockedWith(?User $other): bool
    {
        return $other !== null && $other->id !== $this->id && $this->blockedWithIds()->contains($other->id);
    }

    public function forgetBlockCache(): void
    {
        $this->blockedWithCache = null;
    }

    public function isFollowing(User $other): bool
    {
        return $this->following()->where('users.id', $other->id)->exists();
    }

    /** Can $viewer see this reader's posts, shelf and activity? */
    /** "Now" on the reader's own clock (their saved time zone), so reading days follow their midnight. */
    public function localNow(): Carbon
    {
        return now($this->timezone ?: config('app.timezone'));
    }

    /** The reader's own date today, as Y-m-d. */
    public function localToday(): Carbon
    {
        return $this->localNow()->startOfDay();
    }

    /** The UTC start and end of the reader's own "today", for created_at comparisons. */
    public function localDayBounds(): array
    {
        $start = $this->localToday();

        return [$start->copy()->utc(), $start->copy()->endOfDay()->utc()];
    }

    /** Has the reader switched this kind of notification off in Settings? */
    public function wantsNotification(string $kind): bool
    {
        $group = BookwormNotification::groupOf($kind);

        return ! $group || ! in_array($group, $this->muted_notifications ?? [], true);
    }

    /** Only send the confirmation email when confirming is switched on (REQUIRE_EMAIL_VERIFICATION). */
    public function sendEmailVerificationNotification(): void
    {
        if (config('auth.require_email_verification')) {
            parent::sendEmailVerificationNotification();
        }
    }

    public function visibleTo(?User $viewer): bool
    {
        if ($viewer && $viewer->id === $this->id) {
            return true;
        }
        if ($viewer && $this->isBlockedWith($viewer)) {
            return false;
        }

        return ! $this->is_private || ($viewer && $viewer->isFollowing($this));
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->profile_photo_path
            ? asset('storage/' . $this->profile_photo_path)
            : null;
    }
}
