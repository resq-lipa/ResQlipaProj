<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Services\NlpClassifierService;
use App\Services\BarangayRoutingService;
use Illuminate\Http\Request;

class IncidentReportController extends Controller
{
    public function index(Request $request)
    {
        $query = IncidentReport::query()->latest();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        if ($request->filled('reporter_contact')) {
            $query->where('reporter_contact', $request->query('reporter_contact'));
        }

        // Official home page: reports routed to this official's barangay,
        // regardless of whether the official is currently online.
        if ($request->has('official_barangay')) {
            $officialBarangay = trim((string) $request->query('official_barangay'));

            if ($officialBarangay === '') {
                return response()->json(['data' => []], 200);
            }

            $query->where(function ($q) use ($officialBarangay) {
                $q->where('assigned_barangay', $officialBarangay)
                    ->orWhere(function ($fallback) use ($officialBarangay) {
                        $fallback->whereNull('assigned_barangay')
                            ->where('barangay', $officialBarangay);
                    })
                    ->orWhere(function ($fallback) use ($officialBarangay) {
                        $fallback->whereNull('assigned_barangay')
                            ->whereNull('barangay')
                            ->whereHas('user', function ($userQuery) use ($officialBarangay) {
                                $userQuery->where('barangay', $officialBarangay);
                            });
                    })
                    ->orWhere('manual_location', 'like', "%{$officialBarangay}%");
                    });
        }

        $reports = $query->get();

        return response()->json([
            'data' => $reports,
        ], 200);
    }

    public function show($id)
    {
        $report = IncidentReport::find($id);

        if (!$report) {
            return response()->json([
                'message' => 'Report not found.',
            ], 404);
        }

        return response()->json([
            'data' => $report,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id'          => 'required|integer|exists:users,id',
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

        $nlp    = new NlpClassifierService();
        $result = $nlp->classify($request->description);

        if ($nlp->isFalseReport($result)) {
            return response()->json([
                'message'   => 'Your report does not appear to describe an emergency incident. Please provide a detailed description of the actual emergency.',
                'ai_result' => $result,
                'rejected'  => true,
            ], 422);
        }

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

        $finalCategory = ($result['confidence'] >= 0.6 && $result['category'] !== 'False Report')
            ? $result['category']
            : ($userCategory ?: $result['category']);

        $routing = new BarangayRoutingService();

        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : null;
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

        $report = IncidentReport::create([
            'user_id'           => $validated['user_id'],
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
            'status'            => 'pending',
            'ai_category'       => $result['category'],
            'ai_confidence'     => $result['confidence'],
            'is_flagged_false'  => false,
        ]);

        return response()->json([
            'message'   => 'Report submitted successfully.',
            'data'      => $report,
            'ai_result' => $result,
        ], 201);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status'   => 'required|in:pending,responding,resolved,rejected',
            'priority' => 'nullable|in:Low,Medium,High',
        ]);

        $report = IncidentReport::find($id);
        if (! $report) {
            return response()->json(['message' => 'Report not found.'], 404);
        }

        $report->update(array_filter([
            'status'   => $validated['status'],
            'priority' => $validated['priority'] ?? null,
        ], fn ($v) => $v !== null));

        return response()->json([
            'message' => 'Report updated successfully.',
            'data'    => $report,
        ], 200);
    }
}
