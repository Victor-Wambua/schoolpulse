<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Support\Nav;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'max:200']]);
        $u = User::where('email', mb_strtolower($d['email']))->first();
        // constant-ish work whether or not the account exists
        $ok = $u ? Hash::check($d['password'], $u->password) : (bool) Hash::check($d['password'], Hash::make('x'));
        if (! $u || ! $ok || ! $u->active) {
            AccessLogger::audit($u, 'auth.failed');

            return back()->withInput($r->only('email'))->withErrors(['email' => 'These details do not match an active account.']);
        }
        Auth::login($u);
        $r->session()->regenerate();
        $r->session()->put('last_activity', time());
        $u->forceFill(['last_login_at' => now()])->save();
        AccessLogger::audit($u, 'auth.login');
        if (Hash::needsRehash($u->password)) {
            $u->forceFill(['password' => $d['password']])->save();
        }
        if ($u->needsMfa()) {
            return redirect()->route($u->hasMfa() ? 'mfa.challenge' : 'mfa.setup');
        }

        return redirect()->intended(Nav::home($u));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('auth.password');
    }

    public function updatePassword(Request $r)
    {
        $d = $r->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers(), 'different:current_password']]);
        $r->user()->forceFill(['password' => $d['password'], 'must_change_password' => false])->save();
        AccessLogger::audit($r->user(), 'auth.password_changed');

        return redirect(Nav::home($r->user()))->with('status', 'Password changed.');
    }
}
