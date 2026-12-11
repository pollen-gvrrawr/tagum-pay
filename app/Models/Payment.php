<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use HasFactory;

    // soft delete
    use SoftDeletes;

    protected $table = 'payments';

    protected $primaryKey = 'payment_id';

    protected $fillable = [
        'loan_id',
        'payment_amount',
        'payment_date',
        'receipt',
    ];
}
