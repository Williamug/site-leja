<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The contract terms a project manager works to (D16). The end of the
     * defects liability period is derived from the completion date and the
     * period, so it is not stored.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('contract_number', 50)->nullable()->after('client_name');
            $table->string('consultant_name')->nullable()->after('contract_number');
            $table->string('contract_type', 20)->nullable()->after('consultant_name');
            $table->boolean('contract_value_includes_vat')->default(true)->after('contract_value');
            $table->decimal('retention_percent', 5, 2)->nullable()->after('contract_value_includes_vat');
            $table->unsignedSmallInteger('defects_liability_months')->nullable()->after('retention_percent');
            $table->decimal('advance_payment_amount', 18, 2)->nullable()->after('defects_liability_months');
            $table->decimal('advance_recovery_percent', 5, 2)->nullable()->after('advance_payment_amount');
            $table->date('revised_completion_date')->nullable()->after('expected_completion_date');
            $table->date('actual_completion_date')->nullable()->after('revised_completion_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'contract_number', 'consultant_name', 'contract_type', 'contract_value_includes_vat',
                'retention_percent', 'defects_liability_months', 'advance_payment_amount',
                'advance_recovery_percent', 'revised_completion_date', 'actual_completion_date',
            ]);
        });
    }
};
