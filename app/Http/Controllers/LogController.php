<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;

class LogController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'log_id' => ['logs.log_id'],
        'user' => ['users.last_name', 'users.first_name'],
        'role' => ['users.role'],
        'action' => ['logs.action'],
        'date' => ['logs.date'],
    ];

    // activity logs with search and date filter
    public function index(Request $request)
    {
        $search = trim((string) $request->search);

        // newest first by default
        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'date';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'desc';

        // ignore invalid dates
        $from = null;
        if ($request->from && strtotime($request->from)) {
            $from = date('Y-m-d', strtotime($request->from));
        }

        $to = null;
        if ($request->to && strtotime($request->to)) {
            $to = date('Y-m-d', strtotime($request->to));
        }

        // swap dates if reversed
        if ($from && $to && $from > $to) {
            $oldFrom = $from;
            $from = $to;
            $to = $oldFrom;
        }

        // search ignores upper/lower case
        $searchWord = '%'.mb_strtolower($search).'%';

        // get the user of each log
        $query = Log::leftJoin('users', 'users.user_id', '=', 'logs.user_id')
            ->select('logs.*', 'users.first_name', 'users.last_name', 'users.username', 'users.role', 'users.deleted_at as user_deleted_at')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(logs.action) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.username) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.last_name) LIKE ?', [$searchWord])))
            ->when($from, fn ($query) => $query->whereDate('logs.date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('logs.date', '<=', $to));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // keep filters when changing pages
        $logs = $query->orderBy('logs.log_id', $direction)->paginate(10)->withQueryString();

        return view('admin.logs.index', compact('logs', 'search', 'from', 'to', 'sort', 'direction'));
    }
}
