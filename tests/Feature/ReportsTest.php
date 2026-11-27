<?php

use App\Models\AccessLog;
use App\Models\Enrolment;
use App\Models\Mark;
use App\Models\ReportRun;
use App\Models\Student;
use App\Models\Subject;
use App\Services\GradingScheme;
use App\Services\Reports\ReportBuilder;
use Tests\Support\World;

beforeEach(function () {
    $this->w = World::make();
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        // class of 3 in Grade 8 East + 4 more learners so the class passes the minimum cell size (5)
        foreach (range(6, 9) as $i) {
            $s = Student::create(['admission_no' => "SA$i", 'first_name' => "Extra$i", 'last_name' => 'Z.']);
            Enrolment::create(['student_id' => $s->id, 'school_class_id' => $w->a('c1')->id, 'academic_year_id' => $w->a('year')->id]);
            $w->x['a']['s'.$i] = $s;
        }
        $ids = [1, 2, 3, 6, 7];
        World::assessment($x, 'T1 Maths', $w->a('mat'), $w->a('c1'), $w->a('t1'), '2026-02-10', 100, array_combine(array_map(fn ($i) => $w->x['a']['s'.$i]->id, $ids), [80, 60, 40, 20, 90]));
        World::assessment($x, 'T2 Maths', $w->a('mat'), $w->a('c1'), $w->a('t2'), '2026-06-01', 100, array_combine(array_map(fn ($i) => $w->x['a']['s'.$i]->id, $ids), [90, 70, 50, 30, 100]));
    });
});

function rb($w, string $who, string $type, array $p, bool $log = true)
{
    return $w->in('a', fn () => ReportBuilder::build($w->a($who), $type, $p, $log));
}

function rep($t, $who, array $q, $w)
{
    return $t->as($w->a($who))->get('/reports/run?'.http_build_query($q));
}

it('class report: hand-computed class mean and band counts (T2 mean = (90+70+50+30+100)/5 = 68)', function () {
    $w = $this->w;
    $r = rb($w, 'head', 'class', ['class_id' => $w->a('c1')->id, 'term_id' => $w->a('t2')->id]);
    $row = $r['rows'][0];
    // columns: Subject, Assessments, Learners with results, Class mean %, then bands (Band 4, Band 3, Band 2, Band 1)
    expect($row[0])->toBe('Mathematics')->and($row[1])->toBe(1)->and($row[2])->toBe(5)->and($row[3])->toBe(68.0)
        ->and(array_slice($row, 4))->toBe([2, 2, 1, 0]); // 90,100 -> Band 4; 70,50 -> Band 3; 30 -> Band 2
});

it('subject report compares with the previous term (T1 mean 58 -> T2 68, change 10)', function () {
    $w = $this->w;
    $r = rb($w, 'head', 'subject', ['subject_id' => $w->a('mat')->id, 'term_id' => $w->a('t2')->id]);
    expect($r['rows'][0])->toBe(['Grade 8 East', 5, 68.0, 58.0, 10.0]);
});

it('cohort report aggregates by grade', function () {
    $w = $this->w;
    $r = rb($w, 'head', 'cohort', ['term_id' => $w->a('t2')->id]);
    expect($r['rows'][0][0])->toBe('Grade 8')->and($r['rows'][0][1])->toBe(5)->and($r['rows'][0][2])->toBe(68.0);
});

it('hides group results below the minimum cell size instead of showing small groups', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', fn () => World::assessment($x, 'W maths', $w->a('mat'), $w->a('c2'), $w->a('t2'), '2026-06-02', 100, [$w->a('s4')->id => 12, $w->a('s5')->id => 88]));
    $r = rb($w, 'head', 'class', ['class_id' => $w->a('c2')->id, 'term_id' => $w->a('t2')->id]);
    expect($r['rows'][0][3])->toBe('n<5')->and(array_slice($r['rows'][0], 4))->toBe(['-', '-', '-', '-']);
});

it('student report shows trends and the band, never a rank, and omits subjects a teacher does not teach', function () {
    $w = $this->w;
    $r = rb($w, 'teacher', 'student', ['student' => $w->a('s1')->public_id, 'term_id' => $w->a('t2')->id, 'purpose' => 'Term review meeting']);
    expect($r['rows'][0])->toBe(['Mathematics', 80.0, 1, 90.0, 1, 'Band 4']);
    expect(json_encode([$r['columns'], $r['rows']]))->not->toContain('rank');
    $r2 = rb($w, 'subject', 'student', ['student' => $w->a('s1')->public_id, 'term_id' => $w->a('t2')->id, 'purpose' => 'Maths review']);
    expect($r2['rows'][0][0])->toBe('Mathematics');
});

