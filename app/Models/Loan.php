<?php

namespace App\Models;

use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    /** @use HasFactory<LoanFactory> */
    use HasFactory;

    /**
     * Flat interest rate (percent) added to every new loan application.
     * The loan_types table has no rate column, so every type uses this one.
     */
    public const DEFAULT_INTEREST_RATE = 5.00;

    /**
     * Loan terms (in months) a member can choose from.
     *
     * @var list<int>
     */
    public const TERM_OPTIONS = [3, 6, 12, 18, 24, 36];

    /**
     * Every status a loan can have, in the order a loan moves through them.
     *
     * @var list<string>
     */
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'loan_amount' => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'outstanding_balance' => 'decimal:2',
            'loan_term' => 'integer',
            'date_applied' => 'date',
            'date_approved' => 'date',
            'date_disbursed' => 'date',
        ];
    }

    /**
     * Total the member has to pay back: the amount borrowed plus the flat interest.
     */
    public static function totalPayable(float $loanAmount, float $interestRate): float
    {
        return round($loanAmount * (1 + $interestRate / 100), 2);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'borrower_id', 'member_id');
    }

    /**
     * @return BelongsTo<LoanType, $this>
     */
    public function loanType(): BelongsTo
    {
        return $this->belongsTo(LoanType::class, 'loan_type_id', 'loan_type_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'loan_id', 'loan_id');
    }

    /**
     * Only approved loans with money still owed can receive payments.
     */
    public function canReceivePayment(): bool
    {
        return $this->status === 'approved' && (float) $this->outstanding_balance > 0;
    }
}
