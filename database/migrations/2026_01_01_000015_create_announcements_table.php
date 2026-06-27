<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('channel')->default('In-app'); // In-app | SMS | SMS + In-app
            $table->string('audience')->default('all');   // all | parents | staff | class:<label>
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('announcements'); }
};
