<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IncidentReportController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category'         => 'required|string',
            'description'      => 'required|string',
            'location_mode'    => 'required|in:GPS,Manual',
            'latitude'         => 'nullable|numeric',
            'longitude'        => 'nullable|numeric',
            'manual_location'  => 'nullable|string',
            'reporter_name'    => 'nullable|string|max:255',
            'reporter_contact' => 'nullable|string|max:255',
            // Accept only JPEG/PNG, max 10MB each, up to 5 files
            'photos.*'         => 'nullable|file|mimes:jpeg,jpg,png|max:10240',
        ], [
            'photos.*.mimes' => 'Each photo must be a JPEG or PNG file.',
            'photos.*.max'   => 'Each photo must not exceed 10MB.',
        ]);

        // Store photos
        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('incident_photos', 'public');
                $photoPaths[] = $path;
            }
        }

        $report = IncidentReport::create([
            'category'         => $validated['category'],
            'description'      => $validated['description'],
            'location_mode'    => $validated['location_mode'],
            'latitude'         => $validated['latitude'] ?? null,
            'longitude'        => $validated['longitude'] ?? null,
            'manual_location'  => $validated['manual_location'] ?? null,
            'reporter_name'    => $validated['reporter_name'] ?? null,
            'reporter_contact' => $validated['reporter_contact'] ?? null,
            'photos'           => $photoPaths,
            'status'           => 'pending',
        ]);

        return response()->json([
            'message' => 'Report submitted successfully.',
            'data'    => $report,
        ], 201);
    }
}