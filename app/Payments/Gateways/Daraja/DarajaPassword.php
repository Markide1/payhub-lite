<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Daraja;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** The STK push password and timestamp. Daraja expects East Africa Time. */
final class DarajaPassword
{
    public static function timestamp(DateTimeInterface $now): string
    {
        return (new DateTimeImmutable('@'.$now->getTimestamp()))->setTimezone(new DateTimeZone('Africa/Nairobi'))->format('YmdHis');
    }

    public static function make(string $shortcode, string $passkey, string $timestamp): string
    {
        return base64_encode($shortcode.$passkey.$timestamp);
    }
}
