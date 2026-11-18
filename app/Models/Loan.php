<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    // flat interest rate (percent) added to every new loan application
    // the loan_types table has no rate column, so every type uses this one
    public const DEFAULT_INTEREST_RATE = 5.00;

    // loan terms (in months) a member can choose from
    public const TERM_OPTIONS = [3, 6, 12, 18, 24, 36];

    // every status a loan can have, in the order a loan moves through them
    public const STATUSES = ['pending', 'approved', 'paid', 'rejected'];

    public const MIN_AMOUNT = 1000;

    public const MAX_AMOUNT = 1000000;

    protected $table = 'loans';

    protected $primaryKey = 'loan_id';

    protected $fillable = [
        'borrower_id',
        'loan_type_id',
        'loan_amount',
        'interest_rate',
        'loan_term',
        'date_applied',
        'date_approved',
        'date_disbursed',
        'outstanding_balance',
        'status',
    ];

    // total the member has to pay back: the amount borrowed plus the flat interest
    public static function totalPayable($loanAmount, $interestRate)
    {
        return round($loanAmount * (1 + $interestRate / 100), 2);
    }

    // only approved loans with money still owed can receive payments
    public function canReceivePayment()
    {
        return $this->status == 'approved' && $this->outstanding_balance > 0;
    }
}
