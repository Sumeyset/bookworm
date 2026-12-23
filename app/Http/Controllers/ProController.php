<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\BookwormNotification;
use App\Support\Pro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProController extends Controller
{
    public function show(Request $request): View
    {
        return view('pro.show', [
            'pro' => Pro::active($request->user()),
            'configured' => Pro::configured(),
            'provider' => Pro::provider(),
            'hasYearly' => Pro::hasYearly(),
            'subscribed' => Pro::subscribed($request->user()),
            'prices' => config('services.pro_prices'),
            'welcome' => $request->boolean('welcome'),
            'gifts' => Pro::gifts(),
            'friends' => $request->user()->following()->orderBy('name')->get(['users.id', 'users.name', 'users.username']),
            'gifted' => $request->boolean('gifted'),
        ]);
    }

    public function checkout(Request $request): RedirectResponse
    {
        abort_unless(Pro::provider() === 'stripe', 404); // Paddle's checkout opens on the page itself
        $validated = $request->validate(['plan' => ['required', Rule::in(['monthly', 'yearly'])]]);

        try {
            return redirect()->away(Pro::checkoutUrl($request->user(), $validated['plan']));
        } catch (RuntimeException $e) {
            return back()->withErrors(['pro' => $e->getMessage()]);
        }
    }

    public function portal(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->paddle_customer_id || $user->stripe_customer_id, 404);

        try {
            return redirect()->away(Pro::manageUrl($user));
        } catch (RuntimeException $e) {
            return back()->withErrors(['pro' => $e->getMessage()]);
        }
    }

    /** Cancel inside Bookworm: Pro stays until the end of what was paid, and nothing more is charged. */
    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Pro::subscribed($user), 404);
        try {
            Pro::cancelAtPeriodEnd($user);
        } catch (RuntimeException $e) {
            report($e);

            return back()->withErrors(['pro' => __('We couldn’t reach the payment service to cancel. Please try again in a minute — you won’t be charged while we fix it.')]);
        }

        return back()->with('status', __('Cancelled. You keep Pro until :date and won’t be charged again.', ['date' => ($user->pro_cancels_at ?? $user->pro_until)?->translatedFormat('j F Y')]));
    }

    public function resume(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Pro::subscribed($user) && $user->pro_cancels_at, 404);
        try {
            Pro::resume($user);
        } catch (RuntimeException $e) {
            report($e);

            return back()->withErrors(['pro' => __('We couldn’t reach the payment service. Please try again in a minute.')]);
        }

        return back()->with('status', 'Welcome back — your Pro will renew as usual.');
    }

    /** Paddle tells us about subscriptions here. Signed; each event handled once. */
    public function paddleWebhook(Request $request): Response
    {
        $payload = $request->getContent();
        if (! Pro::verifyPaddle($payload, $request->header('Paddle-Signature'))) {
            return response('Bad signature', 400);
        }
        $event = json_decode($payload, true) ?: [];
        if (empty($event['event_id'])) {
            return response('Already handled', 200);
        }

        // Record the event and apply it together: if applying fails, nothing is recorded and Paddle retries.
        $handled = DB::transaction(function () use ($event) {
            if (! DB::table('stripe_events')->insertOrIgnore(['id' => 'paddle:' . $event['event_id'], 'type' => $event['event_type'] ?? '', 'created_at' => now()])) {
                return false;
            }
            if (str_starts_with($event['event_type'] ?? '', 'subscription.')) {
                $this->paddleSubscription($event['data'] ?? [], isset($event['occurred_at']) ? Carbon::parse($event['occurred_at']) : null);
            } elseif (($event['event_type'] ?? '') === 'transaction.completed' && empty($event['data']['subscription_id'])) {
                Pro::fulfil($event['data'] ?? []);
            }

            return true;
        });

        return response($handled ? 'ok' : 'Already handled', 200);
    }

    /** True when an event is older than the newest one already applied for this reader. */
    private function isStale(User $user, ?Carbon $occurredAt): bool
    {
        return $occurredAt && $user->billing_event_at && $occurredAt->lt($user->billing_event_at);
    }

    private function paddleSubscription(array $sub, ?Carbon $occurredAt = null): void
    {
        $user = User::where('paddle_subscription_id', $sub['id'] ?? '-')->first()
            ?? User::find((int) ($sub['custom_data']['user_id'] ?? 0));
        if (! $user) {
            Log::warning('Paddle subscription for an unknown reader', ['subscription' => $sub['id'] ?? null]);

            return;
        }
        if ($this->isStale($user, $occurredAt)) {
            Log::info('Ignored an older Paddle event', ['subscription' => $sub['id'] ?? null]);

            return;
        }
        $wasPro = $user->isPro();
        $active = in_array($sub['status'] ?? '', ['active', 'trialing', 'past_due'], true);
        $end = $sub['current_billing_period']['ends_at'] ?? null;
        $cancelAt = ($sub['scheduled_change']['action'] ?? null) === 'cancel' ? ($sub['scheduled_change']['effective_at'] ?? null) : null;
        $user->forceFill([
            'paddle_customer_id' => $sub['customer_id'] ?? $user->paddle_customer_id,
            'paddle_subscription_id' => $sub['id'] ?? $user->paddle_subscription_id,
            'pro_until' => $active ? ($end ? Carbon::parse($end) : now()->addMonth()) : now(),
            'pro_cancels_at' => $active && $cancelAt ? Carbon::parse($cancelAt) : null,
            'billing_event_at' => $occurredAt ?? $user->billing_event_at,
        ])->save();
        if ($active && ! $wasPro) {
            BookwormNotification::send($user, 'badge', fn () => __('✦ Welcome to Bookworm Pro! Thank you for supporting Bookworm.'), route('pro.show'));
        }
    }

    /** Stripe tells us about payments here. Signed; each event handled once. */
    public function webhook(Request $request): Response
    {
        $payload = $request->getContent();
        if (! Pro::verify($payload, $request->header('Stripe-Signature'))) {
            return response('Bad signature', 400);
        }
        $event = json_decode($payload, true) ?: [];
        if (empty($event['id'])) {
            return response('Already handled', 200);
        }

        // Record and apply together, so a failure leaves the event for Stripe to retry.
        $handled = DB::transaction(function () use ($event) {
            if (! DB::table('stripe_events')->insertOrIgnore(['id' => $event['id'], 'type' => $event['type'] ?? '', 'created_at' => now()])) {
                return false;
            }
            $object = $event['data']['object'] ?? [];
            $occurredAt = isset($event['created']) ? Carbon::createFromTimestamp((int) $event['created']) : null;
            match ($event['type'] ?? '') {
                'checkout.session.completed' => $this->checkoutDone($object),
                'customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted' => $this->subscriptionChanged($object, $occurredAt),
                default => null,
            };

            return true;
        });

        return response($handled ? 'ok' : 'Already handled', 200);
    }

    private function checkoutDone(array $session): void
    {
        $user = User::find((int) ($session['client_reference_id'] ?? 0));
        if (! $user) {
            Log::warning('Stripe checkout for an unknown reader', ['session' => $session['id'] ?? null]);

            return;
        }
        $user->forceFill([
            'stripe_customer_id' => $session['customer'] ?? $user->stripe_customer_id,
            'stripe_subscription_id' => $session['subscription'] ?? $user->stripe_subscription_id,
            // Until Stripe sends the subscription's period, give a month.
            'pro_until' => max($user->pro_until ?? now(), now()->addMonth()),
        ])->save();
        BookwormNotification::send($user, 'badge', fn () => __('✦ Welcome to Bookworm Pro! Thank you for supporting Bookworm.'), route('pro.show'));
    }

    private function subscriptionChanged(array $subscription, ?Carbon $occurredAt = null): void
    {
        $user = User::where('stripe_customer_id', $subscription['customer'] ?? '')->first()
            ?? User::find((int) ($subscription['metadata']['user_id'] ?? 0));
        if (! $user || $this->isStale($user, $occurredAt)) {
            return;
        }
        $active = in_array($subscription['status'] ?? '', ['active', 'trialing', 'past_due'], true);
        $end = $subscription['current_period_end'] ?? $subscription['items']['data'][0]['current_period_end'] ?? null;
        $user->forceFill([
            'stripe_customer_id' => $subscription['customer'] ?? $user->stripe_customer_id,
            'stripe_subscription_id' => $subscription['id'] ?? $user->stripe_subscription_id,
            'pro_until' => $active && $end ? Carbon::createFromTimestamp($end) : ($active ? now()->addMonth() : now()),
            'pro_cancels_at' => $active && ! empty($subscription['cancel_at_period_end']) && $end ? Carbon::createFromTimestamp($subscription['cancel_at'] ?? $end) : null,
            'billing_event_at' => $occurredAt ?? $user->billing_event_at,
        ])->save();
    }
}
