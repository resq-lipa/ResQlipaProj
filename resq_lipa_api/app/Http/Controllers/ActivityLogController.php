<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'group' => ['nullable', Rule::in(array_keys(ActivityLog::GROUPS))],
            'source' => ['nullable', 'in:web,app,system'],
            'search' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $group = $validated['group'] ?? null;
        $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        $base = ActivityLog::query()
            ->when($validated['source'] ?? null, fn ($q, $source) => $q->where('source', $source))
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->when($validated['search'] ?? null, function ($q, $search) use ($operator) {
                $term = '%' . trim($search) . '%';

                $q->where(function ($inner) use ($operator, $term) {
                    $inner->where('user_name', $operator, $term)
                        ->orWhere('description', $operator, $term)
                        ->orWhere('ip_address', $operator, $term)
                        ->orWhereHas('user', fn ($u) => $u->where('username', $operator, $term));
                });
            });

        $countColumns = ['count(*) as total'];
        foreach (array_keys(ActivityLog::GROUPS) as $key) {
            $countColumns[] = "sum(case when action like '{$key}.%' then 1 else 0 end) as {$key}";
        }
        $counts = (clone $base)->selectRaw(implode(', ', $countColumns))->first();

        $perPage = (int) $request->input('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;

        $logs = (clone $base)
            ->when($group, fn ($q) => $q->where('action', 'like', $group . '.%'))
            ->with('user:id,username')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends($request->query());

        $failedSignInsToday = ActivityLog::where('action', 'auth.login_failed')
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        return view('modules.activity-logs', compact('logs', 'counts', 'group', 'failedSignInsToday'));
    }
}
