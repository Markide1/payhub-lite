<?php

use Illuminate\Mail\Markdown;

// Renders every email template with sample data, so a broken template fails here rather than in a real inbox.
it('renders every email template', function () {
    $html = [
        'mail.auth.reset-password' => ['name' => 'Jane', 'url' => 'https://payhub.test/reset?token=abc', 'minutes' => 60],
        'mail.auth.verify-email' => ['name' => 'Jane', 'url' => 'https://payhub.test/verify?x=1'],
        'mail.auth.email-code' => ['code' => '482913', 'minutes' => 10],
        'mail.accounts.invitation' => ['merchantName' => 'Acme Hosting', 'url' => 'https://payhub.test/invite/abc', 'hours' => 72],
    ];
    foreach ($html as $view => $data) {
        $rendered = app(Markdown::class)->render($view, $data);
        expect(strlen($rendered))->toBeGreaterThan(200);
        expect(str_contains($rendered, '<html'))->toBeTrue();
    }
    expect(str_contains(app(Markdown::class)->render('mail.auth.email-code', ['code' => '482913', 'minutes' => 10]), '482913'))->toBeTrue();
    expect(str_contains(app(Markdown::class)->render('mail.accounts.invitation', ['merchantName' => 'Acme Hosting', 'url' => 'https://x.test/i', 'hours' => 72]), 'Acme Hosting'))->toBeTrue();
});
