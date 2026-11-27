<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceRegister;
use App\Models\Enrolment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\Privacy\AccessLogger;
use App\Services\StudentAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $classes = StudentAccess::registerClasses($u);
        $class = $classes->firstWhere('id', (int) $r->query('class')) ?? $classes->first();
        $date = CarbonImmutable::parse($r->query('date', today()->toDateString()));
        $students = collect();
        $status = [];
        $register = null;
        if ($class) {
            AccessLogger::record($u, null, 'register.viewed');
            $ids = Enrolment::where('school_class_id', $class->id)->pluck('student_id');
            $students = Student::whereIn('id', $ids)->where('status', 'active')->orderBy('admission_no')->get();
            $register = AttendanceRegister::where('school_class_id', $class->id)->whereDate('date', $date)->first();
            if ($register) {
                $status = AttendanceRecord::where('attendance_register_id', $register->id)->pluck('status', 'student_id')->all();
            }
        }

        return view('staff.attendance', compact('classes', 'class', 'date', 'students', 'status', 'register'));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['class_id' => ['required', 'integer'], 'date' => ['required', 'date_format:Y-m-d'], 'statuses' => ['required', 'array', 'max:200'], 'statuses.*' => ['in:P,L,A,E']]);
        $class = SchoolClass::findOrFail($d['class_id']);
        AttendanceService::submit($r->user(), $class, CarbonImmutable::parse($d['date']), $d['statuses']);
        $c = collect($d['statuses'])->countBy();

        return redirect()->route('attendance.index', ['class' => $class->id, 'date' => $d['date']])
            ->with('status', 'Register submitted: '.($c['P'] ?? 0).' present, '.($c['L'] ?? 0).' late, '.(($c['A'] ?? 0) + ($c['E'] ?? 0)).' absent. Guardians are notified only where they agreed.');
    }
}
