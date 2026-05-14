<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_cutoffs', function (Blueprint $table) {
            $table->unsignedInteger('late_grace_minutes')->default(0)->after('release_date');
            $table->unsignedInteger('late_deduction_minutes')->default(30)->after('late_grace_minutes');
            $table->decimal('absent_deduction_multiplier', 8, 2)->default(1)->after('late_deduction_minutes');
        });

        Schema::table('payroll_deductions', function (Blueprint $table) {
            $table->string('category')->default('Custom')->after('name');
        });

        Schema::table('payroll_records', function (Blueprint $table) {
            $table->string('status')->default('finalized')->after('attendance_summary');
            $table->timestamp('finalized_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            $table->dropColumn(['status', 'finalized_at']);
        });

        Schema::table('payroll_deductions', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        Schema::table('payroll_cutoffs', function (Blueprint $table) {
            $table->dropColumn(['late_grace_minutes', 'late_deduction_minutes', 'absent_deduction_multiplier']);
        });
    }
};
