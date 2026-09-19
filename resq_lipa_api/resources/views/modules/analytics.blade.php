@extends('layouts.app')

@section('content')

@php
    $formatPercent = function ($value) {
        if ($value === null || $value === '') {
            return 'N/A';
        }

        $number = (float) $value;
        return number_format($number <= 1 ? $number * 100 : $number, 2) . '%';
    };

    $formatNumber = fn ($value) => $value === null ? 'N/A' : number_format((float) $value);
    $labels = $mlStats['labels'] ?? [];
    $report = $mlStats['classificationReport'] ?? [];
    $matrix = $mlStats['confusionMatrix'] ?? [];
    $maxMatrixValue = collect($matrix)->flatten()->max() ?: 1;

    $categoryRows = collect($labels)
        ->map(fn ($label) => [
            'label' => $label,
            'precision' => $report[$label]['precision'] ?? null,
            'recall' => $report[$label]['recall'] ?? null,
            'f1' => $report[$label]['f1-score'] ?? null,
            'support' => $report[$label]['support'] ?? null,
        ]);

    $misclassifications = collect($matrix)
        ->flatMap(function ($row, $actualIndex) use ($labels) {
            return collect($row)->map(function ($count, $predictedIndex) use ($actualIndex, $labels) {
                return [
                    'actual' => $labels[$actualIndex] ?? 'Unknown',
                    'predicted' => $labels[$predictedIndex] ?? 'Unknown',
                    'count' => (int) $count,
                    'same' => $actualIndex === $predictedIndex,
                ];
            });
        })
        ->reject(fn ($item) => $item['same'] || $item['count'] <= 0)
        ->sortByDesc('count')
        ->take(5)
        ->values();

    $aiSamples = $mlStats['aiSamples'] ?? [];
@endphp

<div class="mb-6 flex flex-col gap-4 pt-8 md:flex-row md:items-start md:justify-between">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">AI Performance</h1>
        <p class="text-slate-500">Live NLP model monitoring, confusion matrix, and AI fallback learning status.</p>
    </div>
    <div class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-extrabold text-slate-600 shadow-sm">
        <span class="h-2.5 w-2.5 rounded-full {{ $mlStats['available'] ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
        Naive Bayes - {{ $mlStats['available'] ? 'Metrics loaded' : 'Metrics missing' }}
    </div>
</div>

@unless($mlStats['available'])
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 font-semibold text-amber-800">
        No ML metrics file was found. Run <span class="font-black">python ml/train_model.py</span> to generate ml/metrics.json.
    </div>
@endunless

<div class="mb-5 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-xl bg-linear-to-br from-[#9d1830] to-[#5a0011] p-6 text-white shadow-lg">
        <div class="mb-4 flex h-9 w-9 items-center justify-center rounded-full border-2 border-white/80">
            <i data-feather="cpu" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Accuracy</p>
        <strong class="block text-3xl leading-none">{{ $formatPercent($mlStats['accuracy']) }}</strong>
        <small class="mt-2 block font-semibold text-white/75">Overall correct classifications</small>
    </div>

    <div class="rounded-xl bg-linear-to-br from-[#2f5bd8] to-[#1b3a9e] p-6 text-white shadow-lg">
        <div class="mb-4 flex h-9 w-9 items-center justify-center rounded-full border-2 border-white/80">
            <i data-feather="target" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Precision</p>
        <strong class="block text-3xl leading-none">{{ $formatPercent($mlStats['precision']) }}</strong>
        <small class="mt-2 block font-semibold text-white/75">Weighted average</small>
    </div>

    <div class="rounded-xl bg-linear-to-br from-emerald-600 to-emerald-800 p-6 text-white shadow-lg">
        <div class="mb-4 flex h-9 w-9 items-center justify-center rounded-full border-2 border-white/80">
            <i data-feather="check-circle" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Recall</p>
        <strong class="block text-3xl leading-none">{{ $formatPercent($mlStats['recall']) }}</strong>
        <small class="mt-2 block font-semibold text-white/75">Weighted average</small>
    </div>

    <div class="rounded-xl bg-linear-to-br from-amber-500 to-orange-700 p-6 text-white shadow-lg">
        <div class="mb-4 flex h-9 w-9 items-center justify-center rounded-full border-2 border-white/80">
            <i data-feather="bar-chart-2" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">F1-Score</p>
        <strong class="block text-3xl leading-none">{{ $formatPercent($mlStats['f1']) }}</strong>
        <small class="mt-2 block font-semibold text-white/75">Weighted average</small>
    </div>
