<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected $table = 'members';

    protected $primaryKey = 'member_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name', 'contact_no', 'house_no', 'street', 'barangay', 'city', 'province', 'zip_code'];

    // the login account of this member
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Loans this member has applied for.
     *
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'borrower_id', 'member_id');
    }
}
