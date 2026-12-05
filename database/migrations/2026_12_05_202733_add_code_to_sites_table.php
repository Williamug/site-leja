<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The short code people use for a site on the ground ("B1", "Section A"),
     * shown wherever a site is named: "B1 · Main block". The reference
     * (PRJ-0012-S01) stays the system's identifier.
     */
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->string('code', 12)->nullable()->after('reference');
            $table->unique(['project_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropUnique(['project_id', 'code']);
            $table->dropColumn('code');
        });
    }
};
