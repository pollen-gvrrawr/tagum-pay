<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\User;

class LogController extends Controller
{
    public function index()
    {
        // newest activity first
        $logs = Log::orderBy('date', 'desc')->paginate(10);
        $users = User::all();

        return view('admin.logs.index', compact('logs', 'users'));
    }
}
