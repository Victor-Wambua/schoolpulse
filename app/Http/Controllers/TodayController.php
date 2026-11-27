<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRegister;
use App\Models\Assessment;
use App\Models\Flag;
use App\Models\Intervention;
use App\Models\Message;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class TodayController extends Controller
{
    public function __invoke(Request $r)
    {
        $u = $r->user();
        $classes = StudentAccess::registerClasses($u);
        $done = AttendanceRegister::whereIn('school_class_id', $classes->pluck('id'))->whereDate('date', today())->whereNotNull('submitted_at')->pluck('school_class_id')->all();
        $visible = StudentAccess::visible($u)->pluck('students.id');

        return view('staff.today', [
            'classes' => $classes, 'done' => $done,
            'pending' => StudentAccess::assessmentsFor($u)->whereNull('submitted_at')->with(['subject', 'schoolClass'])->get(),
            'flagCount' => Flag::whereIn('student_id', $visible)->where('status', 'open')->count(),
            'cases' => Intervention::where('owner_id', $u->id)->where('status', 'open')->orderBy('review_on')->get(),
            'drafts' => Message::where('created_by', $u->id)->where('status', 'draft')->get(),
            'notes' => $u->unreadNotifications()->limit(10)->get(),
            'weekend' => now()->isWeekend(),
        ]);
    }
}
