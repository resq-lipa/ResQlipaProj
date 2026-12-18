<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\IncidentStatusLog;
use App\Models\Notification;
use App\Models\IncidentReport;
use App\Models\User;
use App\Services\NlpClassifierService;
use App\Services\BarangayRoutingService;
use App\Services\FirebasePushService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IncidentReportController extends Controller
{
    // The city's full extent, used only if the boundary file can't be read.
    private const LIPA_NORTH_LAT = 14.0306;
    private const LIPA_SOUTH_LAT = 13.8611;
    private const LIPA_WEST_LNG = 121.0644;
    private const LIPA_EAST_LNG = 121.2731;

    // Officials get the reports routed to their barangay; everyone else only their own.
    public function index(Request $request)
    {
        $user = $request->user();
        $query = IncidentReport::query()->latest();

        if ($user?->role === 'official') {
            $this->limitToBarangay($query, $user->barangay);
        } elseif ($user) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('official_barangay')) {
            // Older app builds ask for a barangay's reports without identifying the official.
            $this->limitToBarangay($query, $request->query('official_barangay'));
        } else {
            return response()->json(['message' => 'Please sign in to continue.'], 401);
        }

        return response()->json([
            'data' => $query->get(),
        ], 200);
    }

    private function limitToBarangay(Builder $query, ?string $barangay): void
    {
        // Canonical spelling, in case the app still has an old one
        // saved from before the barangay names were corrected.
        $officialBarangay = (string) (app(\App\Services\BarangayRoutingService::class)
            ->canonicalBarangayName($barangay) ?? '');

        if ($officialBarangay === '') {
            $query->whereRaw('1 = 0');

            return;
        }

        // Barangay names are compared case-insensitively ("kayumanggi" = "Kayumanggi").
        $barangayKey = mb_strtolower($officialBarangay);

        $query->where(function ($q) use ($barangayKey) {
            $q->whereRaw('LOWER(TRIM(assigned_barangay)) = ?', [$barangayKey])
                ->orWhere(function ($fallback) use ($barangayKey) {
                    $fallback->whereNull('assigned_barangay')
                        ->whereRaw('LOWER(TRIM(barangay)) = ?', [$barangayKey]);
                })
                ->orWhere(function ($fallback) use ($barangayKey) {
                    $fallback->whereNull('assigned_barangay')
                        ->whereNull('barangay')
                        ->whereHas('user', function ($userQuery) use ($barangayKey) {
                            $userQuery->whereRaw('LOWER(TRIM(barangay)) = ?', [$barangayKey]);
                        });
                });
        });
    }

    public function show(Request $request, $id)
    {
        $report = IncidentReport::find($id);

        if (!$report) {
            return response()->json([
                'message' => 'Report not found.',
            ], 404);
        }

        $user = $request->user();

        if ($user && ! $this->canView($user, $report)) {
            return response()->json([
                'message' => $user->role === 'official'
                    ? 'This report is not assigned to your barangay.'
                    : 'You can only view your own reports.',
            ], 403);
        }

        return response()->json([
            'data' => $report,
        ], 200);
    }

    private function canView(User $user, IncidentReport $report): bool
    {
        if ($user->role === 'official') {
            $routedTo = $report->assigned_barangay ?: $report->barangay ?: $report->user?->barangay;
            $routedTo = app(\App\Services\BarangayRoutingService::class)->canonicalBarangayName($routedTo);
            $own = app(\App\Services\BarangayRoutingService::class)->canonicalBarangayName($user->barangay);

            return $routedTo !== null && $own !== null
                && mb_strtolower(trim($routedTo)) === mb_strtolower(trim($own));
        }

        return $user->role === 'admin' || $report->user_id === $user->id;
    }

    public function nextReference()
    {
        return response()->json([
            'reference_number' => IncidentReport::generateReferenceNumber(),
        ]);
    }

    public function store(Request $request)
    {
        $reporter = $request->user();

        $validated = $request->validate([
            'client_request_id' => 'nullable|string|max:64',
            'category'         => 'nullable|string',
            'description'      => 'required|string|min:5',
            'location_mode'    => 'required|in:GPS,Manual',
            'latitude'         => 'nullable|numeric',
            'longitude'        => 'nullable|numeric',
            'manual_location'  => 'nullable|string',
            'barangay'         => 'nullable|string',
            'reporter_name'    => 'nullable|string|max:255',
            'reporter_contact' => 'nullable|string|max:255',
            'photos.*'         => 'nullable|file|mimes:jpeg,jpg,png|max:10240',
        ], [
            'photos.*.mimes' => 'Each photo must be a JPEG or PNG file.',
            'photos.*.max'   => 'Each photo must not exceed 10MB.',
        ]);

        $clientRequestId = $validated['client_request_id'] ?? null;

        // The app resends with the same ID after a timeout; hand back the
        // report that was already saved instead of creating a duplicate.
        if ($existing = $this->findResubmittedReport($reporter->id, $clientRequestId)) {
            return $this->submittedResponse($existing);
        }

        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : null;

        if ($lat === null || $lng === null) {
            return response()->json([
                'message' => 'Please select a valid location within Lipa City.',
                'errors' => [
                    'location' => ['A report location with coordinates is required.'],
                ],
            ], 422);
        }

        if (! $this->isInsideLipaCity($lat, $lng)) {
            return response()->json([
                'message' => 'Reports can only be submitted for locations within Lipa City, Batangas.',
                'errors' => [
                    'location' => ['The selected location is outside Lipa City.'],
                ],
            ], 422);
        }

        // Gemini is skipped here so the resident isn't kept waiting; low
        // confidence reports are finished by ai:classify-pending instead.
        $nlp    = new NlpClassifierService();
        $result = $nlp->classify($request->description, allowGemini: false);

        $isFalseReport = $result['category'] === 'False Report';
        $isHighConfidenceFalseReport = $isFalseReport && ($result['confidence'] ?? 0) >= 0.8;

        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $photo->store('incident_photos', 'public');
            }
        }

        // Trust the AI's classification whenever it's confident. When it
        // isn't, prefer whatever the user actually picked — but if they
        // skipped category selection entirely, fall back to the AI's best
        // guess anyway rather than showing a generic placeholder.
        $userCategory = $validated['category'] ?? null;

        $confident = $result['confidence'] >= (float) config('services.nlp.gemini_fallback_threshold', 0.75);
        $finalCategory = ($confident && $result['category'] !== 'False Report')
            ? $result['category']
            : ($userCategory ?: $result['category']);

        $routing = new BarangayRoutingService();

        $reportBarangay = $routing->resolveReportBarangay(
            $validated['barangay'] ?? null,
            $validated['manual_location'] ?? null,
            $lat,
            $lng
        );

        $assignedBarangay = $routing->resolveAssignedBarangay(
            $reportBarangay,
            $lat,
            $lng
        );

        $attributes = [
            'user_id'           => $reporter->id,
            'client_request_id' => $clientRequestId,
            'category'          => $finalCategory,
            'description'       => $validated['description'],
            'location_mode'     => $validated['location_mode'],
            'latitude'          => $validated['latitude']        ?? null,
            'longitude'         => $validated['longitude']       ?? null,
            'manual_location'   => $validated['manual_location'] ?? null,
            'barangay'          => $reportBarangay,
            'assigned_barangay' => $assignedBarangay,
            'reporter_name'     => $validated['reporter_name']    ?? null,
            'reporter_contact'  => $validated['reporter_contact'] ?? null,
            'photos'            => $photoPaths,
            'status'            => $isHighConfidenceFalseReport ? 'dismissed' : 'pending',
            'status_updated_at' => $isHighConfidenceFalseReport ? now() : null,
            'dismissal_reason'  => $isHighConfidenceFalseReport
                ? 'Automatically dismissed by NLP false report detection.'
                : null,
            'ai_category'       => $result['category'],
            'ai_confidence'     => $result['confidence'],
            'ai_source'         => $result['source'] ?? 'ml',
            'ai_reason'         => $result['reason'] ?? null,
            'ml_status'         => $result['ml_status'] ?? null,
            'ml_category'       => $result['ml_category'] ?? null,
            'ml_confidence'     => $result['ml_confidence'] ?? null,
            'is_flagged_false'  => $isFalseReport,
            'gemini_status'     => ! empty($result['needs_gemini']) ? 'pending' : null,
        ];

        for ($attempt = 1; ; $attempt++) {
            try {
                $report = IncidentReport::create($attributes);
                break;
            } catch (UniqueConstraintViolationException $e) {
                // The resend arrived while the first request was still
                // running and the first one won. Drop this copy's photos
                // and return that report.
                if ($existing = $this->findResubmittedReport($reporter->id, $clientRequestId)) {
                    Storage::disk('public')->delete($photoPaths);

                    return $this->submittedResponse($existing);
                }

                // Otherwise another resident's report took the same
                // reference number at the same instant: take the next one.
                if ($attempt >= 5) {
                    throw $e;
                }
                usleep(random_int(20, 150) * 1000);
            }
        }

        if ($isHighConfidenceFalseReport) {
            IncidentStatusLog::create([
                'incident_report_id' => $report->id,
                'old_status' => null,
                'new_status' => 'dismissed',
                'updated_by' => null,
                'remarks' => 'Automatically dismissed by NLP false report detection.',
            ]);
        }

        // Low confidence: ask the AI fallback right after the response is sent,
        // so the resident isn't kept waiting and officials aren't locked out
        // for long. The scheduler retries it if this attempt fails.
        if ($report->gemini_status === 'pending') {
            $reportId = $report->id;
            dispatch(fn () => app(\App\Services\PendingGeminiClassificationService::class)->processReport($reportId))->afterResponse();
        }

        ActivityLog::record(
            'report.submitted',
            "Submitted report {$report->reference_number} ({$report->category})"
                . ($isHighConfidenceFalseReport ? '; it was automatically dismissed as a likely false report.' : '.'),
            $reporter,
            $report,
            [
                'reference_number' => $report->reference_number,
                'category' => $report->category,
                'barangay' => $report->assigned_barangay ?: $report->barangay,
                'status' => $report->status,
            ],
        );

        return $this->submittedResponse($report);
    }

    private function findResubmittedReport(int $userId, ?string $clientRequestId): ?IncidentReport
    {
        if ($clientRequestId === null || $clientRequestId === '') {
            return null;
        }

        return IncidentReport::where('user_id', $userId)
            ->where('client_request_id', $clientRequestId)
            ->first();
    }

    private function submittedResponse(IncidentReport $report)
    {
        return response()->json([
            'message' => 'Report submitted successfully.',
            'data'    => $report,
        ], 201);
    }

    public function updateStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:reviewing,resolved,dismissed',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $report = IncidentReport::find($id);
        if (! $report) {
            return response()->json(['message' => 'Report not found.'], 404);
        }

        try {
            $report = app(\App\Services\ReportStatusService::class)
                ->change($report, $request->user(), $validated['status'], $validated['remarks'] ?? null);
        } catch (\App\Services\StatusChangeException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode());
        }

        return response()->json([
            'message' => 'Report status updated successfully.',
            'data' => $report,
        ]);
    }

    // Inside the real city limits, so the far tips of edge barangays count too.
    private function isInsideLipaCity(float $lat, float $lng): bool
    {
        $boundaries = app(\App\Services\BarangayBoundaryService::class);
        if ($boundaries->centers() !== []) {
            return $boundaries->barangayAt($lat, $lng) !== null;
        }

        return $lat >= self::LIPA_SOUTH_LAT
            && $lat <= self::LIPA_NORTH_LAT
            && $lng >= self::LIPA_WEST_LNG
            && $lng <= self::LIPA_EAST_LNG;
    }

}
