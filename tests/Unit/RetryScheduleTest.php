<?php

use App\Webhooks\Outbound\RetrySchedule as R;

it('follows the documented backoff and stops after eight attempts', function () {
    $delays = [];
    for ($n = 1; $n <= 8; $n++) {
        $delays[] = R::delayAfter($n);
    }
    expect($delays)->toBe([60, 300, 900, 3600, 21600, 86400, 86400, null]);
});

it('honours a custom maximum and rejects nonsense', function () {
    expect(R::delayAfter(2, 3))->toBe(300);
    expect(R::delayAfter(3, 3))->toBeNull();
    expect(R::delayAfter(0))->toBeNull();
});
