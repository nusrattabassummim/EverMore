<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a purchase rule is broken. The message is safe to show to the user.
 */
class OrderException extends RuntimeException
{
}
