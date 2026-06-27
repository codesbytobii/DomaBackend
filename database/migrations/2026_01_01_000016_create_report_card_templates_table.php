<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Platform-level (NOT tenant-scoped): the Super Admin owns these and assigns each
| to subscription packages. A school may only select a template whose packages
| include the school's plan.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();        // classic | modern | minimal | branded | custom-...
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('base')->default('classic');
            $table->json('packages');               // ["Starter","School Suite","Full School"]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('report_card_templates'); }
};
