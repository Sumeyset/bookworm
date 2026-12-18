{{--
    Paddle's checkout overlay. Any button with data-paddle-checkout="<price id>" opens it.
    Optional: data-paddle-success (where to go after paying) and data-paddle-gift="<select id>"
    (the friend a gift is for). Who pays is always the signed-in reader.
--}}
@once
    @push('scripts')
        <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
        <script nonce="{{ Vite::cspNonce() }}">
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Paddle) return;
                @if (config('services.paddle.environment') !== 'production') Paddle.Environment.set('sandbox'); @endif
                Paddle.Initialize({ token: @js(config('services.paddle.client_token')) });
                document.querySelectorAll('[data-paddle-checkout]').forEach((button) => button.addEventListener('click', () => {
                    const customData = { user_id: @js((string) auth()->id()) };
                    if (button.dataset.paddleGift) {
                        const friend = document.getElementById(button.dataset.paddleGift);
                        if (!friend?.value) {
                            friend?.focus();
                            friend?.reportValidity?.();
                            return;
                        }
                        customData.gift_to = friend.value;
                    }
                    Paddle.Checkout.open({
                        items: [{ priceId: button.dataset.paddleCheckout, quantity: 1 }],
                        customer: { email: @js(auth()->user()->email) },
                        customData,
                        settings: { successUrl: button.dataset.paddleSuccess || @js(route('pro.show') . '?welcome=1'), displayMode: 'overlay', theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
                    });
                }));
            });
        </script>
    @endpush
@endonce
