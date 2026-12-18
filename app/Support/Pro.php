<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\BookwormNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Bookworm Pro. Paid with Paddle (merchant of record: works from Azerbaijan, handles VAT) or Stripe —
 * whichever has keys in .env, Paddle first. Without keys, Pro can still be granted by hand.
 */
class Pro
{
    public const BARNABY_PER_DAY = 150;

    public const FREEZES = 4;

    public const ACORN_BONUS = 1.25;

    public static function active(?User $user): bool
    {
        return (bool) ($user?->pro_until?->isFuture() || $user?->pro_gifted_until?->isFuture());
    }

    /** When the reader's Pro ends (their subscription or a gift, whichever lasts longer). */
    public static function until(User $user): ?Carbon
    {
        $dates = array_filter([$user->pro_until, $user->pro_gifted_until]);

        return $dates ? max($dates) : null;
    }

    /* ---------------- one-time purchases (Paddle) ---------------- */

    /** @return array<string, array{price: string, acorns: int, label: string}> acorn packs ready to sell */
    public static function acornPacks(): array
    {
        return self::oneTime('acorn_packs', 'acorns');
    }

    /** @return array<string, array{price: string, months: int, label: string}> Pro gifts ready to sell */
    public static function gifts(): array
    {
        return self::oneTime('gifts', 'months');
    }

    private static function oneTime(string $kind, string $amountKey): array
    {
        if (self::provider() !== 'paddle') {
            return [];
        }

        return collect(config('services.paddle.' . $kind, []))
            ->filter(fn ($row) => filled($row[0] ?? null))
            ->map(fn ($row) => ['price' => (string) $row[0], $amountKey => (int) $row[1], 'label' => (string) $row[2]])
            ->all();
    }

    /**
     * A completed Paddle transaction for a one-time purchase. What was bought is read from the
     * price IDs Paddle charged for (never from custom data, which the browser could change);
     * custom data only says who it's for.
     */
    public static function fulfil(array $transaction): void
    {
        $custom = $transaction['custom_data'] ?? [];
        $buyer = User::find((int) ($custom['user_id'] ?? 0));
        if (! $buyer) {
            return;
        }
        $prices = collect($transaction['items'] ?? [])->map(fn ($item) => [(string) ($item['price']['id'] ?? $item['price_id'] ?? ''), max(1, (int) ($item['quantity'] ?? 1))]);
        $packs = collect(self::acornPacks());
        $gifts = collect(self::gifts());
        $id = (string) ($transaction['id'] ?? '');

        foreach ($prices as $index => [$price, $quantity]) {
            if ($pack = $packs->firstWhere('price', $price)) {
                Acorns::purchased($buyer, $pack['acorns'] * $quantity, 'buy:' . $id . ':' . $index);
            } elseif ($gift = $gifts->firstWhere('price', $price)) {
                $friend = User::find((int) ($custom['gift_to'] ?? 0)) ?? $buyer;
                self::giftPro($buyer, $friend, $gift['months'] * $quantity);
            }
        }
    }

    /** Add months of Pro to a reader (on top of any gift they already have). */
    public static function giftPro(User $giver, User $friend, int $months): void
    {
        $from = $friend->pro_gifted_until?->isFuture() ? $friend->pro_gifted_until : now();
        $friend->forceFill(['pro_gifted_until' => $from->copy()->addMonthsNoOverflow($months)])->save();

        $what = $months >= 12 ? trans_choice(':count year|:count years', intdiv($months, 12)) : trans_choice(':count month|:count months', $months);
        if ($giver->is($friend)) {
            BookwormNotification::send($friend, 'badge', fn () => __('✦ :what of Bookworm Pro added. Thank you for supporting Bookworm!', ['what' => $what]), route('pro.show'));

            return;
        }
        BookwormNotification::send($friend, 'gift', fn () => __('🎁 :name gave you :what of Bookworm Pro! ✦', ['name' => $giver->name, 'what' => $what]), route('pro.show'), $giver);
        BookwormNotification::send($giver, 'badge', fn () => __('🎁 Your gift of Bookworm Pro reached :name. Thank you!', ['name' => $friend->name]), route('users.show', $friend->username));
    }

