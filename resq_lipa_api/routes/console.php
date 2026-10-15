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

Artisan::command('ai:classify-pending {--limit=10}', function (\App\Services\PendingGeminiClassificationService $service) {
    $summary = $service->process((int) $this->option('limit'));

    foreach ($summary['errors'] as $error) {
        $this->warn($error);
    }

    $this->info("Gemini classified {$summary['done']}, will retry {$summary['retry']}, gave up on {$summary['failed']}.");

    return Command::SUCCESS;
})->purpose('Send low-confidence reports to Gemini (runs every minute from the scheduler)');

Artisan::command('ai:gemini-test {text=may nasusunog na bahay malapit sa palengke, makapal ang usok}', function (\App\Services\GeminiIncidentClassifierService $gemini) {
    if (! $gemini->isEnabled()) {
        $this->error('Gemini is OFF: set GEMINI_FALLBACK_ENABLED=true and GEMINI_API_KEY in .env, then run php artisan config:clear.');
        return Command::FAILURE;
    }

    $this->line('Models (in order): ' . implode(', ', $gemini->models()) . ' | timeout: ' . config('services.gemini.timeout') . 's');
    $started = microtime(true);
    $result = $gemini->classify($this->argument('text'));
    $seconds = round(microtime(true) - $started, 1);

    if (! $result) {
        $this->error("Gemini is NOT working ({$seconds}s): {$gemini->lastError}");
        return Command::FAILURE;
    }

    $this->info("Gemini is working ({$seconds}s, answered by {$result['model']}): {$result['category']} at " . round($result['confidence'] * 100) . '% confidence.');
    if ($result['reason'] !== '') {
        $this->line('Reason: ' . $result['reason']);
    }

    return Command::SUCCESS;
})->purpose('Send one test report to Gemini and show whether it answered and how long it took');

Artisan::command('app:release {version_code : Build number after the + in pubspec.yaml, e.g. 3 for 1.2.0+3} {--min= : Older builds than this must update before they can use the app} {--notes= : Short release notes shown in the update prompt}', function (\App\Services\AppReleaseService $releases) {
    if (! $releases->apkExists()) {
        $this->error('Upload the APK to public/' . \App\Services\AppReleaseService::APK_PATH . ' first.');
        return Command::FAILURE;
    }

    $versionCode = (int) $this->argument('version_code');
    $previous = $releases->current();
    $minVersionCode = $this->option('min') !== null ? (int) $this->option('min') : $previous['min_version_code'];
    $notes = $this->option('notes') ?? '';

    if ($versionCode <= 0 || $minVersionCode > $versionCode) {
        $this->error('The build number must be above 0, and --min cannot be higher than it.');
        return Command::FAILURE;
    }

    $releases->save($versionCode, $minVersionCode, $notes);

    $this->info("Build {$versionCode} is live: " . $releases->downloadUrl());
    $this->line($minVersionCode > 0
        ? "Builds below {$minVersionCode} must update before they can use the app."
        : 'Updating is optional for everyone.');

    return Command::SUCCESS;
})->purpose('Announce the APK in public/downloads to the update prompt in the app and the landing page');

Artisan::command('data:reset-test {--dry-run : Only show what would be deleted}', function () {
    // Starts the system over for end-to-end testing or a demo: removes every
    // resident and official, all incident reports and everything hanging off
    // them, and their uploaded files. Admin accounts, barangays and settings
    // stay. deploy.sh's backups in ~/backups are the way back.
    $admins = \App\Models\User::where('role', 'admin')->get(['id', 'full_name', 'email', 'profile_photo_path']);
    $tables = ['incident_status_logs', 'notifications', 'ai_training_samples', 'device_tokens', 'incident_reports', 'activity_logs', 'personal_access_tokens'];
    $folders = ['incident_photos', 'registrations', 'profile_photos'];
    $disk = \Illuminate\Support\Facades\Storage::disk('public');

    $this->line('Keeps these admin accounts:');
    foreach ($admins as $admin) {
        $this->line("  - {$admin->full_name} <{$admin->email}>");
    }
    $this->newLine();
    $this->line('Deletes:');
    $this->line('  - ' . \App\Models\User::where('role', '!=', 'admin')->count() . ' residents and officials');
    foreach ($tables as $table) {
        $this->line("  - {$table}: " . \Illuminate\Support\Facades\DB::table($table)->count() . ' rows');
    }
    foreach ($folders as $folder) {
        $this->line("  - uploaded files in storage/app/public/{$folder}: " . count($disk->allFiles($folder)) . ($folder === 'profile_photos' ? ' (admin photos kept)' : ''));
    }

    if ($admins->isEmpty()) {
        $this->error('There is no admin account, so nobody could log in afterwards. Stopping.');
        return Command::FAILURE;
    }
    if ($this->option('dry-run')) {
        return Command::SUCCESS;
    }

    $this->newLine();
    $this->warn('This cannot be undone except by restoring a database backup from ~/backups.');
    if ($this->ask('Type RESET to delete all of the above') !== 'RESET') {
        $this->info('Nothing was deleted.');
        return Command::SUCCESS;
    }

    \Illuminate\Support\Facades\DB::transaction(function () use ($tables) {
        \Illuminate\Support\Facades\DB::statement('TRUNCATE TABLE ' . implode(', ', $tables) . ' RESTART IDENTITY');
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->delete();
        \App\Models\User::where('role', '!=', 'admin')->delete();
    });

    $keepPhotos = $admins->pluck('profile_photo_path')->filter()->all();
    foreach ($folders as $folder) {
        foreach ($disk->allFiles($folder) as $file) {
            if (! in_array($file, $keepPhotos, true)) {
                $disk->delete($file);
            }
        }
    }

    \Illuminate\Support\Facades\Cache::flush();
    $this->info('Done. Only the admin accounts are left; report numbers start again at 0001.');

    return Command::SUCCESS;
})->purpose('Delete all residents, officials, reports and their files, keeping admin accounts (for testing)');

\Illuminate\Support\Facades\Schedule::command('ai:classify-pending')
    ->everyMinute()
    ->withoutOverlapping(10);
