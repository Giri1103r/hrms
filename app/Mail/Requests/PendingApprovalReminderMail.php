<?php

namespace App\Mail\Requests;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Daily digest of Attendance / Shift Change requests still pending.
 * $details['role'] is 'approver' (manager, listing requests awaiting their
 * action) or 'requester' (employee, reminded their own request is still
 * awaiting approval).
 */
class PendingApprovalReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    protected $details;

    public function __construct($details)
    {
        $this->details = $details;
        $this->onQueue('email');
    }

    public function build()
    {
        $subject = $this->details['role'] === 'approver'
            ? config('app.name') . ' - Pending ' . $this->details['module'] . ' Approvals'
            : config('app.name') . ' - Your ' . $this->details['module'] . ' Request(s) Awaiting Approval';

        return $this->view('emails.requests.pending_reminder')
            ->subject($subject)
            ->with('details', $this->details);
    }
}
