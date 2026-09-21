<?php

namespace App\Services;

use App\Models\AiTrainingSample;
use App\Models\IncidentReport;

// Finishes the classification of reports the local model wasn't confident
// about. Runs from the scheduler (ai:classify-pending, every minute) instead
// of during submission, because Gemini can take 10+ seconds to answer.
class PendingGeminiClassificationService
{
    public const MAX_ATTEMPTS = 3;

    public function __construct(private GeminiIncidentClassifierService $gemini)
    {
    }

    /**
     * @return array{done: int, failed: int, retry: int, errors: string[]}
     */
    public function process(int $limit = 10): array
    {
        $summary = ['done' => 0, 'failed' => 0, 'retry' => 0, 'errors' => []];

        if (! $this->gemini->isEnabled()) {
            return $summary;
        }

        $reports = IncidentReport::where('gemini_status', 'pending')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($reports as $report) {
            // Claim the report so an overlapping run can't process it twice.
            $claimed = IncidentReport::whereKey($report->id)
                ->where('gemini_status', 'pending')
                ->where('gemini_attempts', $report->gemini_attempts)
                ->update(['gemini_attempts' => $report->gemini_attempts + 1]);

            if (! $claimed) {
                continue;
            }

            $report->gemini_attempts++;

            if ($this->classify($report)) {
                $summary['done']++;
                continue;
            }

            $summary['errors'][] = "Report {$report->id}: {$this->gemini->lastError}";

            if ($report->gemini_attempts >= self::MAX_ATTEMPTS) {
                $report->update(['gemini_status' => 'failed']);
                $summary['failed']++;
            } else {
                $summary['retry']++;
            }

            // Gemini is down or slow; stop instead of waiting out the timeout
            // on every remaining report. They'll be retried next minute.
            break;
        }

        return $summary;
    }

    private function classify(IncidentReport $report): bool
    {
        $result = $this->gemini->classify((string) $report->description, [
            'category' => $report->ml_category ?? 'Unknown',
            'confidence' => $report->ml_confidence ?? 0,
        ]);

        if (! $result) {
            return false;
        }

        $updates = [
            'ai_category' => $result['category'],
            'ai_confidence' => $result['confidence'],
            'ai_source' => 'gemini_fallback',
            'ai_reason' => $result['reason'] ?: null,
            'is_flagged_false' => $result['category'] === 'False Report',
            'gemini_status' => 'done',
        ];

        // Same rule as submission: a confident Gemini answer replaces the
        // interim category. Once officials have acted on the report, the
        // category is left alone so it doesn't change under them.
        if ($report->status === 'pending'
            && $result['confidence'] >= 0.6
            && $result['category'] !== 'False Report') {
            $updates['category'] = $result['category'];
        }

        $report->update($updates);

        AiTrainingSample::create([
            'incident_report_id' => $report->id,
            'report_text' => $report->description,
            'ml_category' => $report->ml_category,
            'ml_confidence' => $report->ml_confidence,
            'ai_category' => $result['category'],
            'ai_confidence' => $result['confidence'],
            'ai_reason' => $result['reason'] ?: null,
            'status' => 'pending_review',
        ]);

        return true;
    }
}
