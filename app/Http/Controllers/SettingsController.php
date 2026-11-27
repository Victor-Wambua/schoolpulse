<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show()
    {
        return view('staff.settings');
    }

    public function update(Request $r)
    {
        $d = $r->validate(['hide_names' => ['nullable', 'boolean'], 'locale' => ['nullable', 'in:en,sw']]);
        $r->user()->forceFill(['hide_names' => (bool) ($d['hide_names'] ?? false)] + (isset($d['locale']) ? ['locale' => $d['locale']] : []))->save();

        return back()->with('status', 'Settings saved.');
    }
}
