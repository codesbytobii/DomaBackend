<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| One row per (student, subject, term). Total/grade/position are COMPUTED and
| STORED at submission time, so report cards and broadsheets are fast and
| consistent (no recompute on every read).
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('class_arm_id')->constrained('class_arms')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('ca1')->default(0);
            $table->unsignedTinyInteger('ca2')->default(0);
            $table->unsignedTinyInteger('exam')->default(0);
            $table->unsignedTinyInteger('total')->default(0);
            $table->string('grade')->nullable();
            $table->unsignedSmallInteger('position')->nullable();
            $table->string('status')->default('draft'); // draft | submitted | approved
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'term_id'], 'result_unique');
            $table->index(['school_id', 'class_arm_id', 'subject_id', 'term_id'], 'result_sheet_idx');
            $table->index(['school_id', 'term_id', 'status']);
        });
    }

    public function down(): void { Schema::dropIfExists('results'); }
};
