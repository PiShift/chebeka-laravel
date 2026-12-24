<?php

namespace PiShift\Chebeka\Laravel\Http;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PiShift\Chebeka\Exceptions\SignatureVerificationException;
use PiShift\Chebeka\Laravel\Events\PaymentEvent;
use PiShift\Chebeka\Laravel\Events\WebhookReceived;
use PiShift\Chebeka\Webhook;
use UnexpectedValueException;

/**
 * Receives Chebeka webhooks: checks the signature on the raw body, then
 * fires WebhookReceived and, for payments, PaymentPaid and the others.
 * Listeners run before the answer, so queue slow work.
 */
class WebhookController
{
    public function __invoke(Request $request, Dispatcher $events): JsonResponse
    {
        $secret = config('chebeka.webhook.secret');

        if (! is_string($secret) || $secret === '') {
            report(new SignatureVerificationException('CHEBEKA_WEBHOOK_SECRET is not set: Chebeka webhooks are refused until it is.'));

            return new JsonResponse(['error' => 'Webhook secret not configured.'], 500);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header(Webhook::SIGNATURE_HEADER),
                $secret,
                (int) config('chebeka.webhook.tolerance', Webhook::DEFAULT_TOLERANCE),
            );
        } catch (SignatureVerificationException|UnexpectedValueException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 400);
        }

        $events->dispatch(new WebhookReceived($event));

        $class = PaymentEvent::for($event->type);
        $payment = $event->payment();

        if ($class !== null && $payment !== null) {
            $events->dispatch(new $class($payment, $event));
        }

        return new JsonResponse(['received' => true]);
    }
}
