@extends('layouts.app')

@section('content')

@php
    $tabs = ['' => ['label' => 'All', 'count' => $counts->total]];
    foreach (\App\Models\ActivityLog::GROUPS as $key => $label) {
        $tabs[$key] = ['label' => $label, 'count' => $counts->{$key}];
    }
    $tabUrl = fn (string $key) => url('/activity-logs') . '?' . http_build_query(array_filter([
        'group' => $key ?: null,
        'search' => request('search'),
        'source' => request('source'),
        'date_from' => request('date_from'),
        'date_to' => request('date_to'),
        'per_page' => request('per_page'),
    ]));

    $groupStyles = [
        'auth' => 'bg-sky-50 text-sky-800',
        'account' => 'bg-violet-50 text-violet-800',
        'report' => 'bg-emerald-50 text-emerald-800',
        'settings' => 'bg-amber-50 text-amber-800',
    ];
    $fieldLabels = [
        'full_name' => 'Name',
        'username' => 'Username',
        'email' => 'Email',
        'phone_number' => 'Phone number',
        'barangay' => 'Barangay',
        'role' => 'Role',
    ];
    $filterLabels = [
        'date_from' => 'from',
        'date_to' => 'to',
        'category' => 'category',
        'barangay' => 'barangay',
        'status' => 'status',
    ];
@endphp

