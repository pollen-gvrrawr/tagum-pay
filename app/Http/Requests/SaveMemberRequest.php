<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the add and edit member forms. The rules match the registration form.
 */
class SaveMemberRequest extends FormRequest
{
    /**
     * Access is handled by the role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Member|null $member */
        $member = $this->route('member');

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'house_no' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'zip_code' => ['required', 'digits:4'],
            // optional: a member-role login account that is not linked to another member yet
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'user_id')->where('role', 'member'),
                Rule::unique('members', 'user_id')->ignore($member?->member_id, 'member_id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_no.regex' => 'The contact number must be a valid PH mobile number, e.g. 09171234567 or +639171234567.',
            'user_id.exists' => 'Please choose a member account from the list.',
            'user_id.unique' => 'That account is already linked to another member.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contact_no' => 'contact number',
            'house_no' => 'house number',
            'zip_code' => 'ZIP code',
            'user_id' => 'login account',
        ];
    }
}
