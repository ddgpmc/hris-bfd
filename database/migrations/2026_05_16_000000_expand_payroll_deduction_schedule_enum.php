<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_VALUES = "'every_cutoff','every_11th_cutoff','every_25th_cutoff','first_cutoff_only','second_cutoff_only','specific_cutoff'";
    private const OLD_VALUES = "'every_cutoff','first_cutoff_only','second_cutoff_only','specific_cutoff'";

    public function up(): void
    {
        if (! Schema::hasTable('payroll_deductions') || ! Schema::hasColumn('payroll_deductions', 'schedule')) {
            return;
        }

        $this->modifyScheduleEnum(self::NEW_VALUES);
    }

    public function down(): void
    {
        if (! Schema::hasTable('payroll_deductions') || ! Schema::hasColumn('payroll_deductions', 'schedule')) {
            return;
        }

        DB::table('payroll_deductions')
            ->whereIn('schedule', ['every_11th_cutoff', 'every_25th_cutoff'])
            ->update(['schedule' => 'every_cutoff']);

        $this->modifyScheduleEnum(self::OLD_VALUES);
    }

    private function modifyScheduleEnum(string $values): void
    {
        $driver = DB::getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE payroll_deductions MODIFY schedule ENUM({$values}) NOT NULL DEFAULT 'every_cutoff'");
    }
};