    /**
     * Is a Pro-only extra closed to this reader? Only once Pro can actually be bought:
     * without payment keys nothing is locked, so nobody is shut out of something they can't get.
     */
    public static function locked(?User $user): bool
    {
        return self::configured() && ! self::active($user);
    }

    /** "paddle", "stripe", or null when payments aren't set up. */
    public static function provider(): ?string
    {
        if (filled(config('services.paddle.api_key')) && filled(config('services.paddle.client_token')) && filled(config('services.paddle.price_monthly'))) {
            return 'paddle';
        }

        return filled(config('services.stripe.secret')) && filled(config('services.stripe.price_monthly')) ? 'stripe' : null;
    }

    public static function configured(): bool
    {
        return self::provider() !== null;
    }

    public static function hasYearly(): bool
    {
        return filled(config('services.' . self::provider() . '.price_yearly'));
    }

    /** Does the reader have a subscription we can manage or cancel? */
    public static function subscribed(User $user): bool
    {
        return (bool) ($user->paddle_subscription_id || $user->stripe_subscription_id);
    }

    /* ---------------- Paddle ---------------- */

    public static function paddlePrice(string $plan): ?string
    {
        return config('services.paddle.' . ($plan === 'yearly' ? 'price_yearly' : 'price_monthly'));
    }

    private static function paddle(string $method, string $path, array $body = []): array
    {
        $base = config('services.paddle.environment') === 'production' ? 'https://api.paddle.com/' : 'https://sandbox-api.paddle.com/';
        $response = Http::withToken(config('services.paddle.api_key'))->acceptJson()->timeout(15)->send($method, $base . $path, $body ? ['json' => $body] : []);
        if (! $response->successful()) {
            throw new RuntimeException('Paddle said: ' . ($response->json('error.detail') ?? 'something went wrong.'));
        }

        return $response->json('data') ?? [];
    }

    /** Check a webhook really came from Paddle (Paddle-Signature: ts=…;h1=…, 5-minute window). */
    public static function verifyPaddle(string $payload, ?string $header): bool
    {
        $secret = config('services.paddle.webhook_secret');
        if (! $secret || ! $header) {
            return false;
        }
        $parts = [];
        foreach (explode(';', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$key][] = $value;
        }
        $timestamp = (int) ($parts['ts'][0] ?? 0);
        if (! $timestamp || abs(time() - $timestamp) > 300) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . ':' . $payload, $secret);

