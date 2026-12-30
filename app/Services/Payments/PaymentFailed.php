<?php

namespace App\Services\Payments;

use RuntimeException;

/**
 * The message is shown to people, so it must not contain credentials.
 */
class PaymentFailed extends RuntimeException {}
