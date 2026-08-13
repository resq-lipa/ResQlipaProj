<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'barangay' => 'nullable|string|max:255',
            'token' => 'required|string',
            'platform' => 'nullable|string|max:50',
        ]);

        $deviceToken = DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $validated['user_id'],
                'barangay' => $validated['barangay'] ?? null,
                'platform' => $validated['platform'] ?? 'android',
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'device_token_id' => $deviceToken->id,
        ]);
    }
}
