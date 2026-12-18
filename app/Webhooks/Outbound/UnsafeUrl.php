<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

use DomainException;

final class UnsafeUrl extends DomainException {}
