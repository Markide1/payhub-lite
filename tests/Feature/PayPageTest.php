<?php

use App\Payments\Data\TransitionContext;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\StateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

it('shows the merchant, amount and safe headers', function () {
    $m = Make::merchant(['name' => 'Acme Hosting']);
    $p = Make::payment(Make::connection($m), ['amount_minor' => 150000, 'description' => 'January']);

    $res = $this->get('/pay/'.$p->public_id)
        ->assertOk()
        ->assertSee('Acme Hosting')
        ->assertSee('KES 1,500.00')
        ->assertSee('January')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($res->headers->get('Cache-Control'))->toContain('no-store');
    expect($res->headers->get('Content-Security-Policy'))->toContain("default-src 'none'");
});

it('escapes merchant supplied text', function () {
    $m = Make::merchant(['name' => '<script>alert(1)</script>']);
    $p = Make::payment(Make::connection($m));

    $this->get('/pay/'.$p->public_id)->assertDontSee('<script>alert(1)</script>', false);
});

it('tells the payer when a payment is no longer active', function () {
    $p = Make::payment(Make::connection(Make::merchant()));
    (new StateMachine)->transition($p, S::Cancelled, TransitionContext::system());

    $this->get('/pay/'.$p->public_id)->assertOk()->assertSee('no longer active');
});

it('returns 404 for unknown payments and exposes only the status on the status route', function () {
    $this->get('/pay/pay_doesnotexist')->assertNotFound();
    $this->getJson('/pay/pay_doesnotexist/status')->assertNotFound();

    $p = Make::payment(Make::connection(Make::merchant()));
    $this->getJson('/pay/'.$p->public_id.'/status')->assertOk()->assertExactJson(['status' => 'CREATED']);
});
