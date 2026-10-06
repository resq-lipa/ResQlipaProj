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

    // cPanel's Python wrapper (set_env_vars.py) reads HOME, which web requests
    // don't have, and crashed before the model loaded. Pass it explicitly,
    // along with the thread limits below.
    private function processEnvironment(): array
    {
        $home = config('services.nlp.home') ?: getenv('HOME') ?: ($_SERVER['HOME'] ?? null);

        if (! $home && function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $home = posix_getpwuid(posix_geteuid())['dir'] ?? null;
        }

        // The web PHP on the host has neither HOME nor posix; the app lives
        // in the account's home folder (/home/<user>/...), so take it from there.
        if (! $home && preg_match('#^(/home\d*/[^/]+)/#', base_path() . '/', $match)) {
            $home = $match[1];
        }

        // numpy's math library starts one thread per CPU core and reserves
        // memory for each; under the host's web limits that failed with
        // "OpenBLAS error: Memory allocation still failed". One thread is
        // plenty for classifying one report.
        return array_filter([
            'HOME' => $home,
            'PYTHONIOENCODING' => 'utf-8',
            'OPENBLAS_NUM_THREADS' => '1',
            'OMP_NUM_THREADS' => '1',
            'MKL_NUM_THREADS' => '1',
        ]);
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
        $process = new Process([$this->pythonPath, $this->scriptPath, $text], null, $this->processEnvironment());
        $process->setTimeout(10);

        try {
            $process->run();
        } catch (ProcessTimedOutException $e) {
            return $this->modelFailed('timeout', 'The model took longer than 10 seconds.', $text, $allowGemini);
        }

        $output = trim($process->getOutput());

        if (! $process->isSuccessful() || $output === '') {
            return $this->modelFailed('failed', trim($process->getErrorOutput()) ?: 'The model exited without an answer.', $text, $allowGemini);
        }

        $result = json_decode($output, true);

        if (! $result || ! isset($result['category'])) {
            return $this->modelFailed('invalid_output', 'Unexpected model output: ' . mb_substr($output, 0, 300), $text, $allowGemini);
        }

        $result['source'] = 'ml';
        $result['ml_status'] = 'ok';
        $result['ml_category'] = $result['category'] ?? null;
        $result['ml_confidence'] = $result['confidence'] ?? 0;

        if (($result['confidence'] ?? 0) >= $this->fallbackThreshold) {
            return $result;
        }

        return $this->fallbackClassify($text, $allowGemini, $result);
    }

    // The model could not answer. Logged as an error so it shows even with LOG_LEVEL=error;
    // the report keeps empty model fields and an ml_status saying why.
    private function modelFailed(string $status, string $message, string $text, bool $allowGemini): array
    {
        Log::error('NLP classifier could not run.', [
            'status' => $status,
            'python' => $this->pythonPath,
            'error' => mb_substr($message, -2000),
        ]);

        return $this->fallbackClassify($text, $allowGemini, [
            'category' => 'Other',
            'confidence' => 0.0,
            'source' => 'ml_' . ($status === 'failed' ? 'unavailable' : $status),
            'ml_status' => $status,
            'ml_category' => null,
            'ml_confidence' => null,
            'error' => 'NLP unavailable',
        ]);
    }

    private function fallbackClassify(string $text, bool $allowGemini, array $mlResult): array
    {
        $gemini = app(GeminiIncidentClassifierService::class);

        if ($allowGemini && ($geminiResult = $gemini->classify($text, $mlResult))) {
            return array_merge($geminiResult, [
                'ml_status' => $mlResult['ml_status'] ?? null,
                'ml_category' => $mlResult['ml_category'] ?? null,
                'ml_confidence' => $mlResult['ml_confidence'] ?? null,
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
            $quickResult['ml_status'] = $mlResult['ml_status'] ?? null;
            $quickResult['ml_category'] = $mlResult['ml_category'] ?? null;
            $quickResult['ml_confidence'] = $mlResult['ml_confidence'] ?? null;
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
