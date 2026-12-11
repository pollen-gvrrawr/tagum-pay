<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PaymentReminderMail extends Mailable
{
    // due soon or overdue
    public $type;

    // first_name and loan_type_name of the borrower
    public $borrower;

    public $loan;

    // the next month that still needs a payment
    public $nextDue;

    // unpaid amount from months that are past their due date
    public $overdueAmount;

    public function __construct($type, $borrower, $loan, $nextDue, $overdueAmount)
    {
        $this->type = $type;
        $this->borrower = $borrower;
        $this->loan = $loan;
        $this->nextDue = $nextDue;
        $this->overdueAmount = $overdueAmount;
    }

    public function envelope()
    {
        if ($this->type == 'overdue') {
            $subject = 'Your TagumPay payment is overdue';
        } else {
            $subject = 'Your TagumPay payment is due soon';
        }

        return new Envelope(subject: $subject);
    }

    public function content()
    {
        return new Content(markdown: 'mail.payment-reminder');
    }
}
