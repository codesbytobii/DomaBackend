<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_arms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('class_name');                  // free text: JSS1, Grade 4, Nursery 2
            $table->string('arm')->nullable();             // A, Gold, Blue
            $table->string('label');                       // class_name + arm, e.g. JSS1A
            $table->string('level')->default('Junior');    // Junior | Senior
            $table->unsignedInteger('capacity')->default(35);
            $table->foreignId('form_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('next_class_label')->nullable(); // promotion target; "Graduated" = exit
            $table->timestamps();

            $table->unique(['school_id', 'label']);
        });
    }

    public function down(): void { Schema::dropIfExists('class_arms'); }
};