        return collect($parts['h1'] ?? [])->contains(fn ($signature) => hash_equals($expected, $signature));
    }

    /* ---------------- both providers ---------------- */

    /** The provider's own page to change card or see invoices. */
    public static function manageUrl(User $user): string
    {
        if ($user->paddle_customer_id) {
            $session = self::paddle('POST', 'customers/' . rawurlencode($user->paddle_customer_id) . '/portal-sessions',
                $user->paddle_subscription_id ? ['subscription_ids' => [$user->paddle_subscription_id]] : []);

            return $session['urls']['general']['overview'] ?? throw new RuntimeException('Paddle didn’t return a page.');
        }

        return self::portalUrl($user);
    }

    /** Cancel at the end of the paid period: Pro stays until then and nothing more is charged. */
    public static function cancelAtPeriodEnd(User $user): void
    {
        if ($user->paddle_subscription_id) {
            $sub = self::paddle('POST', 'subscriptions/' . rawurlencode($user->paddle_subscription_id) . '/cancel', ['effective_from' => 'next_billing_period']);
            $ends = $sub['scheduled_change']['effective_at'] ?? $sub['current_billing_period']['ends_at'] ?? null;
        } elseif ($user->stripe_subscription_id) {
            $sub = self::stripe('subscriptions/' . rawurlencode($user->stripe_subscription_id), ['cancel_at_period_end' => 'true']);
            $ends = isset($sub['cancel_at']) ? '@' . $sub['cancel_at'] : null;
        } else {
            return;
        }
        $user->forceFill(['pro_cancels_at' => $ends ? Carbon::parse($ends) : $user->pro_until])->save();
    }

    /** Undo a cancellation before it happens. */
    public static function resume(User $user): void
    {
        if ($user->paddle_subscription_id) {
            self::paddle('PATCH', 'subscriptions/' . rawurlencode($user->paddle_subscription_id), ['scheduled_change' => null]);
        } elseif ($user->stripe_subscription_id) {
            self::stripe('subscriptions/' . rawurlencode($user->stripe_subscription_id), ['cancel_at_period_end' => 'false']);
        }
        $user->forceFill(['pro_cancels_at' => null])->save();
    }

    /** A Stripe Checkout page for a plan; returns its URL. */
    public static function checkoutUrl(User $user, string $plan): string
    {
        $price = $plan === 'yearly' ? config('services.stripe.price_yearly') : config('services.stripe.price_monthly');
        if (! $price) {
            throw new RuntimeException('That plan isn’t available.');
        }

        $params = [
            'mode' => 'subscription',
            'line_items[0][price]' => $price,
            'line_items[0][quantity]' => 1,
            'client_reference_id' => (string) $user->id,
            'success_url' => route('pro.show') . '?welcome=1',
            'cancel_url' => route('pro.show'),
            'allow_promotion_codes' => 'true',
            'subscription_data[metadata][user_id]' => (string) $user->id,
        ];
        $params += $user->stripe_customer_id ? ['customer' => $user->stripe_customer_id] : ['customer_email' => $user->email];

        return self::stripe('checkout/sessions', $params)['url'];
    }

    /** Stripe's own page to change card, switch plan or cancel. */
    public static function portalUrl(User $user): string
    {
        return self::stripe('billing_portal/sessions', ['customer' => $user->stripe_customer_id, 'return_url' => route('pro.show')])['url'];
    }

    /** Check a webhook really came from Stripe (Stripe-Signature header, 5-minute window). */
    public static function verify(string $payload, ?string $header): bool
    {
        $secret = config('services.stripe.webhook_secret');
        if (! $secret || ! $header) {
            return false;
        }
        $timestamp = 0;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }
        if (! $timestamp || abs(time() - $timestamp) > 300) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return collect($signatures)->contains(fn ($signature) => hash_equals($expected, $signature));
    }

    /** Stop the reader's subscription straight away (used when they delete their account). */
    public static function cancelNow(User $user): void
    {
        if ($user->paddle_subscription_id && filled(config('services.paddle.api_key'))) {
            try {
                self::paddle('POST', 'subscriptions/' . rawurlencode($user->paddle_subscription_id) . '/cancel', ['effective_from' => 'immediately']);
            } catch (RuntimeException $e) {
                // Already cancelled is fine; anything else must stop the deletion.
                if (! str_contains(strtolower($e->getMessage()), 'cancel')) {
                    throw $e;
                }
            }

            return;
        }
        if (! filled(config('services.stripe.secret')) || ! $user->stripe_subscription_id) {
            return;
        }
        $response = Http::withToken(config('services.stripe.secret'))->timeout(15)
            ->delete('https://api.stripe.com/v1/subscriptions/' . rawurlencode($user->stripe_subscription_id));
        // Already cancelled or gone is fine; anything else must not be silently ignored.
        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException('Stripe said: ' . ($response->json('error.message') ?? 'the subscription could not be cancelled.'));
        }
    }

    private static function stripe(string $path, array $params): array
    {
        $response = Http::asForm()->withToken(config('services.stripe.secret'))->timeout(15)->post('https://api.stripe.com/v1/' . $path, $params);
        if (! $response->successful()) {
            throw new RuntimeException('Stripe said: ' . ($response->json('error.message') ?? 'something went wrong.'));
        }

        return $response->json();
    }
}
