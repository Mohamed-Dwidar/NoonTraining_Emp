<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // الرقم المرجعي للسداد / رقم جوال السداد — optional (e.g. cash payments have no reference)
            $table->string('payment_reference', 100)->nullable()->after('payment_method');
            $table->string('payment_mobile', 20)->nullable()->after('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['payment_reference', 'payment_mobile']);
        });
    }
};
