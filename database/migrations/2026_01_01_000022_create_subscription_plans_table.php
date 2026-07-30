<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The reusable plan catalog super_admin manages — schools subscribe to one
| of these rather than getting a one-off plan name/price typed in at
| onboarding. `features` is a JSON array of module slugs (see
| SubscriptionPlanController::MODULES) driving what a plan "can do".
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('mrr'); // whole Naira, per month
            $table->json('features')->nullable(); // array of module slugs this plan includes
            $table->boolean('is_active')->default(true); // inactive plans stay visible to schools already on them, but drop out of the onboarding picker
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};