<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    protected $table = 'members';

    protected $primaryKey = 'member_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name', 'contact_no', 'house_no', 'street', 'barangay', 'city', 'province', 'zip_code'];
}
