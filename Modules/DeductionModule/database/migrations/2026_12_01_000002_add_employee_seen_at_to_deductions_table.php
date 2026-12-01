<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * employee_seen_at: when the employee last opened the deduction's details. NULL = "new" for the
 * employee (badge on «خصوماتي»). Reset to NULL when the admin decides, so the reply is new again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->timestamp('employee_seen_at')->nullable()->after('decided_at');
        });

        // Deductions decided before the workflow existed are not "new".
        DB::table('deductions')->where('status', '!=', 'pending')->update(['employee_seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->dropColumn('employee_seen_at');
        });
    }
};
