<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Enrolment;
use App\Models\Flag;
use App\Models\Intervention;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\Privacy\AccessLogger;
use App\Services\Reports\ReportBuilder;
use App\Services\SchoolContext;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        $u = $r->user();
        $term = SchoolContext::term();
        abort_if($term === null, 404);
        $prev = SchoolContext::previousTerm($term);
        $between = [$term->starts_on->toDateString(), $term->ends_on->toDateString()];
        $att = AttendanceRecord::whereBetween('date', $between)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $tot = (int) $att->sum();
        $weekly = [];
        foreach (AttendanceRecord::whereBetween('date', $between)->get(['date', 'status']) as $rec) {
            $w = $rec->date->copy()->startOfWeek()->toDateString();
            $weekly[$w] ??= [0, 0];
            $weekly[$w][1]++;
            if (in_array($rec->status, ['P', 'L'], true)) {
                $weekly[$w][0]++;
            }
        }
        ksort($weekly);
        $weekly = array_map(fn ($x) => round($x[0] / $x[1] * 100, 1), $weekly);
        $subjectAvg = [];
        foreach (Subject::orderBy('name')->get() as $s) {
            $f = function (?int $tid) use ($s) {
                if (! $tid) {
                    return null;
                }
                $as = Assessment::where('subject_id', $s->id)->where('term_id', $tid)->whereNotNull('submitted_at')->get()->keyBy('id');
                $ms = Mark::whereIn('assessment_id', $as->keys())->where('status', 'scored')->get();

                return $ms->count() ? round($ms->avg(fn ($m) => $m->score / $as[$m->assessment_id]->max_score * 100), 1) : null;
            };
            $subjectAvg[$s->name] = [$f($term->id), $f($prev?->id)];
        }
        $classes = [];
        foreach (SchoolClass::orderBy('grade')->orderBy('name')->get() as $c) {
            $ids = Enrolment::where('school_class_id', $c->id)->pluck('student_id');
            $a = AttendanceRecord::whereIn('student_id', $ids)->whereBetween('date', $between)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
            $t = (int) $a->sum();
            $classes[] = ['name' => $c->name, 'learners' => $ids->count(), 'rate' => $t ? round((($a['P'] ?? 0) + ($a['L'] ?? 0)) / $t * 100, 1) : null, 'flags' => Flag::whereIn('student_id', $ids)->where('status', 'open')->count()];
        }
        AccessLogger::record($u, null, 'dashboard.viewed');
        $tab = in_array($r->query('tab'), ['school', 'classes', 'subjects', 'cohorts'], true) ? $r->query('tab') : 'school';
        $cohort = $tab === 'cohorts' ? ReportBuilder::build($u, 'cohort', [], false) : null;

        return view('staff.dashboard', [
            'term' => $term, 'prev' => $prev, 'rate' => $tot ? round((($att['P'] ?? 0) + ($att['L'] ?? 0)) / $tot * 100, 1) : null,
            'submitted' => Assessment::where('term_id', $term->id)->whereNotNull('submitted_at')->count(), 'planned' => Assessment::where('term_id', $term->id)->count(),
            'flagCount' => Flag::where('status', 'open')->count(), 'open' => Intervention::where('status', 'open')->count(), 'overdue' => Intervention::where('status', 'open')->where('review_on', '<', today())->count(),
            'weekly' => $weekly, 'subjectAvg' => $subjectAvg, 'classes' => $classes, 'tab' => $tab, 'cohort' => $cohort,
        ]);
    }
}
