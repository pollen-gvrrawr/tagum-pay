<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Loan extends Model
{
    use HasFactory;

    // soft delete
    use SoftDeletes;

    // interest rate in percent
    public const DEFAULT_INTEREST_RATE = 5.00;

    // loan terms in months
    public const TERM_OPTIONS = [3, 6, 12, 18, 24, 36];

    // loan statuses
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

    // amount plus interest
    public static function totalPayable($loanAmount, $interestRate)
    {
        return round($loanAmount * (1 + $interestRate / 100), 2);
    }

    // approved, disbursed, and not fully paid
    public function canReceivePayment()
    {
        return $this->status == 'approved' && $this->date_disbursed != null && $this->outstanding_balance > 0;
    }
}
