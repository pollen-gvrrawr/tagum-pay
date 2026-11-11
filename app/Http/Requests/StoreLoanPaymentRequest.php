<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLoanPaymentRequest extends FormRequest
{
    /**
     * The validation errors go to their own bag so they show under the loan that was paid.
     *
     * @var string
     */
    protected $errorBag = 'payment';

    /**
     * Members can only pay their own loans.
     */
    public function authorize(): bool
    {
        $member = $this->user()->member;

        return $member !== null && $this->loan()->borrower_id === $member->member_id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:'.$this->loan()->outstanding_balance],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_amount.required' => 'Please enter how much you want to pay.',
            'payment_amount.decimal' => 'The payment can have at most 2 decimal places.',
            'payment_amount.min' => 'The payment must be more than ₱0.',
            'payment_amount.max' => 'You cannot pay more than the remaining balance of ₱'.number_format((float) $this->loan()->outstanding_balance, 2).'.',
        ];
    }

    public function loan(): Loan
    {
        return $this->route('loan');
    }
}
