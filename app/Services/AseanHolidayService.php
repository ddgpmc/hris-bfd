<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AseanHolidayService
{
    public const DEFAULT_COUNTRY = 'PH';

    public const COUNTRIES = [
        'BN' => 'Brunei Darussalam',
        'KH' => 'Cambodia',
        'ID' => 'Indonesia',
        'LA' => 'Lao PDR',
        'MY' => 'Malaysia',
        'MM' => 'Myanmar',
        'PH' => 'Philippines',
        'SG' => 'Singapore',
        'TH' => 'Thailand',
        'TL' => 'Timor-Leste',
        'VN' => 'Viet Nam',
    ];

    /**
     * @return array<string, string>
     */
    public function countries(): array
    {
        return self::COUNTRIES;
    }

    /**
     * @return array<int, string>
     */
    public function countryCodes(): array
    {
        return array_keys(self::COUNTRIES);
    }

    public function normalizeCountryCode(?string $countryCode): string
    {
        $countryCode = strtoupper((string) $countryCode);

        return array_key_exists($countryCode, self::COUNTRIES)
            ? $countryCode
            : self::DEFAULT_COUNTRY;
    }

    public function countryName(?string $countryCode): string
    {
        $countryCode = $this->normalizeCountryCode($countryCode);

        return self::COUNTRIES[$countryCode];
    }

    public function syncYear(string $countryCode, int $year): int
    {
        $countryCode = $this->normalizeCountryCode($countryCode);
        $created = 0;

        foreach ($this->holidaysForCountryYear($countryCode, $year) as $holiday) {
            $record = Holiday::firstOrCreate([
                'country_code' => $countryCode,
                'holiday_date' => $holiday['date'],
                'name' => $holiday['name'],
            ], [
                'holiday_type' => $holiday['type'],
                'source' => Holiday::SOURCE_PRESET,
                'is_active' => true,
            ]);

            if ($record->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * @return Collection<int, array{date: string, name: string, type: string}>
     */
    public function holidaysForCountryYear(string $countryCode, int $year): Collection
    {
        $countryCode = $this->normalizeCountryCode($countryCode);

        return collect(match ($countryCode) {
            'BN' => $this->brunei($year),
            'KH' => $this->cambodia($year),
            'ID' => $this->indonesia($year),
            'LA' => $this->laos($year),
            'MY' => $this->malaysia($year),
            'MM' => $this->myanmar($year),
            'PH' => $this->philippines($year),
            'SG' => $this->singapore($year),
            'TH' => $this->thailand($year),
            'TL' => $this->timorLeste($year),
            'VN' => $this->vietnam($year),
            default => $this->philippines($year),
        })
            ->unique(fn (array $holiday): string => $holiday['date'].'|'.$holiday['name'])
            ->sortBy('date')
            ->values();
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function brunei(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 2, 23, 'National Day'),
            $this->holiday($year, 5, 31, 'Royal Brunei Armed Forces Day'),
            $this->holiday($year, 7, 15, 'Sultan\'s Birthday'),
            $this->holiday($year, 12, 25, 'Christmas Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function cambodia(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 1, 7, 'Victory over Genocide Day'),
            $this->holiday($year, 3, 8, 'International Women\'s Day'),
            $this->holiday($year, 4, 14, 'Khmer New Year Day 1'),
            $this->holiday($year, 4, 15, 'Khmer New Year Day 2'),
            $this->holiday($year, 4, 16, 'Khmer New Year Day 3'),
            $this->holiday($year, 5, 1, 'Labour Day'),
            $this->holiday($year, 5, 14, 'King Norodom Sihamoni\'s Birthday'),
            $this->holiday($year, 9, 24, 'Constitution Day'),
            $this->holiday($year, 10, 15, 'Commemoration Day of King Norodom Sihanouk'),
            $this->holiday($year, 10, 29, 'King Norodom Sihamoni\'s Coronation Day'),
            $this->holiday($year, 11, 9, 'Independence Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function indonesia(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->datedHoliday($this->easterDate($year, -2), 'Good Friday'),
            $this->holiday($year, 5, 1, 'International Labour Day'),
            $this->holiday($year, 6, 1, 'Pancasila Day'),
            $this->holiday($year, 8, 17, 'Independence Day'),
            $this->holiday($year, 12, 25, 'Christmas Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function laos(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 3, 8, 'International Women\'s Day'),
            $this->holiday($year, 4, 14, 'Lao New Year Day 1'),
            $this->holiday($year, 4, 15, 'Lao New Year Day 2'),
            $this->holiday($year, 4, 16, 'Lao New Year Day 3'),
            $this->holiday($year, 5, 1, 'Labour Day'),
            $this->holiday($year, 12, 2, 'National Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function malaysia(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 2, 1, 'Federal Territory Day'),
            $this->holiday($year, 5, 1, 'Labour Day'),
            $this->holiday($year, 8, 31, 'National Day'),
            $this->holiday($year, 9, 16, 'Malaysia Day'),
            $this->holiday($year, 12, 25, 'Christmas Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function myanmar(int $year): array
    {
        return [
            $this->holiday($year, 1, 4, 'Independence Day'),
            $this->holiday($year, 2, 12, 'Union Day'),
            $this->holiday($year, 3, 2, 'Peasants\' Day'),
            $this->holiday($year, 3, 27, 'Armed Forces Day'),
            $this->holiday($year, 4, 13, 'Thingyan Water Festival Day 1'),
            $this->holiday($year, 4, 14, 'Thingyan Water Festival Day 2'),
            $this->holiday($year, 4, 15, 'Thingyan Water Festival Day 3'),
            $this->holiday($year, 4, 16, 'Thingyan Water Festival Day 4'),
            $this->holiday($year, 4, 17, 'Myanmar New Year'),
            $this->holiday($year, 5, 1, 'Labour Day'),
            $this->holiday($year, 7, 19, 'Martyrs\' Day'),
            $this->holiday($year, 12, 25, 'Christmas Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function philippines(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 2, 25, 'EDSA People Power Revolution Anniversary', Holiday::TYPE_SPECIAL),
            $this->datedHoliday($this->easterDate($year, -3), 'Maundy Thursday'),
            $this->datedHoliday($this->easterDate($year, -2), 'Good Friday'),
            $this->holiday($year, 4, 9, 'Araw ng Kagitingan'),
            $this->holiday($year, 5, 1, 'Labor Day'),
            $this->holiday($year, 6, 12, 'Independence Day'),
            $this->holiday($year, 8, 21, 'Ninoy Aquino Day', Holiday::TYPE_SPECIAL),
            $this->datedHoliday($this->lastWeekdayOfMonth($year, 8, CarbonImmutable::MONDAY), 'National Heroes Day'),
            $this->holiday($year, 11, 1, 'All Saints\' Day', Holiday::TYPE_SPECIAL),
            $this->holiday($year, 11, 30, 'Bonifacio Day'),
            $this->holiday($year, 12, 8, 'Feast of the Immaculate Conception', Holiday::TYPE_SPECIAL),
            $this->holiday($year, 12, 25, 'Christmas Day'),
            $this->holiday($year, 12, 30, 'Rizal Day'),
            $this->holiday($year, 12, 31, 'Last Day of the Year', Holiday::TYPE_SPECIAL),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function singapore(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->datedHoliday($this->easterDate($year, -2), 'Good Friday'),
            $this->holiday($year, 5, 1, 'Labour Day'),
            $this->holiday($year, 8, 9, 'National Day'),
            $this->holiday($year, 12, 25, 'Christmas Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function thailand(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 4, 6, 'Chakri Memorial Day'),
            $this->holiday($year, 4, 13, 'Songkran Festival Day 1'),
            $this->holiday($year, 4, 14, 'Songkran Festival Day 2'),
            $this->holiday($year, 4, 15, 'Songkran Festival Day 3'),
            $this->holiday($year, 5, 1, 'National Labour Day'),
            $this->holiday($year, 5, 4, 'Coronation Day'),
            $this->holiday($year, 6, 3, 'Queen Suthida\'s Birthday'),
            $this->holiday($year, 7, 28, 'King Vajiralongkorn\'s Birthday'),
            $this->holiday($year, 8, 12, 'Queen Sirikit The Queen Mother\'s Birthday'),
            $this->holiday($year, 10, 13, 'King Bhumibol Adulyadej Memorial Day'),
            $this->holiday($year, 10, 23, 'Chulalongkorn Day'),
            $this->holiday($year, 12, 5, 'King Bhumibol Adulyadej\'s Birthday'),
            $this->holiday($year, 12, 10, 'Constitution Day'),
            $this->holiday($year, 12, 31, 'New Year\'s Eve'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function timorLeste(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 3, 3, 'Veterans Day'),
            $this->datedHoliday($this->easterDate($year, -2), 'Good Friday'),
            $this->holiday($year, 5, 1, 'Labour Day'),
            $this->holiday($year, 5, 20, 'Restoration of Independence Day'),
            $this->holiday($year, 8, 30, 'Popular Consultation Day'),
            $this->holiday($year, 11, 1, 'All Saints\' Day'),
            $this->holiday($year, 11, 2, 'All Souls\' Day'),
            $this->holiday($year, 11, 12, 'National Youth Day'),
            $this->holiday($year, 11, 28, 'Proclamation of Independence Day'),
            $this->holiday($year, 12, 7, 'National Heroes Day'),
            $this->holiday($year, 12, 8, 'Our Lady of Immaculate Conception'),
            $this->holiday($year, 12, 25, 'Christmas Day'),
        ];
    }

    /**
     * @return array<int, array{date: string, name: string, type: string}>
     */
    private function vietnam(int $year): array
    {
        return [
            $this->holiday($year, 1, 1, 'New Year\'s Day'),
            $this->holiday($year, 4, 30, 'Reunification Day'),
            $this->holiday($year, 5, 1, 'International Labour Day'),
            $this->holiday($year, 9, 2, 'National Day'),
        ];
    }

    /**
     * @return array{date: string, name: string, type: string}
     */
    private function holiday(int $year, int $month, int $day, string $name, string $type = Holiday::TYPE_PAID): array
    {
        return $this->datedHoliday(CarbonImmutable::create($year, $month, $day)->toDateString(), $name, $type);
    }

    /**
     * @return array{date: string, name: string, type: string}
     */
    private function datedHoliday(string $date, string $name, string $type = Holiday::TYPE_PAID): array
    {
        return [
            'date' => $date,
            'name' => $name,
            'type' => $type,
        ];
    }

    private function easterDate(int $year, int $offsetDays = 0): string
    {
        return CarbonImmutable::createFromTimestamp(easter_date($year))
            ->addDays($offsetDays)
            ->toDateString();
    }

    private function lastWeekdayOfMonth(int $year, int $month, int $weekday): string
    {
        $date = CarbonImmutable::create($year, $month, 1)->endOfMonth();

        while ($date->dayOfWeek !== $weekday) {
            $date = $date->subDay();
        }

        return $date->toDateString();
    }
}
