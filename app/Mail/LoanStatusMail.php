<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoanStatusMail extends Mailable
{
    // approved, rejected or disbursed
    public $type;

    // first_name and loan_type_name of the borrower
    public $borrower;

    public $loan;

    // monthly payments, only sent when the money is released
    public $schedule;

    public function __construct($type, $borrower, $loan, $schedule = [])
    {
        $this->type = $type;
        $this->borrower = $borrower;
        $this->loan = $loan;
        $this->schedule = $schedule;
    }

    public function envelope()
    {
        if ($this->type == 'approved') {
            $subject = 'Your TagumPay loan was approved';
        } elseif ($this->type == 'rejected') {
            $subject = 'Update on your TagumPay loan application';
        } else {
            $subject = 'Your TagumPay loan money has been released';
        }

        return new Envelope(subject: $subject);
    }

    public function content()
    {
        return new Content(markdown: 'mail.loan-status');
    }
}
