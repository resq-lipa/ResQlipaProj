<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\UserController;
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

    Route::get('/dashboard', function (Request $request) {
        $categoryOptions = IncidentReport::whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values();

        $barangayOptions = IncidentReport::query()
            ->selectRaw('COALESCE(assigned_barangay, barangay) as barangay_name')
            ->where(function ($query) {
                $query->whereNotNull('assigned_barangay')
                    ->orWhereNotNull('barangay');
            })
            ->distinct()
            ->orderBy('barangay_name')
            ->pluck('barangay_name')
            ->filter()
            ->values();

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'category' => ['nullable', 'string', 'max:255', Rule::in($categoryOptions->all())],
            'barangay' => ['nullable', 'string', 'max:255', Rule::in($barangayOptions->all())],
            'status' => ['nullable', 'in:pending,reviewing,resolved,dismissed'],
        ]);

        $defaultDate = now()->toDateString();
        $dateFrom = $validated['date_from'] ?? $validated['date_to'] ?? $defaultDate;
        $dateTo = $validated['date_to'] ?? $dateFrom;
        $rangeStart = \Illuminate\Support\Carbon::parse($dateFrom)->startOfDay();
        $rangeEnd = \Illuminate\Support\Carbon::parse($dateTo)->endOfDay();

        if ($rangeStart->gt($rangeEnd)) {
            throw ValidationException::withMessages([
                'date_from' => 'The from date must be before or equal to the to date.',
            ]);
        }

        $rangeDays = (int) max(1, $rangeStart->copy()->startOfDay()->diffInDays($rangeEnd->copy()->startOfDay()) + 1);
        $previousStart = $rangeStart->copy()->subDays($rangeDays);
        $previousEnd = $rangeStart->copy()->subSecond();

        $percentageTrend = function (int|float|null $current, int|float|null $previous, bool $lowerIsBetter = false): array {
            if ($current === null || $previous === null || (float) $previous === 0.0) {
                return [
                    'label' => 'No data',
                    'class' => 'text-slate-500',
                    'icon' => 'minus',
                ];
            }

            $change = (($current - $previous) / $previous) * 100;

            if (abs($change) < 0.1) {
                return [
                    'label' => '0%',
                    'class' => 'text-slate-500',
                    'icon' => 'minus',
                ];
            }

            $isGood = $lowerIsBetter ? $change < 0 : $change > 0;

            return [
                'label' => ($change > 0 ? '+' : '') . number_format($change, 0) . '%',
                'class' => $isGood ? 'text-emerald-500' : 'text-rose-500',
                'icon' => $change > 0 ? 'trending-up' : 'trending-down',
            ];
        };

        $applyFilters = function ($query, array $filters) {
            return $query
                ->when($filters['category'] ?? null, fn ($q, string $category) => $q->where('category', $category))
                ->when($filters['barangay'] ?? null, function ($q, string $barangay) {
                    $q->where(function ($barangayQuery) use ($barangay) {
                        $barangayQuery
                            ->where('assigned_barangay', $barangay)
                            ->orWhere('barangay', $barangay);
                    });
                })
                ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status));
        };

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

        $filters = [
            'category' => $validated['category'] ?? null,
            'barangay' => $validated['barangay'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        $baseQuery = fn ($start, $end) => $applyFilters(
            IncidentReport::whereBetween('created_at', [$start, $end]),
            $filters
        );

        $totalInRange = $baseQuery($rangeStart, $rangeEnd)->count();
        $totalPreviousRange = $baseQuery($previousStart, $previousEnd)->count();

        $activeIncidents = $baseQuery($rangeStart, $rangeEnd)
            ->whereIn('status', ['pending', 'reviewing'])
            ->count();

        $resolvedInRange = $baseQuery($rangeStart, $rangeEnd)
            ->where('status', 'resolved')
            ->count();
        $resolvedPreviousRange = $baseQuery($previousStart, $previousEnd)
            ->where('status', 'resolved')
            ->count();

        $avgResolutionInRange = $averageResolutionMinutes($baseQuery($rangeStart, $rangeEnd));
        $avgResolutionPreviousRange = $averageResolutionMinutes($baseQuery($previousStart, $previousEnd));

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

        $emergencySummary = [
            [
                'label' => 'Fire Incidents',
                'count' => $categoryCounts->get('Fire', 0),
                'gradient' => 'linear-gradient(135deg, #ef001e, #ff1744)',
            ],
            [
                'label' => 'Traffic & Accidents',
                'count' => $categoryCounts->filter(fn (int $count, string $category) => str_contains(strtolower($category), 'traffic') || str_contains(strtolower($category), 'accident'))->sum(),
                'gradient' => 'linear-gradient(135deg, #f5b400, #d98d00)',
            ],
            [
                'label' => 'Medical Emergencies',
                'count' => $categoryCounts->filter(fn (int $count, string $category) => str_contains(strtolower($category), 'medical'))->sum(),
                'gradient' => 'linear-gradient(135deg, #ec4899, #e6007a)',
            ],
        ];

        $dashboardStats = [
            'last_updated' => now()->format('M d, Y h:i A'),
            'range_label' => $rangeStart->isSameDay($rangeEnd)
                ? $rangeStart->format('M d, Y')
                : $rangeStart->format('M d, Y') . ' to ' . $rangeEnd->format('M d, Y'),
            'total_reports' => $totalInRange,
            'total_reports_trend' => $percentageTrend($totalInRange, $totalPreviousRange),
            'active_incidents' => $activeIncidents,
            'active_incidents_trend' => [
                'label' => 'Live',
                'class' => 'text-slate-500',
                'icon' => 'activity',
            ],
            'avg_resolution_time' => $formatMinutes($avgResolutionInRange),
            'avg_resolution_time_trend' => $percentageTrend($avgResolutionInRange, $avgResolutionPreviousRange, true),
            'resolved_reports' => $resolvedInRange,
            'resolved_reports_trend' => $percentageTrend($resolvedInRange, $resolvedPreviousRange),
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
            'emergency_summary' => $emergencySummary,
        ];

        $filterOptions = [
            'categories' => $categoryOptions,
            'barangays' => $barangayOptions,
            'statuses' => ['pending', 'reviewing', 'resolved', 'dismissed'],
        ];

        $selectedFilters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'category' => $filters['category'],
            'barangay' => $filters['barangay'],
            'status' => $filters['status'],
        ];

        return view('modules.dashboard', compact('dashboardStats', 'filterOptions', 'selectedFilters'));
    });

    Route::get('/dashboard/export/pdf', function (Request $request, DashboardReportExportService $exporter) {
        $data = $exporter->build($request);
        $filename = 'resq-lipa-reports-' . now()->format('Ymd-His') . '.pdf';

        return response($exporter->pdf($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    })->name('dashboard.export.pdf');

    Route::get('/dashboard/export/excel', function (Request $request, DashboardReportExportService $exporter) {
        $data = $exporter->build($request);
        $filename = 'resq-lipa-reports-' . now()->format('Ymd-His') . '.xls';

        return response($exporter->excel($data), 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    })->name('dashboard.export.excel');

    Route::get('/incidents', function () {
        $incidents = IncidentReport::orderByDesc('created_at')->get();

        return view('modules.incidents', compact('incidents'));
    })->name('incidents.index');

    Route::get('/incidents/{incident}', function (IncidentReport $incident) {
        return view('modules.incident-show', compact('incident'));
    })->name('incidents.show');

    Route::get('/incidents/{incident}/photo/{index}', function (IncidentReport $incident, int $index) {
        $photos = $incident->photos ?: [];
        $path = $photos[$index] ?? null;

        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path));
    })->name('incidents.photo');

    Route::get('/map', function () {
        $incidents = IncidentReport::orderByDesc('created_at')->get();

        return view('modules.map', compact('incidents'));
    })->name('map.index');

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

    // ID images residents upload at registration. There is no approval step,
    // but admins can still open them from the Users module (e.g. to look into
    // an account behind false reports).
    Route::get('/users/{user}/document/{type}', function (User $user, string $type) {

        $paths = [
            'selfie'   => $user->selfie_path,
            'id-front' => $user->valid_id_front_path,
            'id-back'  => $user->valid_id_back_path,
        ];

        abort_unless(array_key_exists($type, $paths) && $paths[$type], 404);
        abort_unless(Storage::disk('public')->exists($paths[$type]), 404);

        return response()->file(Storage::disk('public')->path($paths[$type]));

    })->name('users.document');

    Route::get('/analytics', function () {
        $metricsPath = base_path('ml/metrics.json');
        $trainingPath = base_path('ml/training_data.csv');
        $modelPath = base_path('ml/model.pkl');
        $threshold = (float) env('NLP_GEMINI_FALLBACK_THRESHOLD', 0.60);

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

        $datasetRows = null;
        if (is_file($trainingPath) && ($handle = fopen($trainingPath, 'rb')) !== false) {
            $datasetRows = 0;
            $isHeader = true;

            while (($row = fgetcsv($handle)) !== false) {
                if ($isHeader) {
                    $isHeader = false;
                    continue;
                }

                if (($row[0] ?? '') !== '' && ($row[1] ?? '') !== '') {
                    $datasetRows++;
                }
            }

            fclose($handle);
        }

        $aiSamples = [
            'pending_review' => 0,
            'approved' => 0,
            'rejected' => 0,
            'exported' => 0,
        ];

        if (Schema::hasTable('ai_training_samples')) {
            $aiSamples['pending_review'] = AiTrainingSample::where('status', 'pending_review')->count();
            $aiSamples['approved'] = AiTrainingSample::where('status', 'approved')->count();
            $aiSamples['rejected'] = AiTrainingSample::where('status', 'rejected')->count();
            $aiSamples['exported'] = AiTrainingSample::whereNotNull('exported_at')->count();
        }

        $fallbackUsed = Schema::hasColumn('incident_reports', 'ai_source')
            ? IncidentReport::where('ai_source', 'gemini_fallback')->count()
            : 0;

        $lowConfidence = Schema::hasColumn('incident_reports', 'ml_confidence')
            ? IncidentReport::whereNotNull('ml_confidence')->where('ml_confidence', '<', $threshold)->count()
            : 0;

        $classifiedReports = Schema::hasColumn('incident_reports', 'category')
            ? IncidentReport::whereNotNull('category')->count()
            : IncidentReport::count();

        return view('modules.analytics', [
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
                'aiSamples' => $aiSamples,
            ],
        ]);
    });

});
