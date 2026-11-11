<?php

namespace App\Models;

use Database\Factories\LoanTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanType extends Model
{
    /** @use HasFactory<LoanTypeFactory> */
    use HasFactory;

    protected $table = 'loan_types';

    protected $primaryKey = 'loan_type_id';

    protected $fillable = [
        'loan_type_name',
        'description',
    ];

    // loans that use this loan type
    public function loans()
    {
        return $this->hasMany(Loan::class, 'loan_type_id', 'loan_type_id');
    }
}
