<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Users, roles and permissions (D19):
     * - roles.grants_everything marks the Director role, which holds every
     *   ability in the catalogue, including ones a later release adds. It
     *   stores no grants of its own, so it can never fall behind.
     * - users.role_id restricts deletes: deleting a role someone holds would
     *   silently strip their access.
     * - users.last_active_at feeds the "Last active" column.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('grants_everything')->default(false)->after('is_system');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->timestamp('last_active_at')->nullable()->after('is_platform_admin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->foreign('role_id')->references('id')->on('roles')->nullOnDelete();
            $table->dropColumn('last_active_at');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('grants_everything');
        });
    }
};
