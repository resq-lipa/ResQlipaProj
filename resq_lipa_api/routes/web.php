<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\UserController;
use App\Models\ActivityLog;
use App\Models\AiTrainingSample;
use App\Models\IncidentReport;
use App\Models\User;
use App\Services\DashboardReportExportService;

/*
|--------------------------------------------------------------------------
| Public Routes (No Login Required)
|--------------------------------------------------------------------------
*/

// Public landing page. Numbers are live but the page still loads if the
// database is unavailable.
Route::get('/', function () {
    $stats = ['reports' => 0, 'resolved' => 0, 'barangays' => 0];

    try {
        $stats['reports'] = IncidentReport::count();
        $stats['resolved'] = IncidentReport::where('status', 'resolved')->count();
        $stats['barangays'] = IncidentReport::query()
            ->selectRaw('COUNT(DISTINCT COALESCE(assigned_barangay, barangay)) as total')
            ->value('total') ?? 0;
    } catch (\Throwable $e) {
        report($e);
    }

    return view('landing', compact('stats'));
});

Route::get('/login', [UserController::class, 'loginPage']);
Route::post('/login', [UserController::class, 'webLogin']);

Route::get('/forgot-password', [UserController::class, 'forgotPasswordPage']);
Route::post('/forgot-password', [UserController::class, 'sendResetOtp']);

Route::get('/forgot-password/verify', [UserController::class, 'forgotPasswordVerifyPage']);
Route::post('/forgot-password/reset', [UserController::class, 'resetPassword']);

/*
|--------------------------------------------------------------------------
| Logged-in Users (Admin + Official)
|--------------------------------------------------------------------------
*/

