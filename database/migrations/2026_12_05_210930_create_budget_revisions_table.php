<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A project's budget is a list of revisions, each a full snapshot of the
     * amounts per cost category and per site (D5, DATABASE.md §4). Nothing is
     * overwritten: the original budget is the first approved revision and the
     * revised budget is the latest approved one.
     */
    public function up(): void
    {
        Schema::create('budget_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->string('reference', 30);
            $table->unsignedSmallInteger('revision_number');
            $table->string('status', 20)->default('draft');
            $table->text('reason')->nullable();
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->foreignId('proposed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_comment')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->unique(['project_id', 'revision_number']);
            $table->index(['company_id', 'project_id', 'status']);
        });

        Schema::create('budget_revision_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_revision_id')->constrained()->restrictOnDelete();
            $table->foreignId('cost_category_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('note')->nullable();

            $table->unique(['budget_revision_id', 'cost_category_id']);
        });

        Schema::create('budget_revision_site_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_revision_id')->constrained()->restrictOnDelete();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);

            $table->unique(['budget_revision_id', 'site_id'], 'budget_site_allocations_revision_site_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_revision_site_allocations');
        Schema::dropIfExists('budget_revision_lines');
        Schema::dropIfExists('budget_revisions');
    }
};
