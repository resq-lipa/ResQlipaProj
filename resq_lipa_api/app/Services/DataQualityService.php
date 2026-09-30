<?php

namespace App\Services;

use App\Models\AiTrainingSample;
use App\Models\IncidentReport;

/**
 * How complete the submitted reports are and how well they were classified,
 * for the Data Quality panel on the Analytics page.
 */
class DataQualityService
{
    /** A description shorter than this is too thin to classify or act on well. */
    public const MIN_DESCRIPTION_LENGTH = 20;

    public function summary(): array
    {
        $threshold = (float) config('services.nlp.gemini_fallback_threshold', 0.60);

        $row = IncidentReport::query()->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('count(*) filter (where latitude is not null and longitude is not null) as pinned')
            ->selectRaw("count(*) filter (where coalesce(nullif(trim(assigned_barangay), ''), nullif(trim(barangay), '')) is not null) as routed")
            ->selectRaw("count(*) filter (where photos is not null and photos::text not in ('[]', 'null', '')) as with_photo")
            ->selectRaw('count(*) filter (where length(trim(description)) >= ?) as detailed', [self::MIN_DESCRIPTION_LENGTH])
            ->selectRaw("count(*) filter (where ai_source = 'ml' and coalesce(ml_confidence, ai_confidence, 0) >= ?) as model_confident", [$threshold])
            ->selectRaw('count(*) filter (where ml_confidence is not null and ml_confidence < ?) as low_confidence', [$threshold])
            ->selectRaw("count(*) filter (where ai_source = 'gemini_fallback') as rechecked")
            ->selectRaw("count(*) filter (where ai_source in ('ml_unavailable', 'ml_timeout', 'ml_invalid_output')) as model_unavailable")
            ->selectRaw('count(*) filter (where is_flagged_false = true) as flagged_false')
            ->selectRaw("count(*) filter (where gemini_status = 'pending') as awaiting_recheck")
            ->selectRaw("count(*) filter (where gemini_status = 'failed') as recheck_failed")
            ->first();

        $total = (int) $row->total;
        $share = fn (int $count) => $total > 0 ? $count / $total : null;

        // good = higher is better; bad = lower is better. Levels drive the colours.
        // zeroTolerance = any occurrence is a problem (e.g. the model failing).
        $indicator = fn (string $label, int $count, string $help, bool $higherIsBetter = true, bool $zeroTolerance = false) => [
            'label' => $label,
            'count' => $count,
            'share' => $share($count),
            'help' => $help,
            'level' => $zeroTolerance && $total > 0 ? ($count === 0 ? 'good' : 'poor') : $this->level($share($count), $higherIsBetter),
        ];

        return [
            'total' => $total,
            'threshold' => $threshold,
            'completeness' => [
                $indicator('Pinned location', (int) $row->pinned, 'Reports with map coordinates, needed for routing and directions.'),
                $indicator('Barangay identified', (int) $row->routed, 'Reports matched to a Lipa City barangay and its officials.'),
                $indicator('Has a photo', (int) $row->with_photo, 'Photos help officials verify and prepare before responding.'),
                $indicator('Detailed description', (int) $row->detailed, 'At least ' . self::MIN_DESCRIPTION_LENGTH . ' characters; very short text is hard to classify.'),
            ],
            'classification' => [
                $indicator('Classified confidently by the model', (int) $row->model_confident, 'The NLP model was at least ' . round($threshold * 100) . '% sure.'),
                $indicator('Low model confidence', (int) $row->low_confidence, 'Below ' . round($threshold * 100) . '%; these are re-checked by the AI fallback.', false),
                $indicator('Re-checked by the AI fallback', (int) $row->rechecked, 'Category confirmed or corrected by the second opinion.', false),
                $indicator('Model could not run', (int) $row->model_unavailable, 'The classifier failed, so a keyword rule was used. Should be zero.', false, true),
                $indicator('Flagged as false reports', (int) $row->flagged_false, 'Reports the model identified as likely false.', false),
            ],
            'queues' => [
                'awaiting_recheck' => (int) $row->awaiting_recheck,
                'recheck_failed' => (int) $row->recheck_failed,
                'samples_to_review' => AiTrainingSample::where('status', 'pending_review')->count(),
            ],
        ];
    }

    private function level(?float $share, bool $higherIsBetter): string
    {
        if ($share === null) {
            return 'none';
        }
        if ($higherIsBetter) {
            return $share >= 0.8 ? 'good' : ($share >= 0.5 ? 'fair' : 'poor');
        }

        return $share <= 0.1 ? 'good' : ($share <= 0.3 ? 'fair' : 'poor');
    }
}
