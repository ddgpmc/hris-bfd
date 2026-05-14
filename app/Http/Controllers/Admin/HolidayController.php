<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\AseanHolidayService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    use WritesAuditLogs;

    public function index(Request $request, AseanHolidayService $aseanHolidays): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'country_code' => ['nullable', Rule::in($aseanHolidays->countryCodes())],
        ]);

        $month = CarbonImmutable::parse(($validated['month'] ?? now()->format('Y-m')).'-01');
        $selectedCountry = $aseanHolidays->normalizeCountryCode($validated['country_code'] ?? null);
        $syncedHolidayCount = $aseanHolidays->syncYear($selectedCountry, (int) $month->year);
        $calendarStart = $month->startOfMonth()->startOfWeek(CarbonImmutable::SUNDAY);
        $calendarEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);
        $calendarDays = collect(CarbonPeriod::create($calendarStart, $calendarEnd))
            ->map(fn ($date) => CarbonImmutable::parse($date->toDateString()));

        $holidays = Holiday::query()
            ->where(function ($query) use ($selectedCountry): void {
                $query->whereNull('country_code')
                    ->orWhere('country_code', $selectedCountry);
            })
            ->whereDate('holiday_date', '>=', $calendarStart->toDateString())
            ->whereDate('holiday_date', '<=', $calendarEnd->toDateString())
            ->orderBy('holiday_date')
            ->orderBy('name')
            ->get();

        return view('admin.holidays.index', [
            'calendarDays' => $calendarDays,
            'holidays' => $holidays,
            'holidaysByDate' => $holidays->groupBy(fn (Holiday $holiday) => $holiday->holiday_date->toDateString()),
            'month' => $month,
            'selectedCountry' => $selectedCountry,
            'selectedCountryName' => $aseanHolidays->countryName($selectedCountry),
            'countryOptions' => $aseanHolidays->countries(),
            'syncedHolidayCount' => $syncedHolidayCount,
            'holidayTypes' => [
                Holiday::TYPE_PAID,
                Holiday::TYPE_UNPAID,
                Holiday::TYPE_SPECIAL,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedHoliday($request);
        $holiday = Holiday::create($validated + [
            'source' => Holiday::SOURCE_MANUAL,
            'is_active' => true,
        ]);

        $this->audit($request, 'holiday.created', 'Created holiday '.$holiday->name, $holiday, [
            'holiday_date' => $holiday->holiday_date->toDateString(),
            'holiday_type' => $holiday->holiday_type,
            'country_code' => $holiday->country_code,
        ]);

        return back()->with('admin_status', 'Holiday added successfully.');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $validated = $this->validatedHoliday($request);
        $holiday->update($validated);

        $this->audit($request, 'holiday.updated', 'Updated holiday '.$holiday->name, $holiday, [
            'holiday_date' => $holiday->holiday_date->toDateString(),
            'holiday_type' => $holiday->holiday_type,
            'country_code' => $holiday->country_code,
        ]);

        return back()->with('admin_status', 'Holiday updated successfully.');
    }

    public function destroy(Request $request, Holiday $holiday): RedirectResponse
    {
        $name = $holiday->name;
        $holiday->delete();

        $this->audit($request, 'holiday.deleted', 'Deleted holiday '.$name, null);

        return back()->with('admin_status', 'Holiday removed successfully.');
    }

    private function validatedHoliday(Request $request): array
    {
        $aseanHolidays = app(AseanHolidayService::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'holiday_date' => ['required', 'date'],
            'holiday_type' => ['required', 'in:'.implode(',', [
                Holiday::TYPE_PAID,
                Holiday::TYPE_UNPAID,
                Holiday::TYPE_SPECIAL,
            ])],
            'country_code' => ['nullable', Rule::in($aseanHolidays->countryCodes())],
        ]);

        $validated['country_code'] = $aseanHolidays->normalizeCountryCode($validated['country_code'] ?? null);

        return $validated;
    }
}
