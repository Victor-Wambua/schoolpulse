<?php

namespace App\Http\Controllers;

use App\Models\ImportRun;
use App\Services\Import\StudentImport;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function index()
    {
        return view('staff.import', ['runs' => ImportRun::orderByDesc('id')->limit(10)->get(), 'run' => null]);
    }

    public function analyse(Request $r)
    {
        $r->validate(['file' => ['required', 'file', 'max:1024', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel']]);
        $res = StudentImport::analyse($r->user(), $r->file('file'));
        if ($res['error']) {
            return back()->withErrors(['file' => $res['error']]);
        }

        return view('staff.import', ['runs' => ImportRun::orderByDesc('id')->limit(10)->get(), 'run' => $res['run']]);
    }

    public function apply(Request $r, ImportRun $run)
    {
        $n = StudentImport::apply($r->user(), $run);

        return redirect()->route('import.index')->with('status', "Imported $n learner(s). Guardian links start unverified; verify them in Setup.");
    }

    public function sample()
    {
        $csv = "admission_no,first_name,last_name,class,upi,guardian_name,guardian_email,guardian_relationship\r\nS-9001,Zola,Mwangi,Grade 7 East,,Neema Mwangi,neema.sample@example.invalid,Mother\r\nS-9002,Ebo,Otieno,Grade 7 East,,,,\r\n";

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="schoolpulse-sample-import.csv"']);
    }
}
