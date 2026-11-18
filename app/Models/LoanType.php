<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoanType extends Model
{
    use HasFactory;

    // soft delete
    use SoftDeletes;

    protected $table = 'loan_types';

    protected $primaryKey = 'loan_type_id';

    protected $fillable = [
        'loan_type_name',
        'description',
    ];
}
