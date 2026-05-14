<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('salary_type')->nullable()->after('salary_rate');
            $table->string('employment_type')->nullable()->after('salary_type');
            $table->decimal('base_salary', 10, 2)->nullable()->after('employment_type');
            $table->decimal('daily_rate', 10, 2)->nullable()->after('base_salary');
            $table->decimal('hourly_rate', 10, 2)->nullable()->after('daily_rate');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'salary_type',
                'employment_type',
                'base_salary',
                'daily_rate',
                'hourly_rate',
            ]);
        });
    }
};
