<?php

namespace PiShift\Chebeka\Laravel\Events;

use PiShift\Chebeka\Resources\Event;

/**
 * Every verified webhook, whatever its type. The same event can arrive more
 * than once: skip $event->id values you've already handled.
 */
class WebhookReceived
{
    public function __construct(public readonly Event $event)
    {
        //
    }
}
