<?php

namespace App\Libraries;

/**
 * A Google verification/exchange failure. The message is for server logs;
 * controllers always show a generic message to the visitor.
 */
class GoogleAuthException extends \RuntimeException
{
}
