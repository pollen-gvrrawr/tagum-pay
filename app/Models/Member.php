<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $table = 'members';

    protected $primaryKey = 'member_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name', 'contact_no', 'house_no', 'street', 'barangay', 'city', 'province', 'zip_code'];

    // the login account of this member
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
