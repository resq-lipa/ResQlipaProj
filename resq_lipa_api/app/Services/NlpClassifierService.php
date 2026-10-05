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
        $this->fallbackThreshold = (float) config('services.nlp.gemini_fallback_threshold', 0.60);
    }

    private function resolvePythonPath(): string
    {
        $configuredPath = trim((string) config('services.nlp.python_path', ''));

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

    // With $allowGemini = false (used while a resident is submitting), a low
    // confidence result is answered from keywords/ML immediately and marked
    // 'needs_gemini' so ai:classify-pending can ask Gemini in the background.
    public function classify(string $text, bool $allowGemini = true): array
    {
        $process = new Process([$this->pythonPath, $this->scriptPath, $text]);
        $process->setTimeout(10);

        try {
            $process->run();
        } catch (ProcessTimedOutException $e) {
            Log::warning('NLP classifier timed out.', [
                'timeout_seconds' => 10,
            ]);

            return $this->fallbackClassify($text, $allowGemini, [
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

            return $this->fallbackClassify($text, $allowGemini, [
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

            return $this->fallbackClassify($text, $allowGemini, [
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

        return $this->fallbackClassify($text, $allowGemini, $result);
    }

    private function fallbackClassify(string $text, bool $allowGemini, array $mlResult): array
    {
        $gemini = app(GeminiIncidentClassifierService::class);

        if ($allowGemini && ($geminiResult = $gemini->classify($text, $mlResult))) {
            return array_merge($geminiResult, [
                'ml_category' => $mlResult['category'] ?? null,
                'ml_confidence' => $mlResult['confidence'] ?? 0,
            ]);
        }

        $result = $this->quickFallback($text, $mlResult);
        $result['needs_gemini'] = ! $allowGemini && $gemini->isEnabled();

        return $result;
    }

    private function quickFallback(string $text, array $mlResult): array
    {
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
        // Whole words and phrases only: matching inside words read "bahay" (house) as "baha" (flood).
        $words = ' ' . trim(preg_replace('/[^a-z0-9ñ]+/u', ' ', mb_strtolower($text))) . ' ';

        $rules = [
            'Fire' => [
                'sunog', 'nasusunog', 'nasunog', 'fire', 'smoke', 'usok', 'apoy', 'burning',
            ],
            'Accident' => [
                'accident', 'aksidente', 'bangga', 'nabangga', 'banggaan', 'crash', 'collision', 'sagasa', 'nasagasaan',
            ],
            'Medical Emergency' => [
                'medical', 'ambulance', 'hinimatay', 'fainted', 'stroke', 'heart attack',
                'dugo', 'bleeding', 'injured', 'sugat', 'emergency',
            ],
            'Crime / Theft' => [
                'crime', 'nakaw', 'nanakaw', 'ninakaw', 'nagnakaw', 'magnanakaw', 'pagnanakaw',
                'akyat bahay', 'nanloob', 'pinasok ang bahay', 'theft', 'robbery', 'burglary', 'burglar',
                'break in', 'stolen', 'holdap', 'holdaper', 'hold up', 'holdup', 'snatching', 'snatcher',
                'dinukot', 'attack', 'assault',
            ],
            'Traffic Obstruction' => [
                'traffic', 'barado', 'blocked', 'obstruction', 'buhol', 'road block',
            ],
            'Natural Disaster' => [
                'disaster', 'landslide', 'bagyo', 'storm', 'typhoon', 'collapsed',
            ],
            'Flood' => [
                'flood', 'flooding', 'baha', 'bumaha', 'binaha', 'binabaha',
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
                if (str_contains($words, ' ' . $keyword . ' ')) {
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
