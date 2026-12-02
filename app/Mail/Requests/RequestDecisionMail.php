<?php

namespace App\Mail\Requests;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when a manager approves or rejects an Attendance or Shift Change
 * request. Used for both the employee and HR copies; $details['module']
 * and $details['decision'] drive the subject/body text.
 */
class RequestDecisionMail extends Mailable implements ShouldQueue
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
        return $this->view('emails.requests.decision')
            ->subject(config('app.name') . ' - ' . $this->details['module'] . ' ' . $this->details['decision'] . ' (' . $this->details['request_no'] . ')')
            ->with('details', $this->details);
    }
}
