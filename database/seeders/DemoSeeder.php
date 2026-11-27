<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AccessLog;
use App\Models\Assessment;
use App\Models\ClassTeacher;
use App\Models\DataRequest;
use App\Models\Enrolment;
use App\Models\GuardianLink;
use App\Models\Intervention;
use App\Models\InterventionAction;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentNote;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\Term;
use App\Models\User;
use App\Services\GradingScheme;
use App\Services\Privacy\Retention;
use App\Services\Rules\FlagService;
use App\Services\Rules\RuleConfigs;
use App\Services\Totp;
use App\Support\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * SYNTHETIC demonstration data only: a fictional school, invented first names with a last-name initial, no photos, no real children.
 * Deterministic (seeded RNG). Planted patterns exercise each rule; see docs/DEMO-DATA.md.
 */
class DemoSeeder extends Seeder
{
    private const FIRST = ['Amani', 'Imani', 'Baraka', 'Zawadi', 'Neema', 'Tumaini', 'Jabali', 'Pendo', 'Subira', 'Furaha', 'Kito', 'Lulu', 'Dalila', 'Fadhili', 'Nuru', 'Mosi', 'Asha', 'Bahati', 'Faraja', 'Jelani', 'Makena', 'Sudi', 'Tendai', 'Yaro', 'Zola', 'Ebo', 'Idi', 'Oki', 'Ula', 'Eshe', 'Dini', 'Haki', 'Kesi', 'Lemi', 'Maji', 'Pili', 'Riziki', 'Siku', 'Tuli', 'Vuli', 'Wazi', 'Aza', 'Bora', 'Dau', 'Fili', 'Hema', 'Jua', 'Kali', 'Lala', 'Moto', 'Nzuri', 'Pole', 'Rafiki', 'Sasa', 'Tamu', 'Upya', 'Wema', 'Ayana', 'Rehema', 'Sauti', 'Tau', 'Zuri', 'Kamau', 'Wanjiku', 'Achieng', 'Chebet', 'Kiprop', 'Mwende', 'Juma', 'Halima', 'Nyambura', 'Otieno', 'Karanja', 'Wambui', 'Kioko', 'Gathoni', 'Njeri', 'Sifa', 'Tunu', 'Uzuri', 'Vita', 'Zaidi', 'Amara', 'Bilal', 'Coco', 'Dumi', 'Efe', 'Femi', 'Gaya', 'Hodari'];

    private int $seed = 20260611;

    private function rnd(): float
    {
        $this->seed = ($this->seed * 1103515245 + 12345) & 0x7FFFFFFF;

        return $this->seed / 0x7FFFFFFF;
    }

    public function run(): void
    {
        if (config('schoolpulse.mode') === 'production') {
            throw new \RuntimeException('The demo seeder never runs in production mode.');
        }
        $pw = env('DEMO_PASSWORD') ?: 'demo-only-change-me-12';

        User::forceCreate(['school_id' => null, 'name' => 'Platform Admin (demo)', 'email' => 'platform@schoolpulse.test', 'password' => Hash::make($pw), 'role' => 'platform_admin'] + $this->mfa('platform@schoolpulse.test'));

        $this->kilele($pw);
        $this->savanna($pw);
        $this->command?->info('Seeded synthetic demonstration data (2 fictional schools).');
    }

    /** @return array<string,mixed> */
    private function mfa(string $email): array
    {
        return ['mfa_secret' => Totp::base32Encode(substr(hash('sha256', 'synthetic-demo:'.$email, true), 0, 20)), 'mfa_confirmed_at' => now()];
    }

    private function staff(int $school, string $name, string $email, string $role, string $pw): User
    {
        return User::forceCreate(['school_id' => $school, 'name' => $name, 'email' => $email, 'password' => Hash::make($pw), 'role' => $role] + ($role === 'guardian' ? [] : $this->mfa($email)));
    }

    /** @return list<CarbonImmutable> weekdays from $from to $to */
    private function weekdays(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            if (! $d->isWeekend()) {
                $out[] = $d;
            }
        }