</div>

<div class="mb-5 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-5">
    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Training Dataset</p>
        <strong class="mt-2 block text-2xl text-slate-900">{{ $formatNumber($mlStats['datasetRows']) }}</strong>
        <span class="mt-1 block text-sm font-semibold text-slate-500">labeled rows</span>
    </div>

    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Classified Reports</p>
        <strong class="mt-2 block text-2xl text-slate-900">{{ $formatNumber($mlStats['classifiedReports']) }}</strong>
        <span class="mt-1 block text-sm font-semibold text-slate-500">stored incidents</span>
    </div>

    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">AI Fallback Used</p>
        <strong class="mt-2 block text-2xl text-slate-900">{{ $formatNumber($mlStats['fallbackUsed']) }}</strong>
        <span class="mt-1 block text-sm font-semibold text-slate-500">Gemini-assisted cases</span>
    </div>

    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Low Confidence</p>
        <strong class="mt-2 block text-2xl text-slate-900">{{ $formatNumber($mlStats['lowConfidence']) }}</strong>
        <span class="mt-1 block text-sm font-semibold text-slate-500">below {{ $formatPercent($mlStats['fallbackThreshold']) }}</span>
    </div>

    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-lg shadow-slate-200/60">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Pending Review</p>
        <strong class="mt-2 block text-2xl text-slate-900">{{ $formatNumber($aiSamples['pending_review'] ?? 0) }}</strong>
        <span class="mt-1 block text-sm font-semibold text-slate-500">AI training samples</span>
    </div>
</div>

