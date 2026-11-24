<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Single-row, org-wide configuration. Today this only holds the Financial
 * Year start (month/day); every "which year/cycle are we in" calculation
 * elsewhere in the app (Leave credit/reset, year filters) should go through
 * financialYearBounds()/financialYearStartYear() rather than assuming
 * January-December.
 */
class OrganizationSetting extends Model
{
    protected $table = 'organization_settings';

    protected $fillable = [
        'financial_year_start_month',
        'financial_year_start_day',
        'updated_by',
    ];

    /** The single settings row, creating it with sane defaults if it is somehow missing. */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([
            'financial_year_start_month' => 4,
            'financial_year_start_day' => 1,
        ]);
    }

    /**
     * The financial year that contains $date: start (inclusive) and end
     * (inclusive, the day before the next financial year starts).
     */
    public static function financialYearBounds($date = null): array
    {
        $settings = static::current();
        $date = $date ? Carbon::parse($date) : now();

        $start = Carbon::create($date->year, $settings->financial_year_start_month, $settings->financial_year_start_day)->startOfDay();
        if ($date->lt($start)) {
            $start = $start->subYear();
        }

        return [
            'start' => $start,
            'end' => $start->copy()->addYear()->subDay()->endOfDay(),
        ];
    }

    /** The calendar year in which this financial year starts, e.g. 2026 for FY "2026-27". */
    public static function financialYearStartYear($date = null): int
    {
        return static::financialYearBounds($date)['start']->year;
    }

    /** Bounds of the financial year that starts in calendar year $startYear (the "leave_year" value). */
    public static function financialYearBoundsForStartYear(int $startYear): array
    {
        $settings = static::current();
        $start = Carbon::create($startYear, $settings->financial_year_start_month, $settings->financial_year_start_day)->startOfDay();

        return [
            'start' => $start,
            'end' => $start->copy()->addYear()->subDay()->endOfDay(),
        ];
    }

    /** "2026-27" style label for the financial year containing $date. */
    public static function financialYearLabel($date = null): string
    {
        $start = static::financialYearStartYear($date);

        return $start . '-' . substr((string) ($start + 1), -2);
    }

    /** Whether the configured financial year simply runs January-December (no real offset). */
    public static function isCalendarYear(): bool
    {
        $settings = static::current();

        return (int) $settings->financial_year_start_month === 1 && (int) $settings->financial_year_start_day === 1;
    }
}
