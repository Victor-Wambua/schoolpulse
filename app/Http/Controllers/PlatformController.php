<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\User;
use App\Services\GradingScheme;
use App\Services\Privacy\AccessLogger;
use App\Services\Privacy\Retention;
use App\Services\Rules\RuleConfigs;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Platform admin: registers schools and their first school admin. Has NO access to student data. */
class PlatformController extends Controller
{
    public function schools()
    {
        return view('admin.platform', ['schools' => School::orderBy('name')->get(), 'temp' => session('temp')]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:120'], 'code' => ['required', 'alpha_dash', 'max:20', 'unique:schools,code'], 'admin_name' => ['required', 'string', 'max:100'], 'admin_email' => ['required', 'email', 'max:190', 'unique:users,email']]);
        $school = School::create(['name' => $d['name'], 'code' => strtolower($d['code'])]);
        $temp = Str::password(16, symbols: false);
        User::forceCreate(['school_id' => $school->id, 'name' => $d['admin_name'], 'email' => mb_strtolower($d['admin_email']), 'role' => 'school_admin', 'password' => Hash::make($temp), 'must_change_password' => true]);
        Tenant::run($school->id, function () {
            RuleConfigs::ensureDefaults();
            Retention::ensureDefaults();
            GradingScheme::current();
        });
        AccessLogger::audit($r->user(), 'school.registered', (string) $school->id);

        return redirect()->route('platform.schools')->with('temp', ['email' => $d['admin_email'], 'password' => $temp])->with('status', 'School registered. Share the one-time password with the school admin securely.');
    }
}
