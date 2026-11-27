<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_registers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('term_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->foreignId('taken_by')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
            $t->unique(['school_class_id', 'date']);
        });
        Schema::create('attendance_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('attendance_register_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('status', 1); // P present, L late, A absent (unexcused), E absent (excused)
            $t->date('date')->index();
            $t->unique(['attendance_register_id', 'student_id']);
            $t->index(['student_id', 'date']);
        });
        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('term_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->decimal('max_score', 6, 1);
            $t->date('held_on');
            $t->foreignId('created_by')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->decimal('score', 6, 1)->nullable();
            $t->string('status', 10)->default('scored'); // scored | absent | excused
            $t->timestamps();
            $t->unique(['assessment_id', 'student_id']);
        });
        Schema::create('rule_configs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('rule_key', 4);
            $t->unsignedInteger('version');
            $t->json('params');
            $t->boolean('enabled')->default(true);
            $t->boolean('current')->default(true);
            $t->boolean('is_example')->default(true);
            $t->foreignId('changed_by')->nullable();
            $t->timestamps();
            $t->index(['school_id', 'rule_key', 'current']);
        });
        Schema::create('flags', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('rule_key', 4);
            $t->unsignedInteger('rule_version');
            $t->json('rule_params');
            $t->string('sub_key', 60)->default('');
            $t->string('evidence_hash', 64);
            $t->json('data_points');
            $t->string('threshold_text');
            $t->string('status', 12)->default('open'); // open | dismissed | case | cleared
            $t->timestamp('computed_at');
            $t->foreignId('dismissed_by')->nullable();
            $t->string('dismissed_reason')->nullable();
            $t->timestamp('dismissed_at')->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'rule_key', 'sub_key', 'evidence_hash']);
        });
        Schema::create('interventions', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('flag_id')->nullable();
            $t->string('title');
            $t->text('goal');
            $t->foreignId('owner_id');
            $t->foreignId('opened_by');
            $t->date('review_on');
            $t->string('status', 8)->default('open');
            $t->boolean('share_with_guardian')->default(false);
            $t->string('outcome', 20)->nullable(); // improved | no_change | referred | other
            $t->text('closure_reason')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamp('last_reminded_at')->nullable();
            $t->timestamps();
        });
        Schema::create('intervention_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('intervention_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id');
            $t->string('kind', 20)->default('action'); // action | review | owner_change
            $t->text('body'); // encrypted
            $t->timestamps();
        });
        Schema::create('student_notes', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('author_id');
            $t->string('kind', 20); // observation | conversation | family_contact | safeguarding
            $t->text('body'); // encrypted
            $t->boolean('restricted')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['student_notes', 'intervention_actions', 'interventions', 'flags', 'rule_configs', 'marks', 'assessments', 'attendance_records', 'attendance_registers'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
