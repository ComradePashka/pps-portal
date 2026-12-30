<?php

namespace App\Services\Distribution;

use RuntimeException;

/**
 * The message is shown to the owner, so it must not contain credentials.
 */
class PublishingFailed extends RuntimeException {}
