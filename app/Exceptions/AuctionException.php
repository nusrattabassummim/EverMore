<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an auction rule is broken. The message is safe to show to the user.
 */
class AuctionException extends RuntimeException
{
}