Route::middleware('auth.session')->group(function () {

    // Live updates: every portal page polls this (see layouts/app.blade.php).
    Route::get('/live/stamp', fn (\App\Services\LiveSyncService $sync) => response()->json([
        'stamp' => $sync->portalStamp(),
    ]));

    // The notification bell in the header.
    Route::get('/notifications/feed', [\App\Http\Controllers\WebNotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [\App\Http\Controllers\WebNotificationController::class, 'open'])->whereNumber('id')->name('notifications.open');
    Route::post('/notifications/read-all', [\App\Http\Controllers\WebNotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/dashboard', function (Request $request) {
        $reportFilters = app(\App\Services\ReportFilters::class)->fromRequest($request);
        $categoryOptions = $reportFilters->categoryOptions;
        $barangayOptions = $reportFilters->barangayOptions;
        $rangeStart = $reportFilters->rangeStart;
        $rangeEnd = $reportFilters->rangeEnd;

        $rangeDays = (int) max(1, $rangeStart->copy()->startOfDay()->diffInDays($rangeEnd->copy()->startOfDay()) + 1);


        $averageResolutionMinutes = function ($query): ?float {
            $reports = $query
                ->where('status', 'resolved')
                ->whereNotNull('status_updated_at')
                ->get(['created_at', 'status_updated_at'])
                ->filter(fn (IncidentReport $report) => $report->created_at && $report->status_updated_at);

            if ($reports->isEmpty()) {
                return null;
            }

            return round($reports->avg(
                fn (IncidentReport $report) => abs($report->created_at->diffInMinutes($report->status_updated_at))
            ), 1);
        };

        $formatMinutes = function (?float $minutes): string {
            if ($minutes === null) {
                return 'N/A';
            }

            if ($minutes < 60) {
                return number_format($minutes, 1) . 'm';
            }

            return number_format($minutes / 60, 1) . 'h';
        };

        $formatLabel = fn (?string $value): string => $value
            ? ucwords(str_replace(['_', '-'], ' ', $value))
            : 'Unspecified';

        $filters = $reportFilters->filters;
        $baseQuery = fn ($start, $end) => $reportFilters->query($start, $end);

        $totalInRange = $baseQuery($rangeStart, $rangeEnd)->count();

        $activeIncidents = $baseQuery($rangeStart, $rangeEnd)
            ->whereIn('status', ['pending', 'reviewing'])
            ->count();

        $resolvedInRange = $baseQuery($rangeStart, $rangeEnd)
            ->where('status', 'resolved')
            ->count();

        $avgResolutionInRange = $averageResolutionMinutes($baseQuery($rangeStart, $rangeEnd));

        $incidentSelectColumns = ['id', 'reference_number', 'category', 'barangay', 'assigned_barangay', 'status', 'created_at'];
        if (Schema::hasColumn('incident_reports', 'priority')) {
            $incidentSelectColumns[] = 'priority';
        }

        $reportsInRange = $baseQuery($rangeStart, $rangeEnd)
            ->orderBy('created_at')
            ->get($incidentSelectColumns);

        $isSingleDay = $rangeDays === 1;
        $trendCounts = $isSingleDay ? array_fill(0, 24, 0) : array_fill(0, $rangeDays, 0);
        foreach ($reportsInRange as $report) {
            if ($isSingleDay) {
                $trendCounts[(int) $report->created_at->format('G')]++;
                continue;
            }

            $dayIndex = (int) $rangeStart->copy()->startOfDay()->diffInDays($report->created_at->copy()->startOfDay());
            if (array_key_exists($dayIndex, $trendCounts)) {
                $trendCounts[$dayIndex]++;
            }
        }

        $maxTrendCount = max($trendCounts) ?: 1;
        $trendDivisor = max(1, count($trendCounts) - 1);
        $trendPoints = collect($trendCounts)
            ->map(function (int $count, int $index) use ($maxTrendCount, $trendDivisor) {
                $x = 40 + (($index / $trendDivisor) * 700);
                $y = 180 - (($count / $maxTrendCount) * 150);

                return round($x, 1) . ',' . round($y, 1);
            })
            ->implode(' ');

        $trendMarkers = collect($trendCounts)
            ->map(fn (int $count, int $index) => [
                'x' => round(40 + (($index / $trendDivisor) * 700), 1),
                'y' => round(180 - (($count / $maxTrendCount) * 150), 1),
            ])
            ->values();

        $trendLabels = $isSingleDay
            ? [
                ['x' => 40, 'label' => '00:00'],
                ['x' => 160, 'label' => '04:00'],
                ['x' => 280, 'label' => '08:00'],
                ['x' => 400, 'label' => '12:00'],
                ['x' => 520, 'label' => '16:00'],
                ['x' => 640, 'label' => '20:00'],
                ['x' => 720, 'label' => '24:00'],
            ]
            : [
                ['x' => 40, 'label' => $rangeStart->format('M d')],
                ['x' => 360, 'label' => $rangeStart->copy()->addDays((int) floor(($rangeDays - 1) / 2))->format('M d')],
                ['x' => 700, 'label' => $rangeEnd->format('M d')],
            ];

        $categoryColors = [
            '#ef4444',
            '#f59e0b',
            '#ec4899',
            '#8b5cf6',
            '#f97316',
            '#14b8a6',
            '#4f8cff',
        ];

        $categoryCounts = $reportsInRange
            ->groupBy(fn (IncidentReport $report) => $formatLabel($report->category))
            ->map->count()
            ->sortDesc();

        $categoryTotal = max($categoryCounts->sum(), 1);
        $categoryStart = 0;
        $categoryChart = $categoryCounts
            ->take(7)
            ->values()
            ->map(function (int $count, int $index) use (&$categoryStart, $categoryTotal, $categoryColors, $categoryCounts) {
                $label = $categoryCounts->keys()->get($index);
                $percentage = ($count / $categoryTotal) * 100;
                $end = $categoryStart + $percentage;
                $color = $categoryColors[$index % count($categoryColors)];

                $item = [
                    'label' => $label,
                    'count' => $count,
                    'color' => $color,
                    'gradient' => "{$color} {$categoryStart}% {$end}%",
                ];

                $categoryStart = $end;

                return $item;
            });

        $categoryGradient = $categoryChart->isEmpty()
            ? '#e2e8f0 0 100%'
            : $categoryChart->pluck('gradient')->implode(', ');

        $barangayCounts = $reportsInRange
            ->groupBy(fn (IncidentReport $report) => $formatLabel($report->assigned_barangay ?: $report->barangay))
            ->map->count()
            ->sortDesc()
            ->take(5);

        $maxBarangayCount = max($barangayCounts->max() ?: 0, 1);
        $barangayChart = $barangayCounts
            ->map(fn (int $count, string $label) => [
                'label' => $label,
                'count' => $count,
                'height' => max(18, round(($count / $maxBarangayCount) * 190, 1)),
            ])
            ->values();

        $recentIncidents = $baseQuery($rangeStart, $rangeEnd)
            ->orderByDesc('created_at')
            ->limit(4)
            ->get($incidentSelectColumns);


        $dashboardStats = [
            'last_updated' => now()->format('M d, Y h:i A'),
            'range_label' => $reportFilters->rangeLabel(),
            'total_reports' => $totalInRange,
            'active_incidents' => $activeIncidents,
            'avg_resolution_time' => $formatMinutes($avgResolutionInRange),
            'resolved_reports' => $resolvedInRange,
            'trend_title' => $isSingleDay ? 'Incident Trends (24 Hours)' : 'Incident Trends by Day',
            'trend_counts' => $trendCounts,
            'trend_markers' => $trendMarkers,
            'trend_labels' => $trendLabels,
            'trend_points' => $trendPoints,
            'max_trend_count' => $maxTrendCount,
            'category_chart' => $categoryChart,
            'category_gradient' => $categoryGradient,
            'barangay_chart' => $barangayChart,
            'recent_incidents' => $recentIncidents,
        ];

        $filterOptions = [
            'categories' => $categoryOptions,
            'barangays' => $barangayOptions,
            'statuses' => ['pending', 'reviewing', 'resolved', 'dismissed'],
        ];

        $selectedFilters = [
            'all_dates' => $reportFilters->allDates,
            'official_barangay' => app(\App\Services\ReportScope::class)->barangay(),
            'date_from' => $reportFilters->allDates ? '' : $rangeStart->toDateString(),
            'date_to' => $reportFilters->allDates ? '' : $rangeEnd->toDateString(),
            'category' => $filters['category'],
            'barangay' => $filters['barangay'],
            'status' => $filters['status'],
        ];

        $outlook = app(\App\Services\ForecastService::class)->outlook();

        return view('modules.dashboard', compact('dashboardStats', 'filterOptions', 'selectedFilters', 'outlook'));
    });

    $logExport = fn (Request $request, string $format) => ActivityLog::record(
        'report.exported',
        "Exported the incident reports as {$format}.",
        properties: array_filter([
            'format' => $format,
            'filters' => array_filter($request->only(['date_from', 'date_to', 'category', 'barangay', 'status'])),
        ]),
    );

    Route::get('/dashboard/export/pdf', function (Request $request, DashboardReportExportService $exporter) use ($logExport) {
        $data = $exporter->build($request);
        $filename = 'resq-lipa-reports-' . now()->format('Ymd-His') . '.pdf';
        $logExport($request, 'PDF');

        return response($exporter->pdf($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    })->name('dashboard.export.pdf');

    Route::get('/dashboard/export/excel', function (Request $request, DashboardReportExportService $exporter) use ($logExport) {
        $data = $exporter->build($request);
        $filename = 'resq-lipa-reports-' . now()->format('Ymd-His') . '.xlsx';
        $logExport($request, 'Excel');

        return response($exporter->excel($data), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    })->name('dashboard.export.excel');

    Route::get('/incidents', function (Request $request) {
        $filters = app(\App\Services\ReportListFilters::class)->fromRequest($request);
        $query = $filters->apply(app(\App\Services\ReportScope::class)->apply(IncidentReport::query()));

        if ($request->filled('search')) {
            $operator = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $term = '%' . trim((string) $request->search) . '%';

            $query->where(function ($q) use ($operator, $term) {
                $q->where('reference_number', $operator, $term)
                    ->orWhere('category', $operator, $term)
                    ->orWhere('ai_category', $operator, $term)
                    ->orWhere('manual_location', $operator, $term)
                    ->orWhere('place_name', $operator, $term)
                    ->orWhere('barangay', $operator, $term)
                    ->orWhere('reporter_name', $operator, $term);
            });
        }

        // Same page sizes as the Users module.
        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $incidents = $query->orderByDesc('created_at')
            ->paginate($perPage)
            ->appends($request->query());

        return view('modules.incidents', compact('incidents', 'filters'));
    })->name('incidents.index');

    // Reports taken out of the active queue: dismissed by an official or
    // automatically, plus anything the AI flagged as a false report.
    Route::get('/dismissed-reports', function (Request $request) {
        $validated = $request->validate([
            'type' => ['nullable', 'in:all,false,dismissed'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $type = $validated['type'] ?? 'all';

        $base = app(\App\Services\ReportScope::class)->apply(IncidentReport::query())->where(function ($q) {
            $q->where('status', 'dismissed')->orWhere('is_flagged_false', true);
        });

        $counts = (clone $base)
            ->selectRaw('count(*) as total')
            ->selectRaw('count(*) filter (where is_flagged_false = true) as flagged_false')
            ->selectRaw("count(*) filter (where status = 'dismissed') as dismissed")
            ->first();

        $filters = app(\App\Services\ReportListFilters::class)->fromRequest($request, fn ($q) => $q->where(
            fn ($w) => $w->where('status', 'dismissed')->orWhere('is_flagged_false', true)
        ));
        $query = $filters->apply(clone $base)
            ->when($type === 'false', fn ($q) => $q->where('is_flagged_false', true))
            ->when($type === 'dismissed', fn ($q) => $q->where('status', 'dismissed'));

        if (! empty($validated['search'])) {
            $operator = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $term = '%' . trim($validated['search']) . '%';

            $query->where(function ($q) use ($operator, $term) {
                $q->where('reference_number', $operator, $term)
                    ->orWhere('category', $operator, $term)
                    ->orWhere('description', $operator, $term)
                    ->orWhere('manual_location', $operator, $term)
                    ->orWhere('barangay', $operator, $term)
                    ->orWhere('reporter_name', $operator, $term)
                    ->orWhere('dismissal_reason', $operator, $term)
                    ->orWhereHas('user', fn ($u) => $u->where('username', $operator, $term));
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $reports = $query->with('user:id,username')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->appends($request->query());

        return view('modules.dismissed-reports', compact('reports', 'counts', 'type', 'filters'));
    })->name('dismissed.index');

    Route::get('/incidents/{incident}', function (IncidentReport $incident) {
        abort_unless(app(\App\Services\ReportScope::class)->allows($incident), 403, 'This report belongs to another barangay.');

        $statuses = app(\App\Services\ReportStatusService::class);
        $user = app(\App\Services\ReportScope::class)->user();

        return view('modules.incident-show', [
            'incident' => $incident->load(['statusLogs.updater:id,full_name,role', 'user:id,username,full_name,profile_photo_path']),
            'canUpdateStatus' => $statuses->canUpdate($user, $incident),
            'nextStatuses' => $statuses->nextStatuses($incident),
            'awaitingClassification' => $statuses->awaitingClassification($incident),
        ]);
    })->name('incidents.show');

    // Admins (any report) and officials (their barangay's reports) can change
    // the status here as well as in the app; same rules and notifications.
    Route::post('/incidents/{incident}/status', function (Request $request, IncidentReport $incident) {
        $validated = $request->validate([
            'status' => 'required|in:reviewing,resolved,dismissed',
            'remarks' => 'nullable|string|max:1000',
        ]);

        try {
            app(\App\Services\ReportStatusService::class)->change(
                $incident,
                app(\App\Services\ReportScope::class)->user(),
                $validated['status'],
                $validated['remarks'] ?? null,
            );
        } catch (\App\Services\StatusChangeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status changed to ' . \App\Services\ReportStatusService::LABELS[$validated['status']] . '. The resident has been notified.');
    })->name('incidents.status');

    Route::get('/incidents/{incident}/photo/{index}', function (IncidentReport $incident, int $index) {
        abort_unless(app(\App\Services\ReportScope::class)->allows($incident), 403);

        $photos = $incident->photos ?: [];
        $path = $photos[$index] ?? null;

        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path));
    })->name('incidents.photo');

    Route::get('/map', fn (\App\Services\MapIncidentService $map) => view('modules.map', [
        'mapIncidents' => $map->all(),
    ]))->name('map.index');

    // Live updates for the map page (see window.onLiveUpdate in map.blade.php).
    Route::get('/map/data', fn (\App\Services\MapIncidentService $map) => response()->json([
        'incidents' => $map->all(),
    ]))->name('map.data');

    // Registration verification (admins: every barangay; officials: their own).
    Route::get('/registrations', [\App\Http\Controllers\RegistrationController::class, 'index'])->name('registrations.index');
    Route::post('/registrations/{user}/approve', [\App\Http\Controllers\RegistrationController::class, 'approve'])->name('registrations.approve');
    Route::post('/registrations/{user}/reject', [\App\Http\Controllers\RegistrationController::class, 'reject'])->name('registrations.reject');

    // ID images residents upload at registration. Admins can open anyone's
    // (Users module); officials only those of residents waiting for their
    // barangay's approval (Registrations module).
    Route::get('/users/{user}/document/{type}', function (User $user, string $type) {
        $viewer = app(\App\Services\ReportScope::class)->user();
        abort_unless($viewer?->role === 'admin' || \App\Http\Controllers\RegistrationController::canReview($viewer, $user), 403);

        $paths = [
            'selfie'   => $user->selfie_path,
            'id-front' => $user->valid_id_front_path,
            'id-back'  => $user->valid_id_back_path,
        ];

        abort_unless(array_key_exists($type, $paths) && $paths[$type], 404);
        abort_unless(Storage::disk('public')->exists($paths[$type]), 404);

        // Opening the ID viewer loads up to three images; log it once per admin and resident.
        if (\Illuminate\Support\Facades\Cache::add('activity:documents:' . session('user_id') . ':' . $user->id, true, now()->addMinutes(10))) {
            ActivityLog::record(
                'account.documents_viewed',
                "Viewed the ID documents of {$user->full_name} (@{$user->username}).",
                subject: $user,
            );
        }

        return response()->file(Storage::disk('public')->path($paths[$type]));

    })->name('users.document');

    // The signed-in user's own picture (top bar).
    Route::post('/profile/photo', [UserController::class, 'updateOwnPhoto'])->name('profile.photo');

    Route::post('/logout', [UserController::class, 'webLogout']);
});

/*
|--------------------------------------------------------------------------
| Admin Only
|--------------------------------------------------------------------------
*/

Route::middleware(['auth.session', 'admin.only'])->group(function () {

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);

    // Switch for barangay approval of new residents (off: they can sign in right away).
    Route::post('/settings/resident-approval', [\App\Http\Controllers\RegistrationController::class, 'setApprovalRequired']);

    // Switch for the app's automatic ID checks at registration.
    Route::post('/settings/id-verification', function (Request $request) {
        $enabled = $request->boolean('enabled');
        \App\Models\AppSetting::setBool(\App\Models\AppSetting::ID_VERIFICATION, $enabled);

        ActivityLog::record(
            'settings.updated',
            'Turned automatic ID verification ' . ($enabled ? 'on.' : 'off.'),
            properties: ['setting' => 'id_verification', 'enabled' => $enabled],
        );

        return back()->with('success', $enabled
            ? 'Automatic ID checks are ON: new residents must pass the selfie and ID checks.'
            : 'Automatic ID checks are OFF: residents can register with any photos (for testing).');
    });



    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('/analytics', function () {
        abort_unless(config('features.ai_performance'), 404);

        $metricsPath = base_path('ml/metrics.json');
        $trainingPath = base_path('ml/training_data.csv');
        // The copy the classifier actually loads (train_model.py copies it here).
        $modelPath = is_file(storage_path('app/ml/model.pkl'))
            ? storage_path('app/ml/model.pkl')
            : base_path('ml/model.pkl');
        $threshold = (float) config('services.nlp.gemini_fallback_threshold', 0.75);

        $metrics = [];
        if (is_file($metricsPath)) {
            $decodedMetrics = json_decode((string) file_get_contents($metricsPath), true);
            $metrics = is_array($decodedMetrics) ? $decodedMetrics : [];
        }

        $report = $metrics['classification_report'] ?? [];
        $weightedAverage = $report['weighted avg'] ?? [];
        $macroAverage = $report['macro avg'] ?? [];
        $labels = $metrics['labels'] ?? collect($report)
            ->keys()
            ->reject(fn ($label) => in_array($label, ['accuracy', 'macro avg', 'weighted avg'], true))
            ->values()
            ->all();

        // Counting ~60k CSV rows on every visit was the slow part of this
        // page. The count only changes when the file does, so cache it
        // against the file's size and modification time.
        $datasetRows = null;
        if (is_file($trainingPath)) {
            $cacheKey = 'analytics:dataset_rows:' . md5($trainingPath . filesize($trainingPath) . filemtime($trainingPath));

            $datasetRows = \Illuminate\Support\Facades\Cache::rememberForever($cacheKey, function () use ($trainingPath) {
                $handle = fopen($trainingPath, 'rb');
                if ($handle === false) {
                    return null;
                }

                $rows = 0;
                fgetcsv($handle, null, ',', '"', ''); // header

                // Pass $escape explicitly: on PHP 8.4+ leaving it out raises
                // a deprecation for every row, which took seconds here.
                while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                    if (($row[0] ?? '') !== '' && ($row[1] ?? '') !== '') {
                        $rows++;
                    }
                }

                fclose($handle);

                return $rows;
            });
        }

        // One pass over incident_reports for every count on the page.
        $reportCounts = IncidentReport::query()
            ->selectRaw("count(*) filter (where ai_source = 'gemini_fallback') as fallback_used")
            ->selectRaw('count(*) filter (where ml_confidence is not null and ml_confidence < ?) as low_confidence', [$threshold])
            ->selectRaw('count(*) filter (where category is not null) as classified')
            ->first();

        $fallbackUsed = (int) $reportCounts->fallback_used;
        $lowConfidence = (int) $reportCounts->low_confidence;
        $classifiedReports = (int) $reportCounts->classified;

        return view('modules.analytics', [
            'dataQuality' => app(\App\Services\DataQualityService::class)->summary(),
            'mlStats' => [
                'available' => ! empty($metrics),
                'accuracy' => $report['accuracy'] ?? null,
                'precision' => $weightedAverage['precision'] ?? $macroAverage['precision'] ?? null,
                'recall' => $weightedAverage['recall'] ?? $macroAverage['recall'] ?? null,
                'f1' => $weightedAverage['f1-score'] ?? $macroAverage['f1-score'] ?? null,
                'macro' => $macroAverage,
                'weighted' => $weightedAverage,
                'labels' => $labels,
                'classificationReport' => $report,
                'confusionMatrix' => $metrics['confusion_matrix'] ?? [],
                'datasetRows' => $datasetRows,
                'metricsUpdatedAt' => is_file($metricsPath) ? date('M d, Y h:i A', filemtime($metricsPath)) : null,
                'modelUpdatedAt' => is_file($modelPath) ? date('M d, Y h:i A', filemtime($modelPath)) : null,
                'fallbackThreshold' => $threshold,
                'fallbackUsed' => $fallbackUsed,
                'lowConfidence' => $lowConfidence,
                'classifiedReports' => $classifiedReports,
            ],
        ]);
    });

});
