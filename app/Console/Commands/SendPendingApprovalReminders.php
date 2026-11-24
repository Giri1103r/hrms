<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

use App\Mail\Requests\PendingApprovalReminderMail;
use App\Models\Attendance\AttendanceRequest;
use App\Models\Shift\ShiftChangeRequest;
use App\Models\User;

/**
 * Daily digest, to both the approving manager and the requester, of
 * Attendance and Shift Change requests that are still pending a decision.
 */
class SendPendingApprovalReminders extends Command
{
    protected $signature = 'requests:remind-pending-approval';

    protected $description = 'Email managers and requesters about Attendance / Shift Change requests still awaiting approval';

    public function handle(): int
    {
        // The server triggers this via a repeatedly-pinged HTTP endpoint rather than
        // a real cron schedule, so guard against sending the same day's reminders twice.
        if (!Cache::add('requests_remind_pending_approval:' . now()->format('Y-m-d'), true, now()->endOfDay())) {
            $this->info('Already run for today.');
            return self::SUCCESS;
        }

        $this->remindModule(
            AttendanceRequest::pendingAll(),
            'Attendance',
            fn ($row) => Displaydateformat($row->attendance_date) . ' (' . (AttendanceRequest::TYPE_LABELS[$row->attendance_type] ?? '-') . ')',
            fn ($row) => admin_url('attendance-management/daily-attendance/view/' . encryptId($row->id))
        );

        $this->remindModule(
            ShiftChangeRequest::pendingAll(),
            'Shift Change',
            fn ($row) => ShiftChangeRequest::shiftName($row->current_shift_id) . ' -> ' . ShiftChangeRequest::shiftName($row->requested_shift_id),
            fn ($row) => admin_url('shift-management/shift-change-request/view/' . encryptId($row->id))
        );

        return self::SUCCESS;
    }

    private function remindModule(Collection $rows, string $moduleLabel, callable $detail, callable $link): void
    {
        if ($rows->isEmpty()) {
            $this->info("No pending $moduleLabel requests.");
            return;
        }

        $toItems = fn (Collection $items) => $items->map(fn ($row) => [
            'request_no' => $row->request_no,
            'employee_name' => $row->emp_name,
            'detail' => $detail($row),
            'link' => $link($row),
        ])->all();

        $sent = 0;

        foreach ($rows->groupBy('approver_user_id') as $approverId => $items) {
            $user = $approverId ? User::find($approverId) : null;
            if (!$user || !$user->email) {
                continue;
            }

            Mail::to($user->email)->queue(new PendingApprovalReminderMail([
                'recipient_name' => $user->name,
                'module' => $moduleLabel,
                'role' => 'approver',
                'items' => $toItems($items),
            ]));
            $sent++;
        }

        foreach ($rows->groupBy('created_by') as $creatorId => $items) {
            $user = $creatorId ? User::find($creatorId) : null;
            if (!$user || !$user->email) {
                continue;
            }

            Mail::to($user->email)->queue(new PendingApprovalReminderMail([
                'recipient_name' => $user->name,
                'module' => $moduleLabel,
                'role' => 'requester',
                'items' => $toItems($items),
            ]));
            $sent++;
        }

        $this->info("Queued $sent pending-$moduleLabel reminder digest(s).");
    }
}
