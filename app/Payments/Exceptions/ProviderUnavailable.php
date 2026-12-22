<?php

declare(strict_types=1);

namespace App\Payments\Exceptions;

use RuntimeException;

/** Transport failure or provider 5xx. The outcome is unknown, so callers must not conclude anything. */
final class ProviderUnavailable extends RuntimeException {}
