<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 20)->unique();
            $t->string('data_origin', 40)->default('synthetic test data');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->boolean('current')->default(false);
            $t->timestamps();
        });
        Schema::create('terms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedTinyInteger('seq');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->timestamps();
        });
        Schema::create('school_classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('grade');
            $t->string('stream', 40)->nullable();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('code', 10);
            $t->string('name');
            $t->timestamps();
            $t->unique(['school_id', 'code']);
        });
        Schema::create('class_teachers', function (Blueprint $t) { // class teacher (one per class, by convention)
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['school_class_id', 'user_id']);
        });
        Schema::create('subject_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['school_class_id', 'subject_id', 'user_id']);
        });
        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->string('public_id', 26)->unique();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('admission_no', 30);
            $t->string('upi_ref', 40)->nullable(); // optional external reference (e.g. NEMIS UPI) entered by the school; no integration
            $t->string('first_name');
            $t->string('last_name');
            $t->string('status', 12)->default('active'); // active|left
            $t->date('left_on')->nullable();
            $t->boolean('legal_hold')->default(false);
            $t->text('legal_hold_note')->nullable();
            $t->string('data_origin', 40)->default('synthetic test data');
            $t->timestamps();
            $t->unique(['school_id', 'admission_no']);
        });
        Schema::create('enrolments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->unique(['student_id', 'academic_year_id']);
        });
        Schema::create('guardian_student', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete(); // guardian user
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('relationship', 30)->default('guardian');
            $t->timestamp('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable();
            $t->boolean('consent_notify')->default(false);   // attendance notifications (email/sandbox)
            $t->boolean('consent_sms')->default(false);
            $t->boolean('consent_results')->default(true);   // show results to guardian
            $t->boolean('consent_plan')->default(false);     // show agreed support plan
            $t->timestamps();
            $t->unique(['user_id', 'student_id']);
        });
        Schema::create('grading_schemes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->boolean('is_example')->default(true);
            $t->boolean('current')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->json('bands');
            $t->foreignId('changed_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['grading_schemes', 'guardian_student', 'enrolments', 'students', 'subject_assignments', 'class_teachers', 'subjects', 'school_classes', 'terms', 'academic_years', 'schools'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
