<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function index()
    {
        // load each member's login account together with the member
        $members = Member::with('user')->orderBy('member_id')->paginate(10);

        // admin.members.index or employee.members.index, depending on who is logged in
        return view(Auth::user()->role.'.members.index', compact('members'));
    }
}
