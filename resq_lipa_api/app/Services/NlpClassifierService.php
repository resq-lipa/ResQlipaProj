<?php

namespace App\Services;

class NlpClassifierService
{
    private string $pythonPath;
    private string $scriptPath;

    public function __construct()
    {
        
        $this->pythonPath = 'python';
        $this->scriptPath = storage_path('app/ml/predict.py');
    }

    public function classify(string $text): array
    {
        $escapedText = escapeshellarg($text);
        $command     = "{$this->pythonPath} {$this->scriptPath} {$escapedText} 2>&1";
        $output      = shell_exec($command);

        if (!$output) {
            return ['category' => 'Other', 'confidence' => 0.0, 'error' => 'NLP unavailable'];
        }

        $result = json_decode(trim($output), true);

        if (!$result || !isset($result['category'])) {
            return ['category' => 'Other', 'confidence' => 0.0, 'error' => 'Parse error'];
        }

        return $result;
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