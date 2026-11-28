<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
});

function actor(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

it('shows a plain-language 404 page that keeps the synthetic-data notice', function () {
    $this->as(actor('mwangi@kilele.test'))->get('/no-such-page')->assertNotFound()
        ->assertSee('We could not find that page')->assertSee('Synthetic demonstration data');
});

it('shows a plain-language 403 page for a role that lacks access', function () {
    $this->as(actor('guardian1@kilele.test'))->get('/review')->assertForbidden()
        ->assertSee('You do not have access to this page')->assertDontSee('Illuminate');
});

it('only offers the rules link to leaders, since teachers would get a 403', function () {
    $this->as(actor('mwangi@kilele.test'))->get('/review')->assertOk()
        ->assertDontSee(route('rules.index'), false)->assertSee('Your head teacher can see all the rules');
    $this->as(actor('head@kilele.test'))->get('/review')->assertOk()->assertSee(route('rules.index'), false);
});

it('keeps the rule, data points and threshold on every flag card, inside a disclosure panel', function () {
    $this->as(actor('mwangi@kilele.test'))->get('/review')->assertOk()
        ->assertSee('<details class="why"', false)->assertSee('Threshold set by school')->assertSee('Rule version');
});

it('puts the attendance counts in a sticky bar', function () {
    $this->as(actor('mwangi@kilele.test'))->get('/attendance')->assertOk()->assertSee('rollbar');
});

it('translates the guardian chrome and permission labels into draft Kiswahili', function () {
    $g = actor('guardian1@kilele.test');
    $g->update(['locale' => 'sw']);
    $this->as($g)->get('/family/permissions')->assertOk()
        ->assertSee('Hifadhi chaguo')->assertSee('Mipangilio')->assertSee('Ruka hadi maudhui')->assertSee('Data ya mtoto wako')
        ->assertDontSee('Save choices')->assertSee('inahitaji ukaguzi');
});

it('uses semantic navigation, not tab roles, for the case status links', function () {
    $this->as(actor('mwangi@kilele.test'))->get('/cases')->assertOk()->assertDontSee('role="tablist"', false)->assertSee('aria-label="Case status"', false);
});
