# Chebeka for Laravel

Accept **Bankily, Sedad, BimBank and BCI Pay** from a Laravel 11, 12 or 13 app. You get a `Chebeka` facade, a config file, and a webhook route that checks signatures and fires events. The money goes straight to the merchant's bank account; Chebeka never holds it.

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
use Illuminate\Http\Request;
use PiShift\Chebeka\Facades\Chebeka;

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

## Payments

Build your own payment screen with payments. With a `wallet`, the payment starts at once and `nextAction` says what the customer does:

```php
$payment = Chebeka::payments()->create([
    'amount' => 2500,
    'wallet' => 'sedad',            // bankily, sedad, bimbank, bci_pay, or leave out
    'customer_phone' => '36123456',
    'reference' => 'CMD-1043',
    'metadata' => ['order_id' => '1043'],
]);

echo $payment->nextAction?->instructions; // "Open Sedad and pay code 482915."

if ($payment->needsOtp()) {
    // Bankily: the customer gives you the code from their app.
    $payment = Chebeka::payments()->submitOtp($payment->id, $otp, $phone);
}

$payment = Chebeka::payments()->retrieve($payment->id);
$payment->isPaid();

Chebeka::payments()->cancel($payment->id);
```

Lists are newest first. Iterate a page, or `autoPaging()` to walk every page:

```php
foreach (Chebeka::payments()->all(['status' => 'paid', 'limit' => 100])->autoPaging() as $payment) {
    // ...
}

$customer = Chebeka::customers()->all(['phone' => '+22236123456'])->data[0] ?? null;
```

## Webhooks

The package registers `POST /chebeka/webhook`, outside the `web` group (no session, no CSRF: the signature is the check). In the dashboard, under **Developers → Webhooks**, add an endpoint at `https://your-app.example/chebeka/webhook` and put its secret in `CHEBEKA_WEBHOOK_SECRET`.

Each verified webhook fires `WebhookReceived`, and payment webhooks also fire `PaymentCreated`, `PaymentPaid`, `PaymentFailed`, `PaymentExpired` or `PaymentRefunded`:

```php
use Illuminate\Support\Facades\Event;
use PiShift\Chebeka\Events\PaymentPaid;

Event::listen(function (PaymentPaid $event) {
    Order::where('reference', $event->payment->reference)
        ->whereNull('paid_at')
        ->update(['paid_at' => now()]);
});
```

Listeners run before Chebeka gets its answer, which must come within 10 seconds: queue slow work (`ShouldQueue` listeners). A wrong or old signature gets 400 and fires nothing. Without a secret, every webhook gets 500 until you set it.

Change the address with `CHEBEKA_WEBHOOK_PATH`, or set it to `false` to handle webhooks yourself with `PiShift\Chebeka\Webhook::constructEvent()`.

## Errors and retries

Every failure throws a `PiShift\Chebeka\Exceptions\ChebekaException`. API errors carry the error `code` to branch on:

```php
use PiShift\Chebeka\Exceptions\ApiErrorException;
use PiShift\Chebeka\Exceptions\InvalidRequestException;

try {
    Chebeka::payments()->create(['amount' => 2500, 'wallet' => 'bankily']);
} catch (InvalidRequestException $e) {
    $e->errorCode; // "wallet_not_connected"
    $e->param;     // "wallet"
    $e->docUrl;    // explains the error and the fix
} catch (ApiErrorException $e) {
    $e->httpStatus; $e->requestId;
}
```

| Exception                 | When                                                                              |
| ------------------------- | --------------------------------------------------------------------------------- |
| `AuthenticationException` | 401: the key is missing, wrong or revoked.                                        |
| `PermissionException`     | 403: for example a live key before your business is verified.                     |
| `InvalidRequestException` | 400, 404, 422: a mistake in the request. `IdempotencyException` for a reused key. |
| `RateLimitException`      | 429, after retries.                                                               |
| `ApiException`            | 5xx. Reads are retried first; a POST is not, as the payment may exist.            |
| `ApiConnectionException`  | Chebeka couldn't be reached, after retries.                                       |

Every POST sends an `Idempotency-Key`: yours (`idempotencyKey:`), or a random one. Network errors, 429 and "key in use" are retried twice with the **same** key, so a retry never charges twice. Reads are also retried on 5xx. A POST answered with 5xx is **not** retried: the payment may exist already, so retrieve it or list by `reference` before trying again. Change the limits with `CHEBEKA_MAX_RETRIES` and `CHEBEKA_TIMEOUT`.

## Testing

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan level 8
```

Full docs: [chebeka.app/docs](https://chebeka.app/docs).

## License

[MIT](LICENSE)
