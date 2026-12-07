<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The deduction reason becomes a long text so the admin can write it in detail.
     * Nullable because the form allows an empty reason for violation deductions.
     */
    public function up(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->text('reason')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->string('reason')->nullable(false)->default('')->change();
        });
    }
};
