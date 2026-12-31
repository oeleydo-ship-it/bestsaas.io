<?php

namespace App\Domain\Content\Webhook;

/** An article that cannot be taken; the message goes back to the sender. */
class WebhookRefused extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
