<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Reads the filter and sort options from the query string of the staff loans and payments tables.
 *
 * Bad values (a made-up status, a broken date, an unknown column) are ignored instead of
 * failing, so a mistyped link still shows the table.
 */
class LoanTableFilterRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    public const PERIODS = ['week', 'month', 'year'];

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
        return [];
    }

    public function loanTypeId(): ?int
    {
        $loanTypeId = $this->query('loan_type');

        return is_string($loanTypeId) && ctype_digit($loanTypeId) ? (int) $loanTypeId : null;
    }

    public function status(): ?string
    {
        return in_array($this->query('status'), Loan::STATUSES, true) ? $this->query('status') : null;
    }

    /**
     * "week", "month", "year", or null for all time.
     */
    public function period(): ?string
    {
        return in_array($this->query('period'), self::PERIODS, true) ? $this->query('period') : null;
    }

    /**
     * The day that picks which week, month, or year to show. Defaults to today.
     */
    public function periodDate(): Carbon
    {
        $date = $this->query('date');

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return today();
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (Throwable) {
            return today();
        }
    }

    /**
     * First and last day of the chosen week, month, or year, or null for all time.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function periodRange(): ?array
    {
        $date = $this->periodDate();

        return match ($this->period()) {
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()->startOfDay()],
            'month' => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()->startOfDay()],
            'year' => [$date->copy()->startOfYear(), $date->copy()->endOfYear()->startOfDay()],
            default => null,
        };
    }

    /**
     * The column to sort by, if it is one of the allowed ones.
     *
     * @param  list<string>  $sortableColumns
     */
    public function sortColumn(array $sortableColumns, string $default): string
    {
        return in_array($this->query('sort'), $sortableColumns, true) ? $this->query('sort') : $default;
    }

    public function sortDirection(string $default): string
    {
        return in_array($this->query('direction'), ['asc', 'desc'], true) ? $this->query('direction') : $default;
    }
}