it('learner-level reports require a purpose, are access-logged and run-logged', function () {
    $w = $this->w;
    rep($this, 'teacher', ['type' => 'student', 'student' => $w->a('s1')->public_id], $w)->assertSessionHasErrors('purpose');
    rep($this, 'teacher', ['type' => 'student', 'student' => $w->a('s1')->public_id, 'purpose' => 'Guardian meeting'], $w)->assertOk();
    $l = $w->in('a', fn () => AccessLog::where('action', 'report.student')->first());
    expect($l->reason)->toBe('Guardian meeting')->and($l->student_id)->toBe($w->a('s1')->id);
    expect($w->in('a', fn () => ReportRun::where('type', 'student')->count()))->toBe(1);
    rep($this, 'head', ['type' => 'intervention'], $w)->assertSessionHasErrors('purpose');
});

it('reports are reproducible: identical checksum on re-run, changed after the data changes', function () {
    $w = $this->w;
    $p = ['class_id' => $w->a('c1')->id, 'term_id' => $w->a('t2')->id];
    $a = rb($w, 'head', 'class', $p, false);
    $this->travel(3)->days();
    $b = rb($w, 'head', 'class', $p, false);
    expect($a['stamp']['checksum'])->toBe($b['stamp']['checksum'])->and($a['stamp']['generated_at'])->not->toBe($b['stamp']['generated_at']);
    $w->in('a', fn () => Mark::where('student_id', $w->a('s1')->id)->whereHas('assessment', fn ($q) => $q->where('name', 'T2 Maths'))->update(['score' => 91]));
    $c = rb($w, 'head', 'class', $p, false);
    expect($c['stamp']['checksum'])->not->toBe($a['stamp']['checksum']);
});

it('the stamp records the grading scheme version and rule versions; changing the scheme changes the checksum', function () {
    $w = $this->w;
    $p = ['class_id' => $w->a('c1')->id, 'term_id' => $w->a('t2')->id];
    $a = rb($w, 'head', 'class', $p, false);
    expect($a['stamp']['grading_scheme'])->toContain('EXAMPLE scheme, not official')->and($a['stamp']['rule_versions'])->toHaveKey('R1');
    $w->in('a', fn () => GradingScheme::update($w->a('head'), 'School scheme', [['label' => 'High', 'min' => 60, 'weight' => 2], ['label' => 'Low', 'min' => 0, 'weight' => 1]]));
    $b = rb($w, 'head', 'class', $p, false);
    expect($b['stamp']['checksum'])->not->toBe($a['stamp']['checksum'])->and($b['stamp']['grading_scheme'])->toContain('v2')->and($b['stamp']['grading_scheme'])->not->toContain('EXAMPLE')
        ->and($b['columns'])->toContain('Learners in High');
});

it('CSV export carries the stamp, neutralises formulas and is access controlled', function () {
    $w = $this->w;
    $w->in('a', fn () => Subject::create(['code' => 'EVIL', 'name' => '=cmd|calc']));
    $x = $w->x['a'];
    $w->in('a', fn () => World::assessment($x, 'Evil', Subject::where('code', 'EVIL')->first(), $w->a('c1'), $w->a('t2'), '2026-06-03', 10, [$w->a('s1')->id => 5]));
    $r = rep($this, 'head', ['type' => 'class', 'class_id' => $w->a('c1')->id, 'term_id' => $w->a('t2')->id, 'format' => 'csv'], $w)->assertOk();
    $csv = $r->getContent();
    expect($csv)->toContain('# Checksum (sha256')->toContain("\"'=cmd|calc\"")->not->toContain(',"=cmd');
    $r->assertHeader('Content-Disposition', 'attachment; filename="schoolpulse-class-report.csv"');
    rep($this, 'teacher2', ['type' => 'class', 'class_id' => $w->a('c1')->id, 'format' => 'csv'], $w)->assertForbidden();
    rep($this, 'teacher', ['type' => 'cohort'], $w)->assertForbidden();
    rep($this, 'guardian', ['type' => 'class', 'class_id' => $w->a('c1')->id], $w)->assertForbidden();
    rep($this, 'counsellor', ['type' => 'class', 'class_id' => $w->a('c1')->id], $w)->assertForbidden();
    rep($this, 'auditor', ['type' => 'student', 'student' => $w->a('s1')->public_id, 'purpose' => 'audit review'], $w)->assertForbidden(); // auditors see aggregates only
});

it('attendance report: class totals with exact counts', function () {
    $w = $this->w;
    $x = $w->x['a'];
    $w->in('a', function () use ($w, $x) {
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s1'), ['P', 'P', 'L', 'A', 'E']);
        World::attendance($x, $w->a('c1'), $w->a('t2'), $w->a('s2'), ['P', 'P', 'P', 'P', 'A']);
    });
    $r = rb($w, 'head', 'attendance', ['term_id' => $w->a('t2')->id], false);
    // Grade 8 East: 7 learners enrolled, 10 learner-days; P=6 L=1 A=2 E=1; (6+1)/10 = 70%
    expect($r['rows'][0])->toBe(['Grade 8 East', 7, 10, 6, 1, 2, 1, 70.0]);
});

it('every report renders with the reproducibility stamp and the synthetic-data label', function () {
    $w = $this->w;
    rep($this, 'head', ['type' => 'attendance'], $w)->assertOk()->assertSee('Reproducibility stamp')->assertSee('sha256')->assertSee('Synthetic demonstration data');
});
