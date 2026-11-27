<?php

namespace App\Services\Privacy;

use App\Models\AccessLog;
use App\Models\AttendanceRecord;
use App\Models\Assessment;
use App\Models\Message;
use App\Models\Student;

/** Machine-readable copy of one learner's data for a guardian/DPO request. Restricted safeguarding notes are counted, not included; the DPO decides on release. */
final class StudentExport
{
    /** @return array<string,mixed> */
    public static function build(Student $s): array
    {
        $assess = Assessment::with('subject')->get()->keyBy('id');

        return [
            'generated_at' => now()->toIso8601String(),
            'data_origin' => $s->data_origin,
            'learner' => ['admission_no' => $s->admission_no, 'upi_ref' => $s->upi_ref, 'first_name' => $s->first_name, 'last_name' => $s->last_name, 'status' => $s->status],
            'enrolments' => $s->enrolments()->with('schoolClass')->get()->map(fn ($e) => $e->schoolClass->name)->all(),
            'attendance' => AttendanceRecord::where('student_id', $s->id)->orderBy('date')->get()->map(fn ($r) => ['date' => $r->date->toDateString(), 'status' => $r->status])->all(),
            'marks' => $s->marks()->get()->map(fn ($m) => isset($assess[$m->assessment_id]) ? ['assessment' => $assess[$m->assessment_id]->name, 'subject' => $assess[$m->assessment_id]->subject->name, 'max' => $assess[$m->assessment_id]->max_score, 'score' => $m->score, 'status' => $m->status] : null)->filter()->values()->all(),
            'flags' => $s->flags()->get()->map(fn ($f) => ['rule' => $f->rule_key, 'rule_version' => $f->rule_version, 'status' => $f->status, 'data_points' => $f->data_points, 'computed_at' => $f->computed_at->toIso8601String(), 'dismissed_reason' => $f->dismissed_reason])->all(),
            'interventions' => $s->interventions()->with('actions')->get()->map(fn ($i) => ['title' => $i->title, 'goal' => $i->goal, 'status' => $i->status, 'outcome' => $i->outcome, 'closure_reason' => $i->closure_reason, 'actions' => $i->actions->map(fn ($a) => ['kind' => $a->kind, 'body' => $a->body, 'at' => $a->created_at->toDateString()])->all()])->all(),
            'notes' => $s->notes()->where('restricted', false)->get()->map(fn ($n) => ['kind' => $n->kind, 'body' => $n->body, 'at' => $n->created_at->toDateString()])->all(),
            'restricted_notes_withheld_count' => $s->notes()->where('restricted', true)->count(),
            'messages' => Message::where('student_id', $s->id)->orderBy('id')->get()->map(fn ($m) => ['direction' => $m->direction, 'channel' => $m->channel, 'status' => $m->status, 'body' => $m->body, 'at' => $m->created_at->toIso8601String()])->all(),
            'access_log' => AccessLog::where('student_id', $s->id)->orderBy('id')->get()->map(fn ($l) => ['at' => $l->created_at->toIso8601String(), 'role' => $l->user_role, 'action' => $l->action, 'break_glass' => $l->break_glass])->all(),
        ];
    }
}
