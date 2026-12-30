<?php

// Public pages: the homepage, the legal drafts and the shared header and footer.

it('shows the homepage with the header, sections and footer', function () {
    $this->get('/')->assertOk()
        ->assertSee('Get paid by M-PESA and card')
        ->assertSee('How it works')
        ->assertSee('What we do not do')
        ->assertSee('/admin"', false)
        ->assertSee('/privacy', false)
        ->assertSee('/terms', false);
});

it('marks the privacy and terms pages as drafts', function () {
    $this->get('/privacy')->assertOk()->assertSee('Draft')->assertSee('Data Protection Act');
    $this->get('/terms')->assertOk()->assertSee('Draft');
});

it('keeps the sign-in link on every public page', function () {
    foreach (['/', '/privacy', '/terms'] as $page) {
        $this->get($page)->assertOk()->assertSee('/admin"', false);
    }
});
