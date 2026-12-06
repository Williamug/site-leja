<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * What suppliers have invoiced and credited (D17). Both are append-only:
     * a wrong invoice is corrected with a credit note, never edited, so the
     * statement of account can always be read back. Balances are derived:
     * invoiced − credited − paid (payments arrive with the Payments module).
     */
    public function up(): void
    {
        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('cost_category_id')->constrained()->restrictOnDelete();
            $table->string('invoice_number', 60);
            $table->string('description');
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('amount', 18, 2);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['supplier_id', 'invoice_number']);
            $table->index(['company_id', 'supplier_id', 'invoice_date']);
            $table->index(['company_id', 'project_id']);
            $table->index(['company_id', 'due_date']);
        });

        Schema::create('supplier_credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_invoice_id')->constrained()->restrictOnDelete();
            $table->string('credit_note_number', 60);
            $table->string('reason');
            $table->date('credit_date');
            $table->decimal('amount', 18, 2);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['supplier_id', 'credit_note_number']);
            $table->index(['company_id', 'supplier_id', 'credit_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_credit_notes');
        Schema::dropIfExists('supplier_invoices');
    }
};
