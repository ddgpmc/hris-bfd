<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_cutoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->enum('cutoff_type', ['Weekly', 'Bi-Weekly', 'Semi-Monthly', 'Monthly']);
            $table->date('period_start');
            $table->date('period_end');
            $table->date('release_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('payroll_deductions', function (Blueprint $table) {
            $table->enum('schedule', ['every_cutoff', 'every_11th_cutoff', 'every_25th_cutoff', 'first_cutoff_only', 'second_cutoff_only', 'specific_cutoff'])
                ->default('every_cutoff')
                ->after('is_active');
            $table->foreignId('specific_cutoff_id')
                ->nullable()
                ->constrained('payroll_cutoffs')
                ->nullOnDelete()
                ->after('schedule');
        });

        Schema::table('payroll_records', function (Blueprint $table) {
            $table->foreignId('payroll_cutoff_id')
                ->nullable()
                ->constrained('payroll_cutoffs')
                ->nullOnDelete()
                ->after('team_id');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payroll_cutoff_id');
        });

        Schema::table('payroll_deductions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('specific_cutoff_id');
            $table->dropColumn('schedule');
        });

        Schema::dropIfExists('payroll_cutoffs');
    }
};
