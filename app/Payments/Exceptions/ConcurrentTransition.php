<?php

declare(strict_types=1);

namespace App\Payments\Exceptions;

use DomainException;

/** The payment changed between read and write. Reload and re-evaluate; never force. */
final class ConcurrentTransition extends DomainException {}
