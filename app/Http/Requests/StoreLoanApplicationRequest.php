<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanApplicationRequest extends FormRequest
{
    /**
     * Only members with a member profile can apply for a loan.
     */
    public function authorize(): bool
    {
        return $this->user()->member !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'loan_type_id' => ['required', 'integer', Rule::exists('loan_types', 'loan_type_id')],
            'loan_amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.Loan::MIN_AMOUNT, 'max:'.Loan::MAX_AMOUNT],
            'loan_term' => ['required', 'integer', Rule::in(Loan::TERM_OPTIONS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'loan_type_id.required' => 'Please choose a loan type.',
            'loan_type_id.exists' => 'Please choose a loan type from the list.',
            'loan_amount.required' => 'Please enter how much you want to borrow.',
            'loan_amount.decimal' => 'The loan amount can have at most 2 decimal places.',
            'loan_amount.min' => 'The smallest loan you can apply for is ₱'.number_format(Loan::MIN_AMOUNT).'.',
            'loan_amount.max' => 'The largest loan you can apply for is ₱'.number_format(Loan::MAX_AMOUNT).'.',
            'loan_term.required' => 'Please choose how many months you need to pay.',
            'loan_term.in' => 'Please choose a loan term from the list.',
        ];
    }
}
