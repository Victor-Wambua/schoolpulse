<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MarksController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TodayController;
use App\Support\Nav;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
});

Route::middleware(['auth', 'tenant', 'session.policy'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::post('/password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/mfa', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/mfa', [MfaController::class, 'verify'])->middleware('throttle:mfa')->name('mfa.verify');
    Route::get('/mfa/setup', [MfaController::class, 'setup'])->name('mfa.setup');
    Route::post('/mfa/setup', [MfaController::class, 'confirm'])->middleware('throttle:mfa')->name('mfa.confirm');

    Route::middleware('mfa')->group(function () {
        Route::get('/', fn () => redirect(Nav::home(auth()->user())))->name('home');
        Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

        // Teaching staff
        Route::middleware('role:teacher,head,deputy,case_manager')->group(function () {
            Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
            Route::post('/flags/{flag}/dismiss', [ReviewController::class, 'dismiss'])->name('flags.dismiss');
            Route::post('/flags/{flag}/case', [ReviewController::class, 'startCase'])->name('flags.case');
            Route::get('/students', [StudentController::class, 'index'])->name('students.index');
            Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
            Route::post('/students/{student}/break-glass', [StudentController::class, 'breakGlass'])->name('students.break_glass');
            Route::post('/students/{student}/notes', [StudentController::class, 'note'])->name('students.note');
            Route::post('/students/{student}/cases', [CaseController::class, 'store'])->name('students.case');
            Route::post('/students/{student}/drafts', [StudentController::class, 'draft'])->name('students.draft');
            Route::post('/students/{student}/documents', [StudentController::class, 'upload'])->middleware('throttle:uploads')->name('students.upload');
            Route::get('/documents/{document}', [StudentController::class, 'download'])->name('documents.download');
            Route::get('/drafts/{draft}', [StudentController::class, 'showDraft'])->name('drafts.show');
            Route::post('/drafts/{draft}/accept', [StudentController::class, 'acceptDraft'])->name('drafts.accept');
            Route::post('/drafts/{draft}/discard', [StudentController::class, 'discardDraft'])->name('drafts.discard');
            Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
            Route::get('/cases/{intervention}', [CaseController::class, 'show'])->name('cases.show');
            Route::post('/cases/{intervention}/actions', [CaseController::class, 'action'])->name('cases.action');
            Route::patch('/cases/{intervention}', [CaseController::class, 'update'])->name('cases.update');
            Route::post('/cases/{intervention}/close', [CaseController::class, 'close'])->name('cases.close');
            Route::get('/inbox', [MessageController::class, 'inbox'])->name('inbox');
            Route::post('/inbox/{message}/reply', [MessageController::class, 'reply'])->name('messages.reply');
            Route::post('/messages/{message}/send', [MessageController::class, 'send'])->name('messages.send');
        });
        Route::middleware('role:teacher,head,deputy')->group(function () {
            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
            Route::get('/marks', [MarksController::class, 'index'])->name('marks.index');
            Route::post('/marks', [MarksController::class, 'store'])->name('marks.store');
            Route::get('/marks/{assessment}', [MarksController::class, 'show'])->name('marks.show');
            Route::post('/marks/{assessment}', [MarksController::class, 'save'])->name('marks.save');
        });
        Route::get('/today', TodayController::class)->middleware('role:teacher,head,deputy')->name('today');

        // Leaders
        Route::middleware('role:head,deputy')->group(function () {
            Route::get('/dashboard', DashboardController::class)->name('dashboard');
            Route::get('/rules', [RuleController::class, 'index'])->name('rules.index');
            Route::post('/rules', [RuleController::class, 'update'])->name('rules.update');
        });

        // Reports
        Route::middleware('role:teacher,head,deputy,case_manager,auditor')->group(function () {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/run', [ReportController::class, 'run'])->middleware('throttle:exports')->name('reports.run');
            Route::get('/reports/student/{student}', [ReportController::class, 'student'])->name('reports.student');
        });

        // School setup / import (leaders and school admin)
        Route::middleware('role:head,deputy,school_admin')->group(function () {
            Route::get('/setup', [SetupController::class, 'index'])->name('setup.index');
            Route::post('/setup/year', [SetupController::class, 'year'])->name('setup.year');
            Route::post('/setup/term', [SetupController::class, 'term'])->name('setup.term');
            Route::post('/setup/class', [SetupController::class, 'schoolClass'])->name('setup.class');
            Route::post('/setup/subject', [SetupController::class, 'subject'])->name('setup.subject');
            Route::post('/setup/class-teacher', [SetupController::class, 'classTeacher'])->name('setup.class_teacher');
            Route::post('/setup/subject-assignment', [SetupController::class, 'subjectAssignment'])->name('setup.subject_assignment');
            Route::post('/setup/grading', [SetupController::class, 'grading'])->name('setup.grading');
            Route::post('/setup/student', [SetupController::class, 'student'])->name('setup.student');
            Route::post('/setup/guardian-links/{link}/verify', [SetupController::class, 'verify'])->name('setup.verify');
            Route::get('/import', [ImportController::class, 'index'])->name('import.index');
            Route::get('/import/sample.csv', [ImportController::class, 'sample'])->name('import.sample');
            Route::post('/import', [ImportController::class, 'analyse'])->middleware('throttle:uploads')->name('import.analyse');
            Route::post('/import/{run}/apply', [ImportController::class, 'apply'])->name('import.apply');
        });

        // Privacy office
        Route::get('/privacy/log', [PrivacyController::class, 'log'])->name('privacy.log');
        Route::post('/privacy/log/{log}/review', [PrivacyController::class, 'review'])->name('privacy.review');
        Route::get('/requests', [PrivacyController::class, 'requests'])->name('requests.index');
        Route::post('/requests/hold', [PrivacyController::class, 'hold'])->name('requests.hold');
        Route::post('/requests/{dataRequest}', [PrivacyController::class, 'advance'])->name('requests.advance');
        Route::get('/requests/{dataRequest}/export', [PrivacyController::class, 'export'])->middleware('throttle:exports')->name('requests.export');
        Route::get('/retention', [PrivacyController::class, 'retention'])->name('retention.index');
        Route::put('/retention/{policy}', [PrivacyController::class, 'retentionUpdate'])->name('retention.update');
        Route::post('/retention/purge', [PrivacyController::class, 'purge'])->name('retention.purge');
        Route::get('/users', [PrivacyController::class, 'users'])->name('users.index');
        Route::post('/users', [PrivacyController::class, 'userStore'])->name('users.store');
        Route::patch('/users/{user}', [PrivacyController::class, 'userUpdate'])->name('users.update');

        // Guardians
        Route::middleware('role:guardian')->prefix('family')->group(function () {
            Route::get('/home', [GuardianController::class, 'home'])->name('guardian.home');
            Route::get('/progress', [GuardianController::class, 'progress'])->name('guardian.progress');
            Route::get('/plan', [GuardianController::class, 'plan'])->name('guardian.plan');
            Route::get('/messages', [GuardianController::class, 'messages'])->name('guardian.messages');
            Route::post('/messages', [GuardianController::class, 'send'])->name('guardian.messages.send');
            Route::get('/permissions', [GuardianController::class, 'permissions'])->name('guardian.permissions');
            Route::post('/permissions', [GuardianController::class, 'updatePermissions'])->name('guardian.permissions.update');
            Route::post('/requests', [GuardianController::class, 'request'])->name('guardian.requests');
            Route::post('/language', [GuardianController::class, 'locale'])->name('guardian.locale');
        });

        // Platform admin
        Route::middleware('role:platform_admin')->prefix('platform')->group(function () {
            Route::get('/schools', [PlatformController::class, 'schools'])->name('platform.schools');
            Route::post('/schools', [PlatformController::class, 'store'])->name('platform.schools.store');
        });
    });
});