        return $out;
    }

    private function kilele(string $pw): void
    {
        $school = School::create(['name' => 'Kilele Junior School', 'code' => 'kilele']);
        Tenant::run($school->id, function () use ($school, $pw) {
            $sid = $school->id;
            $today = CarbonImmutable::today();
            $last = $today->isWeekend() ? $today->previous(CarbonImmutable::FRIDAY) : $today;
            $t2start = $last->subWeeks(8)->startOfWeek();
            $t1end = $t2start->subWeeks(2)->endOfWeek()->subDays(2)->startOfDay();
            $t1start = $t1end->subWeeks(9)->startOfWeek();

            $year = AcademicYear::create(['name' => (string) $last->year.' (synthetic calendar)', 'current' => true]);
            $t1 = Term::create(['academic_year_id' => $year->id, 'name' => 'Term 1', 'seq' => 1, 'starts_on' => $t1start->toDateString(), 'ends_on' => $t1end->toDateString()]);
            $t2 = Term::create(['academic_year_id' => $year->id, 'name' => 'Term 2', 'seq' => 2, 'starts_on' => $t2start->toDateString(), 'ends_on' => $last->addWeeks(4)->toDateString()]);

            $subjects = [];
            foreach (['ENG' => 'English', 'KIS' => 'Kiswahili', 'MAT' => 'Mathematics', 'SCI' => 'Integrated Science', 'SOC' => 'Social Studies', 'ART' => 'Creative Arts'] as $c => $n) {
                $subjects[$c] = Subject::create(['code' => $c, 'name' => $n]);
            }

            $this->staff($sid, 'Mr B. Mutiso (admin, demo)', 'admin@kilele.test', 'school_admin', $pw);
            $this->staff($sid, 'Mrs L. Kamau (head, demo)', 'head@kilele.test', 'head', $pw);
            $this->staff($sid, 'Mr D. Wekesa (deputy, demo)', 'deputy@kilele.test', 'deputy', $pw);
            $counsellor = $this->staff($sid, 'Ms S. Abdi (counsellor, demo)', 'counsellor@kilele.test', 'case_manager', $pw);
            $this->staff($sid, 'Auditor (demo)', 'auditor@kilele.test', 'auditor', $pw);
            $teachers = [
                'G8E' => $this->staff($sid, 'Ms A. Mwangi (demo)', 'mwangi@kilele.test', 'teacher', $pw),
                'G8W' => $this->staff($sid, 'Mr J. Otieno (demo)', 'otieno@kilele.test', 'teacher', $pw),
                'G7E' => $this->staff($sid, 'Ms R. Chebet (demo)', 'chebet@kilele.test', 'teacher', $pw),
                'G9E' => $this->staff($sid, 'Mr P. Njoroge (demo)', 'njoroge@kilele.test', 'teacher', $pw),
            ];

            $classes = [];
            foreach ([['G8E', 8, 'East', 24], ['G8W', 8, 'West', 22], ['G7E', 7, 'East', 24], ['G9E', 9, 'East', 22]] as [$k, $g, $st, $size]) {
                $c = SchoolClass::create(['academic_year_id' => $year->id, 'grade' => $g, 'stream' => $st, 'name' => "Grade $g $st"]);
                $classes[$k] = ['model' => $c, 'size' => $size];
                ClassTeacher::create(['school_class_id' => $c->id, 'user_id' => $teachers[$k]->id]);
            }
            // Mr Otieno also teaches Mathematics in Grade 8 East (subject teacher there, class teacher elsewhere)
            SubjectAssignment::create(['school_class_id' => $classes['G8E']['model']->id, 'subject_id' => $subjects['MAT']->id, 'user_id' => $teachers['G8W']->id]);

            // students
            $names = self::FIRST;
            $ni = 0;
            $adm = 401;
            $students = [];
            foreach ($classes as $k => $c) {
                for ($i = 0; $i < $c['size']; $i++) {
                    $first = $names[$ni++ % count($names)];
                    $s = Student::create(['admission_no' => 'S-0'.($adm++), 'first_name' => $first, 'last_name' => chr(65 + ($ni * 7) % 26).'.']);
                    Enrolment::create(['student_id' => $s->id, 'school_class_id' => $c['model']->id, 'academic_year_id' => $year->id]);
                    $students[$k][] = $s;
                }
            }
            $E = $students['G8E'];
            [$absent, $decline, $missed, $lowatt, $sciLow] = [$E[3], $E[7], $E[11], $E[15], $E[19]];
            $shift = $students['G8W'][5];

            // attendance (bulk)
            $ability = [];
            foreach ($students as $list) {
                foreach ($list as $s) {
                    $ability[$s->id] = 46 + $this->rnd() * 36;
                }
            }
            $registers = [];
            foreach ([[$t1, $t1start, $t1end], [$t2, $t2start, $last]] as [$term, $from, $to]) {
                foreach ($classes as $k => $c) {
                    $days = $this->weekdays($from, $to);
                    foreach ($days as $di => $day) {
                        $rid = DB::table('attendance_registers')->insertGetId(['school_id' => $sid, 'school_class_id' => $c['model']->id, 'term_id' => $term->id, 'date' => $day->toDateString(), 'taken_by' => $teachers[$k]->id, 'submitted_at' => $day->setTime(8, 5), 'created_at' => now(), 'updated_at' => now()]);
                        $rows = [];
                        foreach ($students[$k] as $s) {
                            $r = $this->rnd();
                            $st = $r < .012 ? 'A' : ($r < .03 ? 'E' : ($r < .07 ? 'L' : 'P'));
                            $fromEnd = count($days) - 1 - $di;
                            if ($term->id === $t2->id) {
                                if ($s->id === $absent->id && in_array($fromEnd, [1, 3, 4, 7], true)) {
                                    $st = 'A';
                                }
                                if ($s->id === $lowatt->id && $di % 5 === 2) {
                                    $st = 'A';
                                }
                            }
                            $rows[] = ['school_id' => $sid, 'attendance_register_id' => $rid, 'student_id' => $s->id, 'status' => $st, 'date' => $day->toDateString()];
                        }
                        DB::table('attendance_records')->insert($rows);
                    }
                }
            }

            // assessments and marks (bulk)
            $subjOff = ['ENG' => 3, 'KIS' => 6, 'MAT' => -6, 'SCI' => -2, 'SOC' => 2, 'ART' => 7];
            $plan = [
                [$t1, 1, ['ENG' => 30, 'KIS' => 30, 'MAT' => 40, 'SCI' => 50, 'SOC' => 20, 'ART' => 30]],
                [$t1, 6, ['ENG' => 30, 'KIS' => 30, 'MAT' => 40, 'SCI' => 50, 'SOC' => 20, 'ART' => 30]],
                [$t2, 2, ['MAT' => 40, 'ENG' => 30, 'SCI' => 50, 'KIS' => 30]],
                [$t2, 4, ['MAT' => 40, 'SOC' => 20, 'ENG' => 30, 'SCI' => 50]],
                [$t2, 6, ['MAT' => 40, 'KIS' => 30, 'ART' => 30, 'SCI' => 50]],
                [$t2, 7, ['MAT' => 40, 'ENG' => 30, 'SOC' => 20]],
            ];
            foreach ($classes as $k => $c) {
                $mathIdx = 0;
                foreach ($plan as $pi => [$term, $week, $items]) {
                    $date = $term->starts_on->copy()->addWeeks($week - 1)->addDays(2);
                    foreach ($items as $code => $max) {
                        $isT2 = $term->id === $t2->id;
                        $aid = DB::table('assessments')->insertGetId(['school_id' => $sid, 'term_id' => $term->id, 'school_class_id' => $c['model']->id, 'subject_id' => $subjects[$code]->id,
                            'name' => $subjects[$code]->name.($isT2 ? ' CAT '.($pi - 1) : ' test '.($pi + 1)), 'max_score' => $max, 'held_on' => $date->toDateString(), 'created_by' => $teachers[$k]->id,
                            'submitted_at' => $date->copy()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
                        if ($code === 'MAT' && $isT2) {
                            $mathIdx++;
                        }
                        $rows = [];
                        foreach ($students[$k] as $s) {
                            $status = 'scored';
                            $score = null;
                            $p = $ability[$s->id] + $subjOff[$code] + ($this->rnd() - .5) * 16;
                            if ($isT2) {
                                if ($s->id === $decline->id && $code === 'MAT') {
                                    $p = [64, 51, 38, 30][$mathIdx - 1] ?? 40;
                                    $p += 0; // planted: Mathematics falling through the term
                                }
                                if ($s->id === $sciLow->id && $code === 'SCI') {
                                    $p = [58, 31, 28][min(2, max(0, (int) floor(($week - 2) / 2)))];
                                }
                                if ($s->id === $shift->id) {
                                    $p -= 17;
                                }
                                if ($s->id === $missed->id && in_array($code, ['SOC', 'ENG', 'KIS'], true) && $week >= 4) {
                                    $status = 'absent';
                                }
                            } else {
                                if ($s->id === $decline->id && $code === 'MAT') {
                                    $p = 70 + ($this->rnd() - .5) * 4;
                                }
                                if ($s->id === $sciLow->id && $code === 'SCI') {
                                    $p = 62 + ($this->rnd() - .5) * 4;
                                }
                            }
                            if ($status === 'scored') {
                                if ($this->rnd() < .008) {
                                    $status = 'excused';
                                } else {
                                    $score = round(max(0, min(100, $p)) / 100 * $max * 2) / 2;
                                }
                            }
                            $rows[] = ['school_id' => $sid, 'assessment_id' => $aid, 'student_id' => $s->id, 'score' => $score, 'status' => $status, 'created_at' => now(), 'updated_at' => now()];
                        }
                        DB::table('marks')->insert($rows);
                    }
                }
            }

            // guardians (verified links, with different consents)
            $g1 = $this->staff($sid, 'Guardian One (demo)', 'guardian1@kilele.test', 'guardian', $pw);
            $g2 = $this->staff($sid, 'Guardian Two (demo)', 'guardian2@kilele.test', 'guardian', $pw);
            $g3 = $this->staff($sid, 'Guardian Three (demo)', 'guardian3@kilele.test', 'guardian', $pw);
            $link = fn ($g, $s, $o) => GuardianLink::create(['user_id' => $g->id, 'student_id' => $s->id, 'relationship' => 'guardian', 'verified_at' => now(), 'verified_by' => 1] + $o);
            $link($g1, $E[1], ['consent_notify' => true, 'consent_results' => true, 'consent_plan' => false]);
            $link($g1, $students['G7E'][0], ['consent_notify' => true, 'consent_results' => true, 'consent_plan' => false]);
            $link($g2, $E[2], ['consent_notify' => false, 'consent_results' => true, 'consent_plan' => false]);
            $link($g3, $absent, ['consent_notify' => true, 'consent_results' => true, 'consent_plan' => true]);

            // rules, scheme, retention (all example / unapproved)
            RuleConfigs::ensureDefaults();
            GradingScheme::current();
            Retention::ensureDefaults();
            FlagService::syncSchool($last);

            // interventions, notes, access log, request (synthetic)
            $mw = $teachers['G8E'];
            $i1 = Intervention::create(['student_id' => $lowatt->id, 'title' => 'Attendance check-in', 'goal' => 'Understand what is getting in the way of attending and agree a plan with the family.', 'owner_id' => $mw->id, 'opened_by' => $mw->id, 'review_on' => $last->subDays(3)->toDateString()]);
            InterventionAction::create(['intervention_id' => $i1->id, 'user_id' => $mw->id, 'body' => 'Case opened. Spoke with learner after class; will call guardian this week.']);
            $i2 = Intervention::create(['student_id' => $absent->id, 'title' => 'Support after repeated absences', 'goal' => 'Re-establish regular attendance and catch up on missed lessons.', 'owner_id' => $counsellor->id, 'opened_by' => $counsellor->id, 'review_on' => $last->addDays(10)->toDateString(), 'share_with_guardian' => true]);
            InterventionAction::create(['intervention_id' => $i2->id, 'user_id' => $counsellor->id, 'body' => 'Case opened after the register rule suggested a review.']);
            $other = $students['G8W'][9];
            $i3 = Intervention::create(['student_id' => $other->id, 'title' => 'Maths catch-up group', 'goal' => 'Short weekly catch-up sessions for Mathematics.', 'owner_id' => $teachers['G8W']->id, 'opened_by' => $teachers['G8W']->id, 'review_on' => $last->subWeeks(2)->toDateString(), 'status' => 'closed', 'outcome' => 'improved', 'closure_reason' => 'Recent results are back at the expected level and the learner reports feeling confident.', 'closed_at' => now()->subWeek()]);
            InterventionAction::create(['intervention_id' => $i3->id, 'user_id' => $teachers['G8W']->id, 'body' => 'Case closed (Improved): results back at expected level.']);
            StudentNote::create(['student_id' => $absent->id, 'author_id' => $counsellor->id, 'kind' => 'safeguarding', 'body' => 'SYNTHETIC restricted note: example of sensitive counselling content, stored encrypted.', 'restricted' => true]);
            StudentNote::create(['student_id' => $decline->id, 'author_id' => $mw->id, 'kind' => 'observation', 'body' => 'Seems to be finding the fractions topic hard; offered extra practice.', 'restricted' => false]);
            AccessLog::create(['school_id' => $sid, 'user_id' => $teachers['G7E']->id, 'user_role' => 'teacher', 'student_id' => $decline->id, 'action' => 'student.denied', 'denied' => true, 'unusual' => true]);
            DataRequest::create(['student_id' => $E[1]->id, 'requested_by' => $g1->id, 'type' => 'export']);

        });
    }

    private function savanna(string $pw): void
    {
        $school = School::create(['name' => 'Savanna Ridge Demo School', 'code' => 'savanna']);
        Tenant::run($school->id, function () use ($school, $pw) {
            $sid = $school->id;
            $last = CarbonImmutable::today()->isWeekend() ? CarbonImmutable::today()->previous(CarbonImmutable::FRIDAY) : CarbonImmutable::today();
            $year = AcademicYear::create(['name' => (string) $last->year.' (synthetic calendar)', 'current' => true]);
            $t = Term::create(['academic_year_id' => $year->id, 'name' => 'Term 1', 'seq' => 1, 'starts_on' => $last->subWeeks(5)->startOfWeek()->toDateString(), 'ends_on' => $last->addWeeks(6)->toDateString()]);
            $c = SchoolClass::create(['academic_year_id' => $year->id, 'grade' => 6, 'stream' => 'North', 'name' => 'Grade 6 North']);
            $this->staff($sid, 'Savanna Head (demo)', 'head@savanna.test', 'head', $pw);
            $this->staff($sid, 'Savanna Admin (demo)', 'admin@savanna.test', 'school_admin', $pw);
            $tt = $this->staff($sid, 'Savanna Teacher (demo)', 'teacher@savanna.test', 'teacher', $pw);
            ClassTeacher::create(['school_class_id' => $c->id, 'user_id' => $tt->id]);
            foreach (['Oki', 'Ula', 'Eshe', 'Dini', 'Haki', 'Kesi'] as $i => $n) {
                $s = Student::create(['admission_no' => 'R-0'.(100 + $i), 'first_name' => $n, 'last_name' => chr(75 + $i).'.']);
                Enrolment::create(['student_id' => $s->id, 'school_class_id' => $c->id, 'academic_year_id' => $year->id]);
            }
            RuleConfigs::ensureDefaults();
            GradingScheme::current();
            Retention::ensureDefaults();
        });
    }
}
