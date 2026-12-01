<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deduction review workflow: admin adds → employee may add a note → admin replies and
 * approves or cancels. The deduction counts in payroll whatever its status (a cancelled
 * deduction is compensated by a bonus in the next month, added by the admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('reason'); // pending | approved | cancelled
            $table->text('employee_note')->nullable()->after('status');
            $table->timestamp('employee_note_at')->nullable()->after('employee_note');
            $table->text('admin_reply')->nullable()->after('employee_note_at');
            $table->timestamp('decided_at')->nullable()->after('admin_reply');
        });

        // Deductions recorded before the workflow existed are treated as already approved.
        DB::table('deductions')->update([
            'status'     => 'approved',
            'decided_at' => DB::raw('updated_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->dropColumn(['status', 'employee_note', 'employee_note_at', 'admin_reply', 'decided_at']);
        });
    }
};
