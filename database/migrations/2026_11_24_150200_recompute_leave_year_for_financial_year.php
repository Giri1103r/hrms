<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

use App\Models\OrganizationSetting;

/**
 * leave_request.leave_year used to be the calendar year of from_date; it now
 * means the financial year's start year (see OrganizationSetting). Recompute
 * existing rows so the balance math (LeaveBalance) stays consistent for
 * leave applied before this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('leave_request')->select('id', 'from_date')->get() as $row) {
            if (!$row->from_date) {
                continue;
            }

            DB::table('leave_request')->where('id', $row->id)->update([
                'leave_year' => OrganizationSetting::financialYearStartYear($row->from_date),
            ]);
        }
    }

    public function down(): void
    {
        // Irreversible: the old calendar-year value isn't recoverable once overwritten.
    }
};
