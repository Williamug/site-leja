<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The company key restricts deletion rather than cascading: a cascade would
     * delete audit history, and MySQL does not fire triggers for cascaded deletes.
     *
     * The triggers reject every UPDATE and DELETE on audit_logs, whatever issues
     * it (Eloquent, the query builder, a database client). TRUNCATE does not fire
     * triggers in MySQL; it is blocked in production by withholding DROP from the
     * application's database user (D14).
     */
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->index(['company_id', 'created_at']);
        });

        foreach ($this->triggerStatements() as $statement) {
            DB::unprepared($statement);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_block_update');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_block_delete');

        // The foreign key first: MySQL backs it with the composite index.
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'created_at']);
            $table->dropColumn('company_id');
        });
    }

    /**
     * @return array<int, literal-string>
     */
    private function triggerStatements(): array
    {
        $message = 'Audit log entries are immutable';

        return match (DB::getDriverName()) {
            'mysql', 'mariadb' => [
                "CREATE TRIGGER audit_logs_block_update BEFORE UPDATE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}'",
                "CREATE TRIGGER audit_logs_block_delete BEFORE DELETE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}'",
            ],
            'sqlite' => [
                "CREATE TRIGGER audit_logs_block_update BEFORE UPDATE ON audit_logs BEGIN SELECT RAISE(ABORT, '{$message}'); END",
                "CREATE TRIGGER audit_logs_block_delete BEFORE DELETE ON audit_logs BEGIN SELECT RAISE(ABORT, '{$message}'); END",
            ],
            default => throw new RuntimeException('Audit log immutability triggers are not defined for driver '.DB::getDriverName().'.'),
        };
    }
};
