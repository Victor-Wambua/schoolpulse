<?php

namespace App\Services\Import;

use App\Models\Enrolment;
use App\Models\GuardianLink;
use App\Models\ImportRun;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\SchoolContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * CSV import (the only data-exchange path; there is NO NEMIS/KEMIS integration).
 * Columns: admission_no, first_name, last_name, class (required); upi, guardian_name, guardian_email, guardian_relationship (optional).
 */
final class StudentImport
{
    public const REQUIRED = ['admission_no', 'first_name', 'last_name', 'class'];

    public const OPTIONAL = ['upi', 'guardian_name', 'guardian_email', 'guardian_relationship'];

    public const MAX_BYTES = 1048576;

    public const MAX_ROWS = 2000;

    /** @return array{error:?string,run:?ImportRun} */
    public static function analyse(User $u, UploadedFile $file): array
    {
        if ($file->getSize() > self::MAX_BYTES) {
            return ['error' => 'File is larger than 1 MB.', 'run' => null];
        }
        $raw = (string) file_get_contents($file->getRealPath());
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (! mb_check_encoding($raw, 'UTF-8') || str_contains($raw, "\0")) {
            return ['error' => 'File must be UTF-8 text (CSV).', 'run' => null];
        }
        $lines = preg_split('/\r\n|\n|\r/', trim($raw));
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($lines) ?? '', ',', '"', ''));
        $missing = array_diff(self::REQUIRED, $header);
        if ($missing) {
            return ['error' => 'Missing required column(s): '.implode(', ', $missing).'.', 'run' => null];
        }
        if (count($lines) > self::MAX_ROWS) {
            return ['error' => 'More than '.self::MAX_ROWS.' rows; split the file.', 'run' => null];
        }
        $year = SchoolContext::year();
        $classes = SchoolClass::where('academic_year_id', $year?->id)->get()->keyBy(fn ($c) => mb_strtolower($c->name));
        $existing = Student::pluck('admission_no')->map(fn ($x) => mb_strtolower($x))->flip()->all();
        $seen = [];
        $report = [];
        $rows = [];
        foreach ($lines as $i => $line) {
            $ln = $i + 2;
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, ',', '"', '');
            $r = [];
            foreach ($header as $j => $h) {
                $r[$h] = trim($cells[$j] ?? '');
            }
            $errs = [];
            foreach (self::REQUIRED as $f) {
                if (($r[$f] ?? '') === '') {
                    $errs[] = "$f is empty";
                }
            }
            if (($r['admission_no'] ?? '') !== '' && ! preg_match('#^[A-Za-z0-9\-/]{1,30}$#', $r['admission_no'])) {
                $errs[] = 'admission_no may only contain letters, digits, - and /';
            }
            foreach (['first_name', 'last_name', 'guardian_name'] as $f) {
                if (($r[$f] ?? '') !== '' && (mb_strlen($r[$f]) > 100 || preg_match('/[\x00-\x1F<>]/u', $r[$f]))) {
                    $errs[] = "$f is invalid";
                }
            }
            if (($r['class'] ?? '') !== '' && ! $classes->has(mb_strtolower($r['class']))) {
                $errs[] = 'class "'.mb_substr($r['class'], 0, 40).'" does not exist for the current year';
            }
            $gm = $r['guardian_email'] ?? '';
            if ($gm !== '' && (! filter_var($gm, FILTER_VALIDATE_EMAIL) || ($r['guardian_name'] ?? '') === '')) {
                $errs[] = 'guardian_email must be valid and needs guardian_name';
            }
            $key = mb_strtolower($r['admission_no'] ?? '');
            if (! $errs && isset($seen[$key])) {
                $errs[] = 'duplicate admission_no in this file (first seen on line '.$seen[$key].')';
            }
            if ($errs) {
                $report[] = ['line' => $ln, 'status' => 'rejected', 'message' => implode('; ', $errs)];

                continue;
            }
            $seen[$key] = $ln;
            if (isset($existing[$key])) {
                $report[] = ['line' => $ln, 'status' => 'skipped', 'message' => 'admission_no already exists; not changed'];

                continue;
            }
            $report[] = ['line' => $ln, 'status' => 'accepted', 'message' => 'ok'];
            $rows[] = $r + ['class_id' => $classes[mb_strtolower($r['class'])]->id];
        }
        $count = fn ($s) => count(array_filter($report, fn ($x) => $x['status'] === $s));
        $run = ImportRun::create(['user_id' => $u->id, 'kind' => 'students', 'total' => count($report), 'accepted' => $count('accepted'), 'rejected' => $count('rejected'),
            'report' => ['lines' => $report, 'rows' => $rows]]);
        AccessLogger::audit($u, 'import.analysed', (string) $run->id, ['accepted' => $run->accepted, 'rejected' => $run->rejected]);

        return ['error' => null, 'run' => $run];
    }

    public static function apply(User $u, ImportRun $run): int
    {
        abort_if($run->applied, 409);
        $year = SchoolContext::year();
        $n = 0;
        DB::transaction(function () use ($u, $run, $year, &$n) {
            foreach ($run->report['rows'] as $r) {
                if (Student::where('admission_no', $r['admission_no'])->exists()) {
                    continue;
                }
                $s = Student::create(['admission_no' => $r['admission_no'], 'upi_ref' => ($r['upi'] ?? '') ?: null, 'first_name' => $r['first_name'], 'last_name' => $r['last_name']]);
                Enrolment::create(['student_id' => $s->id, 'school_class_id' => $r['class_id'], 'academic_year_id' => $year->id]);
                if (($r['guardian_email'] ?? '') !== '') {
                    $g = User::where('email', mb_strtolower($r['guardian_email']))->first();
                    if ($g && ((int) $g->school_id !== (int) $u->school_id || $g->role !== 'guardian')) {
                        continue; // never attach an account from another school/role
                    }
                    $g ??= User::forceCreate(['school_id' => $u->school_id, 'name' => $r['guardian_name'], 'email' => mb_strtolower($r['guardian_email']), 'password' => Hash::make(Str::random(32)),
                        'role' => 'guardian', 'must_change_password' => true]);
                    GuardianLink::create(['user_id' => $g->id, 'student_id' => $s->id, 'relationship' => ($r['guardian_relationship'] ?? '') ?: 'guardian']);
                }
                $n++;
            }
            $rep = $run->report;
            $rep['rows'] = []; // drop learner details once applied
            $run->update(['applied' => true, 'report' => $rep, 'accepted' => $n]);
        });
        AccessLogger::audit($u, 'import.applied', (string) $run->id, ['created' => $n]);

        return $n;
    }
}
