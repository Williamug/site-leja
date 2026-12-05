<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Bank guarantees and bonds the contractor has given the client. A lapsed
     * performance bond or advance payment guarantee can stop payment, so the
     * expiry date is what matters most here (D16).
     */
    public function up(): void
    {
        Schema::create('project_guarantees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('reference', 60)->nullable();
            $table->string('issuer')->nullable();
            $table->decimal('amount', 18, 2);
            $table->date('issued_on')->nullable();
            $table->date('expires_on');
            $table->date('released_on')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'expires_on']);
            $table->index(['company_id', 'project_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_guarantees');
    }
};
