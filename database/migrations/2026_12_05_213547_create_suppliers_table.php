<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Suppliers and payees (DATABASE.md §8). Never deleted: a supplier is
     * switched off with is_active, so past payments and expenses keep their
     * reference. Payment details are encrypted and shown only to holders of
     * suppliers.view-bank-details.
     */
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('reference', 20);
            $table->string('name');
            $table->string('category', 100)->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('tin', 20)->nullable();
            $table->string('payment_terms')->nullable();
            $table->text('payment_details')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'is_active', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