<div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,0.75fr)]">
    <section class="min-w-0 rounded-xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-5 flex items-center justify-between gap-3">
            <h2 class="text-lg font-black text-slate-900">Performance by Category</h2>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-extrabold text-slate-600">
                {{ count($labels) }} categories
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 pr-4 font-black">Category</th>
                        <th class="py-3 pr-4 font-black">Precision</th>
                        <th class="py-3 pr-4 font-black">Recall</th>
                        <th class="py-3 pr-4 font-black">F1</th>
                        <th class="py-3 pr-4 text-right font-black">Samples</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categoryRows as $row)
                        <tr>
                            <td class="py-3 pr-4 font-extrabold text-slate-800">{{ $row['label'] }}</td>
                            <td class="py-3 pr-4 text-slate-700">{{ $formatPercent($row['precision']) }}</td>
                            <td class="py-3 pr-4 text-slate-700">{{ $formatPercent($row['recall']) }}</td>
                            <td class="py-3 pr-4 text-slate-700">{{ $formatPercent($row['f1']) }}</td>
                            <td class="py-3 pr-4 text-right font-semibold text-slate-700">{{ $formatNumber($row['support']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center font-semibold text-slate-500">No category metrics available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Model Information</h2>
        <div class="divide-y divide-slate-100">
            <div class="grid gap-1.5 py-3">
                <span class="text-xs font-bold uppercase text-slate-500">Primary Model</span>
                <strong class="text-slate-900">Naive Bayes NLP Classifier</strong>
            </div>
            <div class="grid gap-1.5 py-3">
                <span class="text-xs font-bold uppercase text-slate-500">Model File Updated</span>
                <strong class="text-slate-900">{{ $mlStats['modelUpdatedAt'] ?? 'N/A' }}</strong>
            </div>
            <div class="grid gap-1.5 py-3">
                <span class="text-xs font-bold uppercase text-slate-500">Metrics Updated</span>
                <strong class="text-slate-900">{{ $mlStats['metricsUpdatedAt'] ?? 'N/A' }}</strong>
            </div>
            <div class="grid gap-1.5 py-3">
                <span class="text-xs font-bold uppercase text-slate-500">Fallback Threshold</span>
                <strong class="text-slate-900">{{ $formatPercent($mlStats['fallbackThreshold']) }}</strong>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-emerald-50 p-4">
                <span class="text-xs font-bold uppercase text-emerald-700">Approved</span>
                <strong class="mt-1 block text-xl text-emerald-900">{{ $formatNumber($aiSamples['approved'] ?? 0) }}</strong>
            </div>
            <div class="rounded-xl bg-red-50 p-4">
                <span class="text-xs font-bold uppercase text-red-700">Rejected</span>
                <strong class="mt-1 block text-xl text-red-900">{{ $formatNumber($aiSamples['rejected'] ?? 0) }}</strong>
            </div>
            <div class="rounded-xl bg-blue-50 p-4">
                <span class="text-xs font-bold uppercase text-blue-700">Exported</span>
                <strong class="mt-1 block text-xl text-blue-900">{{ $formatNumber($aiSamples['exported'] ?? 0) }}</strong>
            </div>
            <div class="rounded-xl bg-amber-50 p-4">
                <span class="text-xs font-bold uppercase text-amber-700">Pending</span>
                <strong class="mt-1 block text-xl text-amber-900">{{ $formatNumber($aiSamples['pending_review'] ?? 0) }}</strong>
            </div>
        </div>
    </section>
</div>

<div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
    {{-- min-w-0 lets the wide matrix scroll inside its card instead of pushing the side card off the edge. --}}
    <section class="min-w-0 rounded-xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <div class="mb-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <h2 class="text-lg font-black text-slate-900">Confusion Matrix</h2>
            <span class="text-sm font-semibold text-slate-500">Rows are actual categories, columns are predicted categories.</span>
        </div>

        <div class="overflow-auto">
            <table class="min-w-full border-collapse text-center text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-white p-2 text-left font-black text-slate-500">Actual / Predicted</th>
                        @foreach($labels as $label)
                            <th class="min-w-24 p-2 font-black text-slate-500">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($matrix as $actualIndex => $row)
                        <tr>
                            <th class="sticky left-0 z-10 border-t border-slate-100 bg-white p-2 text-left font-black text-slate-700">
                                {{ $labels[$actualIndex] ?? 'Unknown' }}
                            </th>
                            @foreach($row as $predictedIndex => $count)
                                @php
                                    $intensity = max(0.08, min(0.9, ((int) $count / $maxMatrixValue) * 0.9));
                                    $isCorrect = $actualIndex === $predictedIndex;
                                    $bgColor = $isCorrect ? "rgba(16, 185, 129, {$intensity})" : "rgba(239, 68, 68, {$intensity})";
                                @endphp
                                <td class="border border-white p-2 font-extrabold text-slate-900" style="background-color: {{ $bgColor }};">
                                    {{ number_format((int) $count) }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td class="py-6 text-center font-semibold text-slate-500">No confusion matrix available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Top Misclassifications</h2>
        <div class="grid gap-3">
            @forelse($misclassifications as $item)
                <div class="flex items-center justify-between gap-3 rounded-xl bg-red-50 p-4">
                    <span class="leading-snug text-slate-700">
                        Actual: <strong>{{ $item['actual'] }}</strong><br>
                        Predicted: <strong class="text-red-700">{{ $item['predicted'] }}</strong>
                    </span>
                    <b class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-600 text-white">
                        {{ number_format($item['count']) }}
                    </b>
                </div>
            @empty
                <div class="rounded-xl bg-emerald-50 p-4 font-semibold text-emerald-800">
                    No misclassifications found in the latest metrics.
                </div>
            @endforelse
        </div>
    </section>
</div>

@endsection
