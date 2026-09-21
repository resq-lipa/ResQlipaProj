<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiIncidentClassifierService
{
    private const ALLOWED_CATEGORIES = [
        'Accident',
        'Crime / Theft',
        'Earthquake',
        'False Report',
        'Fire',
        'Flood',
        'Hazardous Material',
        'Medical Emergency',
        'Missing Person',
        'Natural Disaster',
        'Power Outage',
        'Traffic Obstruction',
    ];

    public function classify(string $text, array $mlResult = []): ?array
    {
        $apiKey = trim((string) config('services.gemini.api_key'));

        if ($apiKey === '' || ! config('services.gemini.enabled')) {
            return null;
        }

        $model = config('services.gemini.model', 'gemini-3.6-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $prompt = $this->buildPrompt($text, $mlResult);

        try {
            $response = Http::timeout((int) config('services.gemini.timeout', 12))
                ->retry(1, 300)
                ->post($endpoint . '?key=' . $apiKey, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'topP' => 0.8,
                        'maxOutputTokens' => 220,
                        'responseMimeType' => 'application/json',
                        // Newer Gemini models "think" before answering by
                        // default, which was eating the entire token budget
                        // and truncating the JSON output. This is a simple
                        // classification task, so thinking is unnecessary.
                        'thinkingConfig' => ['thinkingBudget' => 0],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning('Gemini fallback classifier request failed.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Gemini fallback classifier returned an error.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        $textOutput = $response->json('candidates.0.content.parts.0.text');
        $payload = $this->decodeJson((string) $textOutput);

        if (! is_array($payload)) {
            Log::warning('Gemini fallback classifier returned invalid JSON.', [
                'output' => $textOutput,
            ]);

            return null;
        }

        $category = trim((string) ($payload['category'] ?? ''));
        if (! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            Log::warning('Gemini fallback classifier returned unsupported category.', [
                'category' => $category,
            ]);

            return null;
        }

        $confidence = (float) ($payload['confidence'] ?? 0.75);
        $confidence = max(0.0, min(1.0, $confidence));

        return [
            'category' => $category,
            'confidence' => $confidence,
            'source' => 'gemini_fallback',
            'reason' => trim((string) ($payload['reason'] ?? '')),
            'model_category' => $mlResult['category'] ?? null,
            'model_confidence' => $mlResult['confidence'] ?? null,
        ];
    }

    public static function allowedCategories(): array
    {
        return self::ALLOWED_CATEGORIES;
    }

    private function buildPrompt(string $text, array $mlResult): string
    {
        $categories = implode(', ', self::ALLOWED_CATEGORIES);
        $mlCategory = $mlResult['category'] ?? 'Unknown';
        $mlConfidence = $mlResult['confidence'] ?? 0;

        return <<<PROMPT
You classify emergency incident reports for Lipa City, Batangas, Philippines.

Choose exactly one category from this allowed list:
{$categories}

Handle English, Tagalog, Taglish, slang, misspellings, unclear wording, and short reports.
The local machine learning model was low confidence.
Local ML guess: {$mlCategory}
Local ML confidence: {$mlConfidence}

Return only valid JSON with this exact shape:
{"category":"Fire","confidence":0.92,"reason":"short reason"}

Incident report text:
{$text}
PROMPT;
    }

    private function decodeJson(string $output): ?array
    {
        $output = trim($output);
        $output = preg_replace('/^```json\s*/i', '', $output);
        $output = preg_replace('/^```\s*/', '', $output);
        $output = preg_replace('/\s*```$/', '', $output);

        $decoded = json_decode(trim($output), true);

        return is_array($decoded) ? $decoded : null;
    }
}
