<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;

class LogController extends Controller
{
    // every logged action, newest first, filtered by a search word and a from / to date
    public function index(Request $request)
    {
        $search = trim((string) $request->search);

        // bad dates in the URL are ignored, so a mistyped link still shows the table
        $from = null;
        if ($request->from && strtotime($request->from)) {
            $from = date('Y-m-d', strtotime($request->from));
        }

        $to = null;
        if ($request->to && strtotime($request->to)) {
            $to = date('Y-m-d', strtotime($request->to));
        }

        // if the dates were picked the wrong way around, swap them
        if ($from && $to && $from > $to) {
            $oldFrom = $from;
            $from = $to;
            $to = $oldFrom;
        }

        // LOWER() on both sides makes the search ignore upper and lower case
        $searchWord = '%'.mb_strtolower($search).'%';

        // joined so the table can show and search the user who did each action
        $logs = Log::leftJoin('users', 'users.user_id', '=', 'logs.user_id')
            ->select('logs.*', 'users.first_name', 'users.last_name', 'users.username', 'users.role')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(logs.action) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.username) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.last_name) LIKE ?', [$searchWord])))
            ->when($from, fn ($query) => $query->whereDate('logs.date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('logs.date', '<=', $to))
            ->orderBy('logs.date', 'desc')
            ->orderBy('logs.log_id', 'desc')
            // withQueryString() keeps the search and dates in the page 2, 3, ... links
            ->paginate(10)
            ->withQueryString();

        return view('admin.logs.index', compact('logs', 'search', 'from', 'to'));
    }
}
