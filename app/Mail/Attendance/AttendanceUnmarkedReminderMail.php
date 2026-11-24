<?php

namespace App\Mail\Attendance;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Sent the morning after a working day the employee did not mark attendance for. */
class AttendanceUnmarkedReminderMail extends Mailable implements ShouldQueue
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
        return $this->view('emails.attendance.unmarked_reminder')
            ->subject(config('app.name') . ' - Attendance Reminder for ' . $this->details['date'])
            ->with('details', $this->details);
    }
}
