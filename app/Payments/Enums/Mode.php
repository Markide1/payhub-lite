<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum Mode: string
{
    case Test = 'test';
    case Live = 'live';
}
