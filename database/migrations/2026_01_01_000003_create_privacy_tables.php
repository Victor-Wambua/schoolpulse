<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->nullable()->index();
            $t->foreignId('user_id')->nullable();
            $t->string('user_role', 24)->nullable();
            $t->foreignId('student_id')->nullable()->index();
            $t->string('action', 60);
            $t->string('reason')->nullable();
            $t->boolean('break_glass')->default(false);
            $t->boolean('denied')->default(false);
            $t->boolean('unusual')->default(false);
            $t->foreignId('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('audit_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->nullable()->index();
            $t->foreignId('user_id')->nullable();
            $t->string('action', 80);
            $t->string('subject', 60)->nullable();
            $t->json('meta')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('break_glass_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id');
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('scope', 12); // record | notes
            $t->string('reason');
            $t->timestamp('expires_at');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guardian_user_id')->nullable();
            $t->string('direction', 3); // out | in
            $t->string('channel', 20); // email-sandbox | sms-sandbox | portal
            $t->string('kind', 24)->default('message'); // message | attendance_notice | ai_draft
            $t->string('subject')->nullable();
            $t->text('body');
            $t->string('locale', 2)->default('en');
            $t->string('status', 10)->default('draft'); // draft | sent | blocked | received
            $t->string('blocked_reason')->nullable();
            $t->foreignId('created_by')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->foreignId('ai_draft_id')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_drafts', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id');
            $t->string('kind', 20); // teacher_summary | guardian_message
            $t->string('generator', 20); // deterministic | llm
            $t->text('body');
            $t->json('sources');
            $t->string('status', 10)->default('draft'); // draft | accepted | discarded
            $t->foreignId('accepted_by')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('uploaded_by');
            $t->string('title');
            $t->string('path');
            $t->string('mime', 60);
            $t->unsignedInteger('size');
            $t->string('sha256', 64);
            $t->boolean('restricted')->default(true);
            $t->timestamps();
        });
        Schema::create('retention_policies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('data_type', 20);
            $t->unsignedSmallInteger('years');
            $t->timestamp('approved_at')->nullable();
            $t->foreignId('approved_by')->nullable();
            $t->timestamps();
            $t->unique(['school_id', 'data_type']);
        });
        Schema::create('data_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->nullable();
            $t->foreignId('requested_by');
            $t->string('type', 14); // export | deletion | access_log
            $t->string('stage', 16)->default('received'); // received | identity_checked | prepared | completed | refused
            $t->text('note')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('import_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id');
            $t->string('kind', 20);
            $t->unsignedInteger('total');
            $t->unsignedInteger('accepted');
            $t->unsignedInteger('rejected');
            $t->json('report');
            $t->boolean('applied')->default(false);
            $t->timestamps();
        });
        Schema::create('report_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id');
            $t->string('type', 20);
            $t->json('params');
            $t->string('checksum', 64);
            $t->string('purpose')->nullable();
            $t->string('format', 8);
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'report_runs', 'import_runs', 'data_requests', 'retention_policies', 'documents', 'ai_drafts', 'messages', 'break_glass_grants', 'audit_events', 'access_logs'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
