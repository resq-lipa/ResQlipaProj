<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebasePushService
{
    public function sendNewReportNotification(string $barangay, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::whereRaw('LOWER(TRIM(barangay)) = ?', [mb_strtolower(trim($barangay))])
            ->pluck('token')
            ->filter()
            ->unique()
            ->values();

        if ($tokens->isEmpty()) {
            return;
        }

        $accessToken = $this->accessToken();
        $projectId = $this->projectId();

        if (! $accessToken || ! $projectId) {
            Log::warning('FCM is not configured. Skipping push notification.');
            return;
        }

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => array_map(fn ($value) => (string) $value, $data),
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'barangay_reports',
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('FCM send failed.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        }
    }

    public function sendUserNotification(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::where('user_id', $userId)
            ->pluck('token')
            ->filter()
            ->unique()
            ->values();

        if ($tokens->isEmpty()) {
            return;
        }

        $accessToken = $this->accessToken();
        $projectId = $this->projectId();

        if (! $accessToken || ! $projectId) {
            Log::warning('FCM is not configured. Skipping user push notification.');
            return;
        }

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => array_map(fn ($value) => (string) $value, $data),
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'barangay_reports',
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('FCM user send failed.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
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

    private function accessToken(): ?string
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

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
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
