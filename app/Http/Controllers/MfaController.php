<?php

namespace App\Http\Controllers;

use App\Services\Privacy\AccessLogger;
use App\Services\Totp;
use App\Support\Nav;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MfaController extends Controller
{
    public function challenge(Request $r)
    {
        abort_unless($r->user()->hasMfa(), 404);

        return view('auth.mfa-challenge');
    }

    public function verify(Request $r)
    {
        $d = $r->validate(['code' => ['required', 'string', 'max:12']]);
        $u = $r->user();
        $secret = $u->mfa_secret;
        $step = intdiv(time(), 30);
        $replayKey = 'mfa-used:'.$u->id.':'.preg_replace('/\D/', '', $d['code']);
        if (! $u->hasMfa() || Cache::has($replayKey) || ! Totp::verify($secret, $d['code'])) {
            AccessLogger::audit($u, 'mfa.failed');

            return back()->withErrors(['code' => 'That code is not valid. Check your authenticator app and try again.']);
        }
        Cache::put($replayKey, 1, 120); // a code can be used once
        $r->session()->put('mfa_ok', true);
        $r->session()->regenerate();
        AccessLogger::audit($u, 'mfa.passed');

        return redirect()->intended(Nav::home($u));
    }

    public function setup(Request $r)
    {
        abort_if($r->user()->hasMfa(), 404);
        $secret = $r->session()->get('mfa_pending') ?? tap(Totp::generateSecret(), fn ($s) => $r->session()->put('mfa_pending', $s));

        return view('auth.mfa-setup', ['secret' => $secret, 'uri' => Totp::uri($secret, $r->user()->email)]);
    }

    public function confirm(Request $r)
    {
        abort_if($r->user()->hasMfa(), 404);
        $d = $r->validate(['code' => ['required', 'string', 'max:12']]);
        $secret = $r->session()->get('mfa_pending');
        if (! $secret || ! Totp::verify($secret, $d['code'])) {
            return back()->withErrors(['code' => 'That code is not valid. Check your authenticator app and try again.']);
        }
        $r->user()->forceFill(['mfa_secret' => $secret, 'mfa_confirmed_at' => now()])->save();
        $r->session()->forget('mfa_pending');
        $r->session()->put('mfa_ok', true);
        AccessLogger::audit($r->user(), 'mfa.enrolled');

        return redirect(Nav::home($r->user()))->with('status', 'Two-step sign-in is on.');
    }
}
