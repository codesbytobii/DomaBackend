<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Extends Laravel's default users table with multi-tenant + role columns.
| school_id is nullable because the Super Admin belongs to no school.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('role')->default('school_admin')->after('password'); // super_admin|school_admin|teacher|parent
            $table->string('phone')->nullable();
            $table->string('subject')->nullable();     // for subject teachers
            $table->string('form_class')->nullable();  // for class teachers
            $table->string('avatar_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropColumn(['school_id', 'role', 'phone', 'subject', 'form_class', 'avatar_url']);
        });
    }
};
