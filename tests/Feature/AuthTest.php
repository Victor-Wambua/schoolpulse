<?php

use App\Models\User;
use App\Services\Totp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\Support\World;

beforeEach(fn () => $this->w = World::make());

it('hashes passwords with Argon2id', function () {
    expect($this->w->a('teacher')->password)->toStartWith('$argon2id$');
});

it('signs a guardian in without two-step and lands on the family home', function () {
    $this->post('/login', ['email' => 'a.guardian@t.test', 'password' => 'Correct-horse-battery-9'])->assertRedirect('/family/home');
});

it('requires two-step for staff and keeps them out of the app until it is done', function () {
    $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'Correct-horse-battery-9'])->assertRedirect('/mfa');
    $this->get('/today')->assertRedirect('/mfa');
    $this->get('/students')->assertRedirect('/mfa');
});

it('accepts a valid TOTP code once and rejects replay and bad codes', function () {
    $t = $this->w->a('teacher');
    $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'Correct-horse-battery-9']);
    $this->post('/mfa', ['code' => '000000'])->assertSessionHasErrors('code');
    $code = Totp::code($t->mfa_secret);
    $this->post('/mfa', ['code' => $code])->assertRedirect();
    $this->get('/today')->assertOk();
    // replay: same code on a fresh session is refused
    $this->post('/logout');
    $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'Correct-horse-battery-9']);
    $this->post('/mfa', ['code' => $code])->assertSessionHasErrors('code');
});

it('sends staff without a secret to enrolment, and enrolment needs a valid code', function () {
    $u = $this->w->a('teacher');
    $u->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null])->save();
    $this->actingAs($u)->get('/today')->assertRedirect('/mfa/setup');
    $this->actingAs($u)->get('/mfa/setup')->assertOk()->assertSee('setup key', false);
    $this->actingAs($u)->post('/mfa/setup', ['code' => '123456'])->assertSessionHasErrors('code');
    $secret = session('mfa_pending');
    $this->actingAs($u)->withSession(['mfa_pending' => $secret = Totp::generateSecret()])->post('/mfa/setup', ['code' => Totp::code($secret)])->assertRedirect();
    expect($u->fresh()->hasMfa())->toBeTrue();
});

it('stores the TOTP secret encrypted', function () {
    $raw = \DB::table('users')->where('email', 'a.teacher@t.test')->value('mfa_secret');
    expect($raw)->not->toBe($this->w->a('teacher')->mfa_secret)->and($raw)->toStartWith('eyJ');
});

it('does not reveal whether an account exists and rejects bad passwords', function () {
    $a = $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
    $b = $this->post('/login', ['email' => 'nobody@t.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe('These details do not match an active account.');
});

it('refuses deactivated accounts', function () {
    $this->w->a('guardian')->forceFill(['active' => false])->save();
    $this->post('/login', ['email' => 'a.guardian@t.test', 'password' => 'Correct-horse-battery-9'])->assertSessionHasErrors('email');
});

it('rate-limits login attempts', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'bad'.$i]);
    }
    $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'Correct-horse-battery-9'])->assertStatus(429);
});

it('rate-limits two-step attempts', function () {
    $this->post('/login', ['email' => 'a.teacher@t.test', 'password' => 'Correct-horse-battery-9']);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/mfa', ['code' => '00000'.$i]);
    }
    $this->post('/mfa', ['code' => '111111'])->assertStatus(429);
});

it('regenerates the session id on login', function () {
    $this->get('/login');
    $before = session()->getId();
    $this->post('/login', ['email' => 'a.guardian@t.test', 'password' => 'Correct-horse-battery-9']);
    expect(session()->getId())->not->toBe($before);
});

it('expires idle sessions', function () {
    $u = $this->w->a('teacher');
    $this->actingAs($u)->withSession(['mfa_ok' => true, 'last_activity' => time() - (config('schoolpulse.idle_timeout_minutes') * 60 + 5)])->get('/today')->assertRedirect('/login');
    $this->assertGuest();
});

it('keeps an active session alive', function () {
    $this->as($this->w->a('teacher'))->get('/today')->assertOk();
});

it('forces a password change before anything else', function () {
    $u = $this->w->a('guardian');
    $u->forceFill(['must_change_password' => true])->save();
    $this->as($u)->get('/family/home')->assertRedirect('/password');
    $this->as($u)->post('/password', ['current_password' => 'Correct-horse-battery-9', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    $this->as($u)->post('/password', ['current_password' => 'Correct-horse-battery-9', 'password' => 'A-new-long-password-77', 'password_confirmation' => 'A-new-long-password-77'])->assertRedirect();
    expect($u->fresh()->must_change_password)->toBeFalse()->and(Hash::check('A-new-long-password-77', $u->fresh()->password))->toBeTrue();
});

it('redirects guests to the sign-in page and signs out cleanly', function () {
    $this->get('/today')->assertRedirect('/login');
    $this->as($this->w->a('teacher'))->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('sets security headers and no-store on signed-in pages', function () {
    $r = $this->as($this->w->a('teacher'))->get('/today');
    $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($r->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")->and($r->headers->get('Cache-Control'))->toContain('no-store');
});
