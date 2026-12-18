<?php

use App\Webhooks\Outbound\OutboundSigner as Signer;

it('signs and verifies', function () {
    $now = 1_800_000_000;
    $header = Signer::sign('secret', '{"a":1}', $now);
    expect($header)->toMatch('/^t=1800000000,v1=[0-9a-f]{64}$/');
    expect(Signer::verify('secret', '{"a":1}', $header, $now))->toBeTrue();
});

it('rejects tampering, wrong secrets, stale timestamps and malformed headers', function () {
    $now = 1_800_000_000;
    $header = Signer::sign('secret', '{"a":1}', $now);
    expect(Signer::verify('secret', '{"a":2}', $header, $now))->toBeFalse();
    expect(Signer::verify('other', '{"a":1}', $header, $now))->toBeFalse();
    expect(Signer::verify('secret', '{"a":1}', $header, $now + 301))->toBeFalse();
    expect(Signer::verify('secret', '{"a":1}', 'nonsense', $now))->toBeFalse();
});
