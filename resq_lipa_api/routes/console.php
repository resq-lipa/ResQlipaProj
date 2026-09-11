<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use App\Models\AiTrainingSample;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ml:export-approved-ai-samples {--dry-run : Show how many rows would be exported without writing the CSV}', function () {
    $samples = AiTrainingSample::query()
        ->where('status', 'approved')
        ->whereNull('exported_at')
        ->orderBy('id')
        ->get();

    if ($samples->isEmpty()) {
        $this->info('No approved AI training samples are waiting for export.');
        return Command::SUCCESS;
    }

    if ($this->option('dry-run')) {
        $this->info($samples->count() . ' approved AI training sample(s) are ready for export.');
        return Command::SUCCESS;
    }

    $path = base_path('ml/training_data.csv');
    $file = fopen($path, 'ab');

    if (! $file) {
        $this->error("Unable to open {$path} for writing.");
        return Command::FAILURE;
    }

    foreach ($samples as $sample) {
        fputcsv($file, [$sample->report_text, $sample->ai_category]);
        $sample->forceFill(['exported_at' => now()])->save();
    }

    fclose($file);

    $this->info($samples->count() . ' approved AI training sample(s) exported to ml/training_data.csv.');
    $this->line('Next step: retrain the model with `python ml/train_model.py`.');

    return Command::SUCCESS;
})->purpose('Append approved Gemini fallback classifications to the ML training dataset');

Artisan::command('ml:list-ai-samples {--status=pending_review} {--limit=20}', function () {
    $samples = AiTrainingSample::query()
        ->where('status', $this->option('status'))
        ->orderByDesc('created_at')
        ->limit((int) $this->option('limit'))
        ->get(['id', 'report_text', 'ml_category', 'ml_confidence', 'ai_category', 'ai_confidence', 'status']);

    if ($samples->isEmpty()) {
        $this->info('No AI training samples found for that status.');
        return Command::SUCCESS;
    }

    $this->table(
        ['ID', 'Text', 'ML Category', 'ML Conf.', 'AI Category', 'AI Conf.', 'Status'],
        $samples->map(fn (AiTrainingSample $sample) => [
            $sample->id,
            str($sample->report_text)->limit(80),
            $sample->ml_category,
            $sample->ml_confidence,
            $sample->ai_category,
            $sample->ai_confidence,
            $sample->status,
        ])->all()
    );

    return Command::SUCCESS;
})->purpose('List Gemini fallback samples waiting for dataset review');

Artisan::command('ml:approve-ai-sample {id} {--category= : Override the AI category before approval}', function () {
    $sample = AiTrainingSample::find($this->argument('id'));

    if (! $sample) {
        $this->error('AI training sample not found.');
        return Command::FAILURE;
    }

    $category = $this->option('category') ?: $sample->ai_category;
    $allowedCategories = \App\Services\GeminiIncidentClassifierService::allowedCategories();

    if (! in_array($category, $allowedCategories, true)) {
        $this->error('Invalid category. Allowed categories: ' . implode(', ', $allowedCategories));
        return Command::FAILURE;
    }

    $sample->update([
        'ai_category' => $category,
        'status' => 'approved',
        'reviewed_at' => now(),
    ]);

    $this->info("Sample {$sample->id} approved as {$category}.");

    return Command::SUCCESS;
})->purpose('Approve one AI fallback sample for future ML training export');

Artisan::command('ml:reject-ai-sample {id}', function () {
    $sample = AiTrainingSample::find($this->argument('id'));

    if (! $sample) {
        $this->error('AI training sample not found.');
        return Command::FAILURE;
    }

    $sample->update([
        'status' => 'rejected',
        'reviewed_at' => now(),
    ]);

    $this->info("Sample {$sample->id} rejected.");

    return Command::SUCCESS;
})->purpose('Reject one AI fallback sample so it will not enter the ML dataset');
