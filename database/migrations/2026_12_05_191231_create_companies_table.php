<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tin', 20)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->char('currency', 3)->default('UGX');
            $table->string('timezone', 64)->default('Africa/Kampala');
            $table->string('date_format', 20)->default('d M Y');
            $table->unsignedTinyInteger('fiscal_year_start_month')->default(7);
            $table->unsignedSmallInteger('accountability_days')->default(7);
            $table->decimal('budget_alert_percent', 5, 2)->default(90);
            $table->boolean('allow_self_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
