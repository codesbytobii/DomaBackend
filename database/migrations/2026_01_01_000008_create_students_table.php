<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_arm_id')->nullable()->constrained('class_arms')->nullOnDelete();
            $table->string('reg_number')->nullable();
            $table->string('name');
            $table->string('gender')->nullable();
            $table->string('class_label');          // denormalised for fast filtering/printing
            $table->string('status')->default('active');
            $table->string('parent_name')->nullable();
            $table->string('parent_phone')->nullable();
            $table->string('avatar_url')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'class_label']);
            $table->index(['school_id', 'class_arm_id']);
            $table->unique(['school_id', 'reg_number']);
        });
    }

    public function down(): void { Schema::dropIfExists('students'); }
};
