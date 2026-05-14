<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_credit_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('leave_type');
            $table->unsignedSmallInteger('year');
            $table->decimal('total_credits', 8, 2)->default(0);
            $table->decimal('used_credits', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'leave_type', 'year']);
            $table->index(['year', 'leave_type']);
        });

        Schema::create('leave_credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_credit_balance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->decimal('amount', 8, 2);
            $table->decimal('balance_before', 8, 2)->default(0);
            $table->decimal('balance_after', 8, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->foreignId('transacted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('transaction_date');
            $table->timestamps();

            $table->index(['user_id', 'transaction_date']);
            $table->index(['type', 'transaction_date']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('holiday_date');
            $table->string('holiday_type');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['holiday_date', 'holiday_type']);
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->decimal('leave_days', 8, 2)->default(0)->after('end_date');
            $table->decimal('paid_days', 8, 2)->default(0)->after('leave_days');
            $table->decimal('unpaid_days', 8, 2)->default(0)->after('paid_days');
            $table->timestamp('credit_deducted_at')->nullable()->after('reviewed_at');
            $table->timestamp('attendance_synced_at')->nullable()->after('credit_deducted_at');
            $table->timestamp('payroll_processed_at')->nullable()->after('attendance_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn([
                'leave_days',
                'paid_days',
                'unpaid_days',
                'credit_deducted_at',
                'attendance_synced_at',
                'payroll_processed_at',
            ]);
        });

        Schema::dropIfExists('holidays');
        Schema::dropIfExists('leave_credit_transactions');
        Schema::dropIfExists('leave_credit_balances');
    }
};
