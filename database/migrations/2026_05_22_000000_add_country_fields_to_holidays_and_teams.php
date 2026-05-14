<?php

use App\Services\AseanHolidayService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->string('country_code', 2)->nullable()->after('holiday_type');
            $table->string('source')->default('manual')->after('country_code');
            $table->index(['country_code', 'holiday_date']);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->string('holiday_country_code', 2)
                ->default(AseanHolidayService::DEFAULT_COUNTRY)
                ->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('holiday_country_code');
        });

        Schema::table('holidays', function (Blueprint $table) {
            $table->dropIndex(['country_code', 'holiday_date']);
            $table->dropColumn(['country_code', 'source']);
        });
    }
};
