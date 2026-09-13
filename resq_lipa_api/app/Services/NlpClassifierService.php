<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class NlpClassifierService
{
    private string $pythonPath;
    private string $scriptPath;
    private float $fallbackThreshold;

    public function __construct()
    {
        $this->pythonPath = $this->resolvePythonPath();
        $this->scriptPath = storage_path('app/ml/predict.py');
        $this->fallbackThreshold = (float) env('NLP_GEMINI_FALLBACK_THRESHOLD', 0.60);
    }

    private function resolvePythonPath(): string
    {
        $configuredPath = trim((string) env('NLP_PYTHON_PATH', ''));

        if ($configuredPath !== '') {
            return $configuredPath;
        }

        $candidates = [
            base_path('.venv/Scripts/python.exe'),
            base_path('venv/Scripts/python.exe'),
            base_path('.venv/bin/python'),
            base_path('venv/bin/python'),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
    }

    public function classify(string $text): array
    {
        $process = new Process([$this->pythonPath, $this->scriptPath, $text]);
        $process->setTimeout(10);

        try {
            $process->run();
        } catch (ProcessTimedOutException $e) {
            Log::warning('NLP classifier timed out.', [
                'timeout_seconds' => 10,
            ]);

            return $this->fallbackClassify($text, [
                'category' => 'Other',
                'confidence' => 0.0,
                'source' => 'ml_timeout',
                'error' => 'NLP timeout',
            ]);
        }

        $output = trim($process->getOutput());
        $errorOutput = trim($process->getErrorOutput());

        if (!$process->isSuccessful() || $output === '') {
            if ($errorOutput !== '') {
                Log::warning('NLP classifier failed.', [
                    'error' => $errorOutput,
                ]);
            }

            return $this->fallbackClassify($text, [
                'category' => 'Other',
                'confidence' => 0.0,
                'source' => 'ml_unavailable',
                'error' => 'NLP unavailable',
            ]);
        }

        $result = json_decode($output, true);

        if (!$result || !isset($result['category'])) {
            Log::warning('NLP classifier returned non-JSON output.', [
                'output' => trim($output),
            ]);

            return $this->fallbackClassify($text, [
                'category' => 'Other',
                'confidence' => 0.0,
                'source' => 'ml_invalid_output',
                'error' => 'NLP unavailable',
            ]);
        }

        $result['source'] = 'ml';
        $result['ml_category'] = $result['category'] ?? null;
        $result['ml_confidence'] = $result['confidence'] ?? 0;

        if (($result['confidence'] ?? 0) >= $this->fallbackThreshold) {
            return $result;
        }

        return $this->fallbackClassify($text, $result);
    }

    private function fallbackClassify(string $text, array $mlResult): array
    {
        if ($geminiResult = app(GeminiIncidentClassifierService::class)->classify($text, $mlResult)) {
            return array_merge($geminiResult, [
                'ml_category' => $mlResult['category'] ?? null,
                'ml_confidence' => $mlResult['confidence'] ?? 0,
            ]);
        }

        if ($quickResult = $this->classifyWithKeywords($text)) {
            $quickResult['source'] = 'keyword_low_confidence_fallback';
            $quickResult['model_category'] = $mlResult['category'] ?? null;
            $quickResult['model_confidence'] = $mlResult['confidence'] ?? 0;
            $quickResult['ml_category'] = $mlResult['category'] ?? null;
            $quickResult['ml_confidence'] = $mlResult['confidence'] ?? 0;
            return $quickResult;
        }

        return $mlResult;
    }

    private function classifyWithKeywords(string $text): ?array
    {
        $normalized = strtolower($text);

        $rules = [
            'Fire' => [
                'sunog', 'nasusunog', 'fire', 'smoke', 'usok', 'apoy', 'burning',
            ],
            'Accident' => [
                'accident', 'bangga', 'nabangga', 'crash', 'collision', 'sagasa', 'nasagasaan',
            ],
            'Medical Emergency' => [
                'medical', 'ambulance', 'hinimatay', 'fainted', 'stroke', 'heart attack',
                'dugo', 'bleeding', 'injured', 'sugat', 'emergency',
            ],
            'Crime / Theft' => [
                'crime', 'nakaw', 'nanakaw', 'theft', 'robbery', 'holdap', 'snatching',
                'attack', 'assault',
            ],
            'Traffic Obstruction' => [
                'traffic', 'barado', 'blocked', 'obstruction', 'buhol', 'road block',
            ],
            'Natural Disaster' => [
                'disaster', 'landslide', 'bagyo', 'storm', 'typhoon', 'collapsed',
            ],
            'Flood' => [
                'flood', 'baha', 'binaha',
            ],
            'Earthquake' => [
                'earthquake', 'lindol',
            ],
            'Missing Person' => [
                'missing', 'nawawala', 'lost person', 'hindi mahanap',
            ],
            'Power Outage' => [
                'brownout', 'blackout', 'power outage', 'walang kuryente',
            ],
            'Hazardous Material' => [
                'hazard', 'chemical', 'gas leak', 'leak', 'toxic', 'amoy gas',
            ],
        ];

        foreach ($rules as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($normalized, $keyword)) {
                    return [
                        'category' => $category,
                        'confidence' => 0.85,
                        'source' => 'keyword',
                    ];
                }
            }
        }

        return null;
    }

    public function isFalseReport(array $classificationResult): bool
    {
        // Flag as false if classified as False Report with >50% confidence
        return $classificationResult['category'] === 'False Report'
            && $classificationResult['confidence'] > 0.5;
    }

    public function isLowConfidence(array $classificationResult): bool
    {
        return $classificationResult['confidence'] < 0.4;
    }
}
