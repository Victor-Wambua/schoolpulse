<?php

namespace App\Http\Controllers;

use App\Models\GuardianLink;
use App\Models\Message;
use App\Services\Ai\DraftService;
use App\Services\Privacy\AccessLogger;
use App\Services\StudentAccess;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function inbox(Request $r)
    {
        abort_unless($r->user()->isRole('teacher', 'head', 'deputy', 'case_manager'), 403);
        $visible = StudentAccess::visible($r->user())->pluck('students.id');
        $msgs = Message::with('student')->whereIn('student_id', $visible)->where('direction', 'in')->orderByDesc('id')->limit(50)->get();
        AccessLogger::record($r->user(), null, 'inbox.viewed');

        return view('staff.inbox', compact('msgs'));
    }

    public function reply(Request $r, Message $message)
    {
        abort_unless($r->user()->isRole('teacher', 'head', 'deputy', 'case_manager') && $message->direction === 'in' && StudentAccess::direct($r->user(), $message->student), 403);
        $d = $r->validate(['body' => ['required', 'string', 'min:5', 'max:2000']]);
        $link = GuardianLink::where('student_id', $message->student_id)->where('user_id', $message->guardian_user_id)->whereNotNull('verified_at')->firstOrFail();
        Message::create(['student_id' => $message->student_id, 'guardian_user_id' => $link->user_id, 'direction' => 'out', 'channel' => 'portal', 'kind' => 'message', 'body' => $d['body'], 'locale' => 'en', 'status' => 'sent', 'sent_at' => now(), 'created_by' => $r->user()->id, 'approved_by' => $r->user()->id]);
        AccessLogger::record($r->user(), $message->student, 'message.replied');

        return back()->with('status', 'Reply sent in the portal.');
    }

    /** Explicit approval of an unsent (possibly AI-assisted) draft. Blocked without guardian consent. */
    public function send(Request $r, Message $message)
    {
        abort_unless($message->created_by === $r->user()->id, 403);
        $m = DraftService::approveAndSend($r->user(), $message);

        return redirect()->route('today')->with($m->status === 'sent' ? 'status' : 'warning', $m->status === 'sent' ? 'Message sent (sandbox channel: stored in the message log, nothing leaves the system).' : 'Not sent: '.$m->blocked_reason);
    }
}
