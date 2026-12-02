<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

use App\Mail\Attendance\AttendanceUnmarkedReminderMail;
use App\Models\Attendance\AttendanceRequest;
use App\Models\Leave\LeaveRequest;
use App\Models\User;

/**
 * Daily reminder to any active employee who did not mark attendance for the
 * previous working day. Skipped entirely when yesterday was a weekend or
 * holiday, and skipped per-employee when they are on leave that day.
 */
class SendAttendanceUnmarkedReminders extends Command
{
    protected $signature = 'attendance:remind-unmarked';

    protected $description = 'Email employees who did not mark attendance for the previous working day';

    public function handle(): int
    {
        $yesterday = now()->subDay()->format('Y-m-d');

        // The server triggers this via a repeatedly-pinged HTTP endpoint rather than
        // a real cron schedule, so guard against sending the same day's reminders twice.
        if (!Cache::add('attendance_remind_unmarked:' . $yesterday, true, now()->endOfDay())) {
            $this->info('Already run for this date.');
            return self::SUCCESS;
        }

        if (!AttendanceRequest::isWorkingDay($yesterday)) {
            $this->info("$yesterday was not a working day, nothing to remind.");
            return self::SUCCESS;
        }

        $employees = DB::table('masters_employee')
            ->where('trash', 'NO')
            ->where('status', 1)
            ->where(function ($q) use ($yesterday) {
                $q->whereNull('joining_date')->orWhere('joining_date', '<=', $yesterday);
            })
            ->get(['id', 'emp_id', 'emp_name', 'login_id']);

        $marked = AttendanceRequest::where('attendance_date', $yesterday)
            ->whereIn('request_status', [AttendanceRequest::PENDING, AttendanceRequest::APPROVED])
            ->pluck('employee_id')
            ->all();

        $onLeave = LeaveRequest::whereIn('leave_status', [LeaveRequest::PENDING, LeaveRequest::CONFIRMED])
            ->where('from_date', '<=', $yesterday)
            ->where('to_date', '>=', $yesterday)
            ->pluck('employee_id')
            ->all();

        $sent = 0;

        foreach ($employees as $employee) {
            if (in_array($employee->id, $marked, true) || in_array($employee->id, $onLeave, true)) {
                continue;
            }

            $userId = AttendanceRequest::userIdForEmployee($employee);
            if (!$userId) {
                continue;
            }

            $user = User::find($userId);
            if (!$user || !$user->email) {
                continue;
            }

            Mail::to($user->email)->queue(new AttendanceUnmarkedReminderMail([
                'recipient_name' => $user->name,
                'date' => Displaydateformat($yesterday),
                'mark_url' => admin_url('attendance-management/daily-attendance/add'),
            ]));

            $sent++;
        }

        $this->info("Queued $sent unmarked-attendance reminder(s) for $yesterday.");
        return self::SUCCESS;
    }
}
