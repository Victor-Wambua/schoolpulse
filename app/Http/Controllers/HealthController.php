<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke()
    {
        try {
            DB::select('select 1');
            $db = 'ok';
        } catch (\Throwable) {
            $db = 'down';
        }

        return response()->json(['status' => $db === 'ok' ? 'ok' : 'degraded', 'database' => $db, 'mode' => config('schoolpulse.mode')], $db === 'ok' ? 200 : 503);
    }
}
