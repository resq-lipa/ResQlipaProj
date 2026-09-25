<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebasePushService
{
    /** New report: goes to the active officials of the barangay it was routed to. */
    public function sendNewReportNotification(string $barangay, string $title, string $body, array $data = []): void
    {
        $officialIds = User::where('role', 'official')
            ->where('account_status', 'active')
            ->whereRaw('LOWER(TRIM(barangay)) = ?', [mb_strtolower(trim($barangay))])
            ->pluck('id');

        $this->send(DeviceToken::whereIn('user_id', $officialIds)->pluck('token'), $title, $body, $data);
    }

    /** Status update and other personal messages: every phone the user is logged in on. */
    public function sendUserNotification(int $userId, string $title, string $body, array $data = []): void
    {
        $this->send(DeviceToken::where('user_id', $userId)->pluck('token'), $title, $body, $data);
    }

    private function send($tokens, string $title, string $body, array $data): void
    {
        $tokens = collect($tokens)->filter()->unique()->values();
        if ($tokens->isEmpty()) {
            return;
        }

        $accessToken = $this->accessToken();
        $projectId = $this->projectId();

        if (! $accessToken || ! $projectId) {
            Log::warning('FCM is not configured. Skipping push notification.');
            return;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $message = fn (string $token) => [
            'message' => array_filter([
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                // FCM wants an object here; an empty PHP array would be sent as [].
                'data' => $data ? array_map(fn ($value) => (string) $value, $data) : null,
                'android' => [
                    // High priority wakes the phone right away instead of
                    // waiting for its next scheduled network window.
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => 'barangay_reports',
                        'notification_priority' => 'PRIORITY_MAX',
                        'default_sound' => true,
                        'visibility' => 'PUBLIC',
                    ],
                ],
            ]),
        ];

        // All phones at once rather than one after another.
        $responses = Http::pool(fn (Pool $pool) => $tokens->map(
            fn (string $token) => $pool->as($token)->withToken($accessToken)->timeout(10)->post($url, $message($token))
        )->all());

        foreach ($responses as $token => $response) {
            if ($response instanceof \Throwable) {
                Log::warning('FCM send failed.', ['error' => $response->getMessage()]);
                continue;
            }

            if ($response->successful()) {
                continue;
            }

            // The app was uninstalled or the token expired: stop sending to it.
            $error = (string) $response->body();
            if (in_array($response->json('error.status'), ['NOT_FOUND', 'UNREGISTERED'], true)
                || str_contains($error, 'UNREGISTERED')
                || str_contains($error, 'not a valid FCM registration token')) {
                DeviceToken::where('token', $token)->delete();
                continue;
            }

            if ($response->status() === 401) {
                Cache::forget('fcm:access_token');
            }

            Log::warning('FCM send failed.', ['status' => $response->status(), 'body' => $response->body()]);
        }
    }

    private function credentials(): ?array
    {
        $path = config('services.firebase.credentials');
        if (! $path || ! is_file($path)) {
            return null;
        }

        $credentials = json_decode((string) file_get_contents($path), true);
        return is_array($credentials) ? $credentials : null;
    }

    private function projectId(): ?string
    {
        return $this->credentials()['project_id'] ?? config('services.firebase.project_id');
    }

    // Google's access tokens last an hour; reuse one for 50 minutes instead
    // of fetching a new one before every push.
    private function accessToken(): ?string
    {
        if ($cached = Cache::get('fcm:access_token')) {
            return $cached;
        }

        $token = $this->fetchAccessToken();
        if ($token) {
            Cache::put('fcm:access_token', $token, now()->addMinutes(50));
        }

        return $token;
    }

    private function fetchAccessToken(): ?string
    {
        $credentials = $this->credentials();
        if (! $credentials || empty($credentials['client_email']) || empty($credentials['private_key'])) {
            return null;
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signatureInput = "{$header}.{$claim}";
        openssl_sign($signatureInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

        $jwt = "{$signatureInput}.{$this->base64UrlEncode($signature)}";

        $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if ($response->failed()) {
            Log::warning('Unable to fetch Firebase access token.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        return $response->json('access_token');
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
