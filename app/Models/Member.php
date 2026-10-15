<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $table = "members";
    protected $fillable = ["first_name", "middle_name", "last_name", "contact_no", "house_no", "street", "barangay", "city", "province", "zip_code", "acc_status"];
}
