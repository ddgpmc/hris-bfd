<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->enum('frequency', ['Bi-Weekly', 'Semi-Monthly', 'Monthly']);
            $table->json('cutoff_days')->nullable();
            $table->unsignedInteger('coverage_days')->default(14);
            $table->unsignedInteger('release_offset_days')->default(3);
            $table->date('generate_from');
            $table->date('generate_until');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('payroll_cutoffs', function (Blueprint $table) {
            $table->foreignId('payroll_schedule_id')
                ->nullable()
                ->after('team_id')
                ->constrained('payroll_schedules')
                ->nullOnDelete();
            $table->unsignedInteger('cutoff_day')->nullable()->after('cutoff_type');
            $table->unique(['team_id', 'payroll_schedule_id', 'period_end'], 'payroll_cutoffs_schedule_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_cutoffs', function (Blueprint $table) {
            $table->dropUnique('payroll_cutoffs_schedule_period_unique');
            $table->dropConstrainedForeignId('payroll_schedule_id');
            $table->dropColumn('cutoff_day');
        });

        Schema::dropIfExists('payroll_schedules');
    }
};
