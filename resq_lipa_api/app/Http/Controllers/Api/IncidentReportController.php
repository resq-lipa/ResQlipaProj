<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Services\NlpClassifierService;
use Illuminate\Http\Request;

class IncidentReportController extends Controller
{

    public function index(Request $request)
    {
        $query = IncidentReport::query()->latest();

        // Restrict to the requesting user's own reports so residents can't
        // see each other's incident reports on the Home / My Reports screens.
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        if ($request->filled('reporter_contact')) {
            $query->where('reporter_contact', $request->query('reporter_contact'));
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
            'category'         => 'required|string',
            'description'      => 'required|string|min:5',
            'location_mode'    => 'required|in:GPS,Manual',
            'latitude'         => 'nullable|numeric',
            'longitude'        => 'nullable|numeric',
            'manual_location'  => 'nullable|string',
            'reporter_name'    => 'nullable|string|max:255',
            'reporter_contact' => 'nullable|string|max:255',
            'photos.*'         => 'nullable|file|mimes:jpeg,jpg,png|max:10240',
        ], [
            'photos.*.mimes' => 'Each photo must be a JPEG or PNG file.',
            'photos.*.max'   => 'Each photo must not exceed 10MB.',
        ]);

        // ── NLP Classification ────────────────────────────────────────
        $nlp    = new NlpClassifierService();
        $result = $nlp->classify($request->description);

        // Reject false/nonsense reports
        if ($nlp->isFalseReport($result)) {
            return response()->json([
                'message'   => 'Your report does not appear to describe an emergency incident. Please provide a detailed description of the actual emergency.',
                'ai_result' => $result,
                'rejected'  => true,
            ], 422);
        }

        // Store photos
        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $photo->store('incident_photos', 'public');
            }
        }

        // Use AI category if confidence is high enough, else keep user-selected
        $finalCategory = ($result['confidence'] >= 0.6 && $result['category'] !== 'False Report')
            ? $result['category']
            : $validated['category'];

        $report = IncidentReport::create([
            'user_id'          => $validated['user_id'],
            'category'         => $finalCategory,
            'description'      => $validated['description'],
            'location_mode'    => $validated['location_mode'],
            'latitude'         => $validated['latitude']        ?? null,
            'longitude'        => $validated['longitude']       ?? null,
            'manual_location'  => $validated['manual_location'] ?? null,
            'reporter_name'    => $validated['reporter_name']    ?? null,
            'reporter_contact' => $validated['reporter_contact'] ?? null,
            'photos'           => $photoPaths,
            'status'           => 'pending',
            'ai_category'      => $result['category'],
            'ai_confidence'    => $result['confidence'],
            'is_flagged_false' => false,
        ]);

        return response()->json([
            'message'   => 'Report submitted successfully.',
            'data'      => $report,
            'ai_result' => $result,
        ], 201);
    }
}