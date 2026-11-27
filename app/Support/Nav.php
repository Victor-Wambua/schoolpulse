<?php

namespace App\Support;

use App\Models\User;

final class Nav
{
    /** @return list<array{0:string,1:string,2:string,3:string}> [route, label, icon, active-pattern] */
    public static function items(User $u): array
    {
        return match ($u->role) {
            'teacher' => [['today', 'Today', 'today', 'today'], ['attendance.index', 'Attendance', 'att', 'attendance*'], ['marks.index', 'Marks', 'marks', 'marks*'], ['review.index', 'To review', 'review', 'review*'], ['cases.index', 'Cases', 'cases', 'cases*']],
            'head', 'deputy' => [['dashboard', 'Dashboard', 'dash', 'dashboard'], ['review.index', 'To review', 'review', 'review*'], ['cases.index', 'Cases', 'cases', 'cases*'], ['reports.index', 'Reports', 'rep', 'reports*'], ['import.index', 'Import', 'imp', 'import*'], ['rules.index', 'Rules', 'rule', 'rules*'], ['setup.index', 'Setup', 'setup', 'setup*']],
            'case_manager' => [['review.index', 'To review', 'review', 'review*'], ['cases.index', 'Cases', 'cases', 'cases*'], ['students.index', 'Learners', 'user', 'students*'], ['reports.index', 'Reports', 'rep', 'reports*']],
            'guardian' => [['guardian.home', 'Home', 'home', 'home'], ['guardian.progress', 'Progress', 'marks', 'progress'], ['guardian.plan', 'Support plan', 'cases', 'plan'], ['guardian.messages', 'Messages', 'msg', 'messages*'], ['guardian.permissions', 'Permissions', 'lock', 'permissions*']],
            'school_admin' => [['privacy.log', 'Access log', 'log', 'privacy*'], ['requests.index', 'Data requests', 'rep', 'requests*'], ['retention.index', 'Retention', 'clock', 'retention*'], ['users.index', 'Users & roles', 'user', 'users*'], ['setup.index', 'Setup', 'setup', 'setup*']],
            'auditor' => [['privacy.log', 'Access log', 'log', 'privacy*'], ['reports.index', 'Reports', 'rep', 'reports*']],
            'platform_admin' => [['platform.schools', 'Schools', 'setup', 'platform*']],
            default => [],
        };
    }

    public static function home(User $u): string
    {
        return match ($u->role) {
            'teacher' => route('today'), 'head', 'deputy' => route('dashboard'), 'case_manager' => route('review.index'),
            'guardian' => route('guardian.home'), 'school_admin', 'auditor' => route('privacy.log'), 'platform_admin' => route('platform.schools'),
            default => route('login'),
        };
    }

    public const ICONS = [
        'today' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>', 'att' => '<path d="M5 12l4 4 10-10"/><rect x="3" y="3" width="18" height="18" rx="3"/>',
        'marks' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/>', 'review' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'cases' => '<path d="M4 6h16M4 12h16M4 18h10"/>', 'dash' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', 'rep' => '<path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/>',
        'imp' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>', 'rule' => '<path d="M4 7h16M4 12h10M4 17h6"/><circle cx="18" cy="15" r="3"/>',
        'setup' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>', 'home' => '<path d="M3 11l9-8 9 8v9H3z"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 'msg' => '<path d="M4 5h16v11H9l-5 4z"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'log' => '<path d="M5 4h14v16H5zM9 9h6M9 13h6M9 17h3"/>', 'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
}