<div class="sticky top-0 z-20 -mx-4 bg-slate-100 px-4 pt-5 pb-4 max-lg:static lg:-mx-8 lg:px-8 lg:pt-8 lg:pb-5">

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">Activity Logs</h1>
            <p class="text-slate-500">Who did what and when, on the web portal and the mobile app</p>
        </div>
        @if($failedSignInsToday > 0)
            <a href="{{ url('/activity-logs') . '?' . http_build_query(['group' => 'auth', 'search' => 'Failed sign-in', 'date_from' => now()->toDateString()]) }}"
               class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-100">
                <i data-feather="shield" class="h-4 w-4"></i>
                {{ number_format($failedSignInsToday) }} failed sign-in{{ $failedSignInsToday === 1 ? '' : 's' }} today
            </a>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <form method="GET" action="/activity-logs" class="flex flex-wrap items-center gap-3">
            @if($group)
                <input type="hidden" name="group" value="{{ $group }}">
            @endif
            <div class="relative min-w-70 flex-3">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input
                    type="text"
                    name="search"
                    class="w-full rounded-xl border border-slate-300 py-2.5 pl-11 pr-4 text-sm text-slate-700 shadow-sm transition focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                    placeholder="Search by name, username, details, or IP address..."
                    value="{{ request('search') }}"
                >
            </div>

            <select name="source" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                <option value="">Web and app</option>
                <option value="web" {{ request('source') === 'web' ? 'selected' : '' }}>Web portal</option>
                <option value="app" {{ request('source') === 'app' ? 'selected' : '' }}>Mobile app</option>
            </select>

            <div class="flex w-full items-center gap-2 text-sm text-slate-500 sm:w-auto">
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
                <span>to</span>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100">
            </div>

            <button type="submit" style="border-radius: 0.5rem;" class="appearance-none rounded-xl bg-[#6B0013] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#50000f]">
                Filter
            </button>
            @if(request()->hasAny(['search', 'source', 'date_from', 'date_to']))
                <a href="{{ url('/activity-logs') . ($group ? '?group=' . $group : '') }}" class="text-sm font-semibold text-slate-500 hover:text-[#6B0013]">Clear</a>
            @endif
        </form>

        @if($errors->any())
            <p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif

        <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
            @foreach($tabs as $key => $tab)
                <a href="{{ $tabUrl($key) }}"
                   class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 font-semibold transition
                        {{ ($group ?? '') === $key ? 'bg-[#6B0013] text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $tab['label'] }}
                    <span class="rounded-full px-2 py-0.5 text-xs font-extrabold {{ ($group ?? '') === $key ? 'bg-white/20' : 'bg-white text-slate-700' }}">{{ number_format((int) $tab['count']) }}</span>
                </a>
            @endforeach

            <div class="ml-auto flex items-center gap-2">
                <label for="perPageSelect" class="text-xs font-semibold text-slate-500">Show</label>
                <select
                    id="perPageSelect"
                    onchange="changePerPage(this.value)"
                    class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-semibold text-slate-600 focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100"
                >
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ (int) request('per_page', 25) === $size ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

</div>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-lg shadow-slate-200/60">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-200 text-xs font-bold uppercase text-slate-500">
                <tr class="divide-x divide-slate-100">
                    <th class="px-5 py-3">Date &amp; Time</th>
                    <th class="px-5 py-3">User</th>
                    <th class="px-5 py-3">Action</th>
                    <th class="px-5 py-3">Details</th>
                    <th class="px-5 py-3">Source</th>
                    <th class="px-5 py-3">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    @php
                        $groupKey = explode('.', $log->action)[0];
                        $isFailure = $log->action === 'auth.login_failed';
                        $props = $log->properties ?? [];
                    @endphp
                    <tr class="divide-x divide-slate-100 align-top hover:bg-slate-50">
                        <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                            <div class="font-semibold">{{ $log->created_at?->format('M d, Y') }}</div>
                            <small class="text-slate-400">{{ $log->created_at?->format('h:i:s A') }}</small>
                        </td>
                        <td class="px-5 py-4">
                            @if($log->user_name)
                                <div class="font-semibold text-slate-800">{{ $log->user_name }}</div>
                                <small class="block text-slate-400">
                                    @if($log->user?->username)&#64;{{ $log->user->username }} &middot; @elseif($log->user_id === null)Account deleted &middot; @endif{{ ucfirst($log->user_role ?? '') }}
                                </small>
                            @else
                                <div class="font-semibold text-slate-500">Unknown account</div>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $isFailure ? 'bg-red-50 text-red-700' : ($groupStyles[$groupKey] ?? 'bg-slate-100 text-slate-700') }}">
                                {{ $log->actionLabel() }}
                            </span>
                        </td>
                        <td class="max-w-md px-5 py-4 text-slate-700">
                            <p>{{ $log->description }}</p>
                            @foreach(($props['changes'] ?? []) as $field => $change)
                                <small class="block text-slate-500">
                                    {{ $fieldLabels[$field] ?? $field }}: {{ ($change['from'] ?? '') !== '' && $change['from'] !== null ? $change['from'] : '(empty)' }} &rarr; {{ ($change['to'] ?? '') !== '' && $change['to'] !== null ? $change['to'] : '(empty)' }}
                                </small>
                            @endforeach
                            @if(! empty($props['photo_changed']))
                                <small class="block text-slate-500">Profile photo changed</small>
                            @endif
                            @if(! empty($props['password_changed']))
                                <small class="block text-slate-500">Password changed</small>
                            @endif
                            @if(! empty($props['remarks']))
                                <small class="block text-slate-500">Remarks: {{ $props['remarks'] }}</small>
                            @endif
                            @if(! empty($props['filters']))
                                <small class="block text-slate-500">
                                    Filters: {{ collect($props['filters'])->map(fn ($value, $key) => ($filterLabels[$key] ?? $key) . ' ' . $value)->implode(', ') }}
                                </small>
                            @endif
                            @if($isFailure && ! empty($props['login']))
                                <small class="block text-slate-500">Username/email entered: {{ $props['login'] }}</small>
                            @endif
                            @if(! empty($props['legacy_client']))
                                <small class="block font-semibold text-amber-700">Older app version: identity not verified</small>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                            {{ ['web' => 'Web portal', 'app' => 'Mobile app', 'system' => 'System'][$log->source] ?? $log->source }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500">{{ $log->ip_address ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-16 text-center">
                            <h5 class="mb-1 font-extrabold text-slate-700">No activity found</h5>
                            <p class="text-slate-500">Sign-ins, account changes, report updates, and exports will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($logs->hasPages())
    <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-200/60">
        {{ $logs->links('vendor.pagination.resq-lipa') }}
    </div>
@endif

<script>
    function changePerPage(value) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', value);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }
</script>

@endsection
