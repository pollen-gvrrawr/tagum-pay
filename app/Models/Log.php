<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Log extends Model
{
    protected $table = 'logs';
    protected $primaryKey = 'log_id';

    // logs table has its own date column
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'date',
    ];
}
