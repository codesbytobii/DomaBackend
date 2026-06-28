<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('filled_by')->nullable()->constrained('users')->nullOnDelete();

            // Affective domain (1–5)
            $table->unsignedTinyInteger('punctuality')->default(0);
            $table->unsignedTinyInteger('neatness')->default(0);
            $table->unsignedTinyInteger('politeness')->default(0);
            $table->unsignedTinyInteger('honesty')->default(0);
            $table->unsignedTinyInteger('reliability')->default(0);
            $table->unsignedTinyInteger('leadership')->default(0);
            $table->unsignedTinyInteger('cooperation')->default(0);
            $table->unsignedTinyInteger('self_control')->default(0);
            $table->unsignedTinyInteger('responsibility')->default(0);
            $table->unsignedTinyInteger('initiative')->default(0);
            $table->unsignedTinyInteger('perseverance')->default(0);
            $table->unsignedTinyInteger('attentiveness')->default(0);

            // Psychomotor skills (1–5)
            $table->unsignedTinyInteger('handwriting')->default(0);
            $table->unsignedTinyInteger('verbal_fluency')->default(0);
            $table->unsignedTinyInteger('sports')->default(0);
            $table->unsignedTinyInteger('artistic_creativity')->default(0);
            $table->unsignedTinyInteger('handling_tools')->default(0);
            $table->unsignedTinyInteger('drawing_painting')->default(0);

            $table->timestamps();
            $table->unique(['student_id', 'term_id']);
            $table->index(['school_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_skills');
    }
};