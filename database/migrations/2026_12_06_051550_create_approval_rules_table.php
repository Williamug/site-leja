<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Amount tiers and the approval steps each one needs (D4), plus the
     * advance policies shown on the same settings page. Requests copy their
     * chain when submitted (D12), so the rules can be replaced freely.
     */
    public function up(): void
    {
        Schema::create('approval_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->decimal('min_amount', 18, 2);
            $table->decimal('max_amount', 18, 2)->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'min_amount']);
        });

        Schema::create('approval_rule_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_rule_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('stage', 30);

            $table->unique(['approval_rule_id', 'position']);
            $table->unique(['approval_rule_id', 'stage']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedSmallInteger('accountability_reminder_days')->default(2)->after('accountability_days');
            $table->string('overdue_advance_policy', 10)->default('warn')->after('accountability_reminder_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['accountability_reminder_days', 'overdue_advance_policy']);
        });

        Schema::dropIfExists('approval_rule_steps');
        Schema::dropIfExists('approval_rules');
    }
};
