# Chebeka for Laravel

Accept **Bankily, Sedad, BimBank and BCI Pay** from a Laravel 11, 12 or 13 app. This package wraps [`pishift/chebeka-php`](https://packagist.org/packages/pishift/chebeka-php) with config, a `Chebeka` facade and a webhook route that checks signatures and fires events.

## Install

```bash
composer require pishift/chebeka-laravel
```

Laravel discovers the package. Add your keys to `.env`:

```bash
CHEBEKA_SECRET=sk_test_...
CHEBEKA_WEBHOOK_SECRET=whsec_...
```

To change the defaults, publish the config file:

```bash
php artisan vendor:publish --tag=chebeka-config
```

## Quickstart: a first test payment

```php
use PiShift\Chebeka\Laravel\Facades\Chebeka;

Route::post('/checkout', function () {
    $session = Chebeka::checkoutSessions()->create([
        'amount' => 1500, // whole MRU
        'reference' => 'CMD-1042',
        'success_url' => route('checkout.done').'?session={CHECKOUT_SESSION_ID}',
        'cancel_url' => route('cart'),
    ], idempotencyKey: 'order-1042');

    return redirect()->away($session->url);
});

Route::get('/checkout/done', function (Request $request) {
    $session = Chebeka::checkoutSessions()->retrieve($request->query('session'));

    return $session->isComplete() ? 'Paid, thank you!' : 'Not paid yet.';
})->name('checkout.done');
```

In test mode every wallet is simulated: choose Sedad on the payment page and it's paid a few seconds later.

You can also inject the client: `public function __construct(private \PiShift\Chebeka\Chebeka $chebeka)`.

## Webhooks

The package registers `POST /chebeka/webhook`, outside the `web` group (no session, no CSRF: the signature is the check). In the dashboard, under **Developers → Webhooks**, add an endpoint at `https://your-app.example/chebeka/webhook` and put its secret in `CHEBEKA_WEBHOOK_SECRET`.

Each verified webhook fires `WebhookReceived`, and payment webhooks also fire `PaymentCreated`, `PaymentPaid`, `PaymentFailed`, `PaymentExpired` or `PaymentRefunded`:

```php
use Illuminate\Support\Facades\Event;
use PiShift\Chebeka\Laravel\Events\PaymentPaid;

Event::listen(function (PaymentPaid $event) {
    Order::where('reference', $event->payment->reference)
        ->whereNull('paid_at')
        ->update(['paid_at' => now()]);
});
```

Listeners run before Chebeka gets its answer, which must come within 10 seconds: queue slow work (`ShouldQueue` listeners). A wrong or old signature gets 400 and fires nothing. Without a secret, every webhook gets 500 until you set it.

Change the address with `CHEBEKA_WEBHOOK_PATH`, or set it to `false` to handle webhooks yourself with `PiShift\Chebeka\Webhook::constructEvent()`.

## Testing

```bash
composer install
composer test
```

Full docs: [chebeka.app/docs](https://chebeka.app/docs).
