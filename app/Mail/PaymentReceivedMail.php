<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PaymentReceivedMail extends Mailable
{
    // first_name and loan_type_name of the borrower
    public $borrower;

    public $loan;

    public $payment;

    public function __construct($borrower, $loan, $payment)
    {
        $this->borrower = $borrower;
        $this->loan = $loan;
        $this->payment = $payment;
    }

    public function envelope()
    {
        if ($this->loan->status == 'paid') {
            $subject = 'Your TagumPay loan is fully paid';
        } else {
            $subject = 'We received your TagumPay payment';
        }

        return new Envelope(subject: $subject);
    }

    public function content()
    {
        return new Content(markdown: 'mail.payment-received');
    }
}
