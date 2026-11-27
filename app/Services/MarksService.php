<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Enrolment;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use App\Services\Rules\FlagService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarksService
{
    public static function createAssessment(User $u, SchoolClass $class, array $d): Assessment
    {
        if (! StudentAccess::canEnterMarks($u, $class->id, (int) $d['subject_id'])) {
            abort(403);
        }
        $term = Term::findOrFail($d['term_id']);
        $date = CarbonImmutable::parse($d['held_on']);
        if (! $date->between($term->starts_on, $term->ends_on)) {
            throw ValidationException::withMessages(['held_on' => 'The date must fall inside the selected term.']);
        }

        return Assessment::create([
            'term_id' => $term->id, 'school_class_id' => $class->id, 'subject_id' => $d['subject_id'], 'name' => $d['name'],
            'max_score' => $d['max_score'], 'held_on' => $date->toDateString(), 'created_by' => $u->id,
        ]);
    }

    /** Parse one grid cell. @return array{0:?float,1:?string,2:?string} [score, status, error] (empty cell = [null,null,null]) */
    public static function parse(string $raw, float $max): array
    {
        $v = trim($raw);
        if ($v === '') {
            return [null, null, null];
        }
        $u = strtoupper($v);
        if ($u === 'ABS') {
            return [null, 'absent', null];
        }
        if ($u === 'EXC') {
            return [null, 'excused', null];
        }
        $v = str_replace(',', '.', $v);
        if (! preg_match('/^\d{1,4}(\.\d)?$/', $v)) {
            return [null, null, 'Enter a number (one decimal at most), ABS or EXC.'];
        }
        if ((float) $v > $max) {
            return [null, null, "Cannot be more than {$max}."];
        }

        return [(float) $v, 'scored', null];
    }

    /**
     * Save a marks grid. $cells = student_id => raw text. Returns per-student errors (empty = saved).
     * Submit requires every enrolled learner to have a value and no errors.
     *
     * @param  array<int|string,string>  $cells  @return array<int,string>
     */
    public static function save(User $u, Assessment $a, array $cells, bool $submit): array
    {
        if (! StudentAccess::canEnterMarks($u, $a->school_class_id, $a->subject_id)) {
            abort(403);
        }
        $enrolled = Enrolment::where('school_class_id', $a->school_class_id)->whereHas('student', fn ($q) => $q->where('status', 'active'))->pluck('student_id')->all();
        $errors = [];
        $parsed = [];
        foreach ($cells as $sid => $raw) {
            if (! in_array((int) $sid, $enrolled, true)) {
                throw ValidationException::withMessages(['cells' => 'A learner is not in this class.']);
            }
            [$score, $status, $err] = self::parse((string) $raw, $a->max_score);
            if ($err) {
                $errors[(int) $sid] = $err;
            } elseif ($status === null) {
                if ($submit) {
                    $errors[(int) $sid] = 'Enter a mark, ABS or EXC before submitting.';
                }
            } else {
                $parsed[(int) $sid] = [$score, $status];
            }
        }
        if ($submit) {
            foreach ($enrolled as $sid) {
                if (! array_key_exists($sid, $cells) && ! Mark::where('assessment_id', $a->id)->where('student_id', $sid)->exists()) {
                    $errors[$sid] = 'Enter a mark, ABS or EXC before submitting.';
                }
            }
        }
        if ($errors) {
            return $errors;
        }
        DB::transaction(function () use ($u, $a, $parsed, $submit) {
            $corrected = $a->submitted_at !== null;
            foreach ($parsed as $sid => [$score, $status]) {
                $m = Mark::firstOrNew(['assessment_id' => $a->id, 'student_id' => $sid]);
                if ($corrected && $m->exists && ((float) $m->score !== (float) $score || $m->status !== $status)) {
                    AccessLogger::audit($u, 'marks.corrected', (string) $a->id, ['student_id' => $sid, 'from' => [$m->score, $m->status], 'to' => [$score, $status]]);
                }
                $m->fill(['score' => $score, 'status' => $status])->save();
            }
            if ($submit && ! $corrected) {
                $a->update(['submitted_at' => now()]);
                AccessLogger::audit($u, 'marks.submitted', (string) $a->id);
            }
            if ($a->submitted_at) {
                FlagService::syncClass($a->school_class_id);
            }
        });

        return [];
    }

    /** @return array{entered:int,absent:int,empty:int,mean:?float} */
    public static function stats(Assessment $a): array
    {
        $marks = Mark::where('assessment_id', $a->id)->get();
        $n = Enrolment::where('school_class_id', $a->school_class_id)->count();
        $scored = $marks->where('status', 'scored');

        return [
            'entered' => $marks->count(), 'absent' => $marks->where('status', 'absent')->count(), 'empty' => max(0, $n - $marks->count()),
            'mean' => $scored->count() ? round($scored->avg('score') / $a->max_score * 100, 1) : null,
        ];
    }
}
