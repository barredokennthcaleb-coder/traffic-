<?php

namespace App\Libraries;

/**
 * The Google identity was valid, but this app refuses to sign it in.
 *
 * The event name is the audit event; the user message is safe to display.
 */
class GoogleAuthRejected extends \RuntimeException
{
    public function __construct(
        public readonly string $event,
        public readonly string $userMessage,
        public readonly ?array $user = null
    ) {
        parent::__construct($userMessage);
    }
}
