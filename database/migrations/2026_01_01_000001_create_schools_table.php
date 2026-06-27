<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();           // sembly.com/<slug>/...
            $table->string('subdomain')->unique();
            $table->string('plan')->default('Starter');  // Starter | School Suite | Full School
            $table->string('status')->default('active'); // active | trial | past_due | suspended
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('motto')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('default_template_id')->default('classic');
            // subscription / billing
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('renews_at')->nullable();
            $table->unsignedInteger('mrr')->default(0);   // whole Naira
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
