<?php

namespace App\Http\Controllers;

use App\Models\Member;

class MemberController extends Controller
{
    public function index()
    {
        // load each member's login account together with the member
        $members = Member::with('user')->orderBy('member_id')->paginate(10);

        return view('members.index', compact('members'));
    }
}
