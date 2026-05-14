<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'non_taxable_allowance')) {
                $table->decimal('non_taxable_allowance', 10, 2)->default(0)->after('hourly_rate');
            }
        });

        Schema::table('payroll_records', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_records', 'non_taxable_allowance')) {
                $table->decimal('non_taxable_allowance', 10, 2)->default(0)->after('gross_pay');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            if (Schema::hasColumn('payroll_records', 'non_taxable_allowance')) {
                $table->dropColumn('non_taxable_allowance');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'non_taxable_allowance')) {
                $table->dropColumn('non_taxable_allowance');
            }
        });
    }
};
