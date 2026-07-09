@extends('layouts.app')

@section('content')

<div class="mb-6 flex items-start justify-between gap-4 pt-8">
    <div>
        <h1 class="mb-1.5 text-2xl font-extrabold text-slate-900">AI Performance</h1>
        <p class="text-slate-500">NLP model performance and incident category classification metrics</p>
    </div>
    <div class="inline-flex items-center whitespace-nowrap rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-extrabold text-slate-600 shadow-sm">
        Naive Bayes • Dummy Data
    </div>
</div>

<!-- Metric cards -->
<div class="mb-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-5">

    <div class="rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #a855f7, #7e00e6);">
        <div class="mb-4.5 flex h-8.5 w-8.5 items-center justify-center rounded-full border-2 border-white/85">
            <i data-feather="cpu" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Model Accuracy</p>
        <strong class="mb-2 block text-3xl leading-none">94.7%</strong>
        <small class="font-semibold text-white/80">+1.5% this week</small>
    </div>

    <div class="rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #2563eb, #1858f5);">
        <div class="mb-4.5 flex h-8.5 w-8.5 items-center justify-center rounded-full border-2 border-white/85">
            <i data-feather="target" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Precision</p>
        <strong class="mb-2 block text-3xl leading-none">93.1%</strong>
        <small class="font-semibold text-white/80">High confidence</small>
    </div>

    <div class="rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #16a34a, #07883b);">
        <div class="mb-4.5 flex h-8.5 w-8.5 items-center justify-center rounded-full border-2 border-white/85">
            <i data-feather="check-circle" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Recall</p>
        <strong class="mb-2 block text-3xl leading-none">92.2%</strong>
        <small class="font-semibold text-white/80">Excellent coverage</small>
    </div>

    <div class="rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #d99000, #b86e00);">
        <div class="mb-4.5 flex h-8.5 w-8.5 items-center justify-center rounded-full border-2 border-white/85">
            <i data-feather="bar-chart-2" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">F1-Score</p>
        <strong class="mb-2 block text-3xl leading-none">92.6%</strong>
        <small class="font-semibold text-white/80">Balanced model</small>
    </div>

    <div class="rounded-2xl p-6 text-white shadow-lg" style="background: linear-gradient(135deg, #e60012, #b80016);">
        <div class="mb-4.5 flex h-8.5 w-8.5 items-center justify-center rounded-full border-2 border-white/85">
            <i data-feather="clock" class="h-4 w-4"></i>
        </div>
        <p class="mb-2 font-extrabold text-white/90">Avg Processing</p>
        <strong class="mb-2 block text-3xl leading-none">0.95s</strong>
        <small class="font-semibold text-white/80">Real-time ready</small>
    </div>

</div>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

    <!-- Model performance trends -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Model Performance Trends</h2>
        <div>
            <svg viewBox="0 0 820 250" role="img" aria-label="Dummy model performance trend chart" class="h-65 w-full">
                <g style="stroke:#d9dee8; stroke-width:1; stroke-dasharray:3 3;">
                    <line x1="45" y1="25" x2="795" y2="25"></line>
                    <line x1="45" y1="75" x2="795" y2="75"></line>
                    <line x1="45" y1="125" x2="795" y2="125"></line>
                    <line x1="45" y1="175" x2="795" y2="175"></line>
                    <line x1="45" y1="225" x2="795" y2="225"></line>
                    <line x1="45" y1="25" x2="45" y2="225"></line>
                    <line x1="152" y1="25" x2="152" y2="225"></line>
                    <line x1="259" y1="25" x2="259" y2="225"></line>
                    <line x1="366" y1="25" x2="366" y2="225"></line>
                    <line x1="473" y1="25" x2="473" y2="225"></line>
                    <line x1="580" y1="25" x2="580" y2="225"></line>
                    <line x1="687" y1="25" x2="687" y2="225"></line>
                    <line x1="795" y1="25" x2="795" y2="225"></line>
                </g>
                <polyline points="45,132 152,120 259,103 366,95 473,84 580,74 687,66 795,58" style="fill:none; stroke:#8b5cf6; stroke-width:3; stroke-linecap:round; stroke-linejoin:round;"></polyline>
                <polyline points="45,145 152,128 259,112 366,98 473,90 580,82 687,75 795,66" style="fill:none; stroke:#3b82f6; stroke-width:3; stroke-linecap:round; stroke-linejoin:round;"></polyline>
                <polyline points="45,154 152,135 259,118 366,107 473,92 580,88 687,80 795,72" style="fill:none; stroke:#10b981; stroke-width:3; stroke-linecap:round; stroke-linejoin:round;"></polyline>
                <g style="fill:#667085; font-size:13px;">
                    <text x="45" y="244">May 15</text>
                    <text x="152" y="244">May 16</text>
                    <text x="259" y="244">May 17</text>
                    <text x="366" y="244">May 18</text>
                    <text x="473" y="244">May 19</text>
                    <text x="580" y="244">May 20</text>
                    <text x="687" y="244">May 21</text>
                    <text x="760" y="244">May 22</text>
                </g>
            </svg>
            <div class="mt-2 flex flex-wrap justify-center gap-4 font-bold text-slate-500">
                <span class="flex items-center gap-1.5"><i class="h-3 w-3 rounded-full bg-violet-500"></i> Accuracy</span>
                <span class="flex items-center gap-1.5"><i class="h-3 w-3 rounded-full bg-blue-500"></i> Precision</span>
                <span class="flex items-center gap-1.5"><i class="h-3 w-3 rounded-full bg-emerald-500"></i> Recall</span>
            </div>
        </div>
    </section>

    <!-- Classification performance by category -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Classification Performance by Category</h2>
        <div class="grid min-h-65 grid-cols-6 items-end gap-4 border-b-2 border-l-2 border-slate-300 px-6 pb-2 pt-4">
            <div class="grid items-end justify-items-center text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-emerald-500" style="height: 177.6px;"></span>
                <span class="w-full bg-red-500" style="height: 14.4px;"></span>
                <span class="mt-1.5">Fire</span>
            </div>
            <div class="grid items-end justify-items-center text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-emerald-500" style="height: 160.8px;"></span>
                <span class="w-full bg-red-500" style="height: 21.6px;"></span>
                <span class="mt-1.5">Accident</span>
            </div>
            <div class="grid items-end justify-items-center text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-emerald-500" style="height: 117.6px;"></span>
                <span class="w-full bg-red-500" style="height: 16.8px;"></span>
                <span class="mt-1.5">Medical</span>
            </div>
            <div class="grid items-end justify-items-center text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-emerald-500" style="height: 91.2px;"></span>
                <span class="w-full bg-red-500" style="height: 13.2px;"></span>
                <span class="mt-1.5">Crime</span>
            </div>
            <div class="grid items-end justify-items-center text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-emerald-500" style="height: 141.6px;"></span>
                <span class="w-full bg-red-500" style="height: 19.2px;"></span>
                <span class="mt-1.5">Traffic</span>
            </div>
            <div class="grid items-end justify-items-center text-center font-bold text-slate-500">
                <span class="w-full rounded-t bg-emerald-500" style="height: 54px;"></span>
                <span class="w-full bg-red-500" style="height: 8.4px;"></span>
                <span class="mt-1.5">Disaster</span>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap justify-center gap-4 font-bold text-slate-500">
            <span class="flex items-center gap-1.5"><i class="h-3 w-3 rounded-full bg-emerald-500"></i> Correct</span>
            <span class="flex items-center gap-1.5"><i class="h-3 w-3 rounded-full bg-red-500"></i> Incorrect</span>
        </div>
    </section>

    <!-- Confidence score distribution -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Confidence Score Distribution</h2>
        <div class="flex min-h-70 flex-col items-center justify-center gap-8 sm:flex-row">
            <div
                class="h-47.5 w-47.5 rounded-full shadow-[inset_0_0_0_1px_rgba(255,255,255,0.8)]"
                style="background: conic-gradient(#10b981 0 68%, #3b82f6 68% 88%, #f5b400 88% 96%, #f97316 96% 98%, #ef4444 98% 100%);"
            ></div>
            <div class="grid gap-2.5 font-extrabold">
                <span class="text-emerald-500">90-100%: 425</span>
                <span class="text-blue-500">80-89%: 138</span>
                <span class="text-amber-500">70-79%: 45</span>
                <span class="text-red-500">Below 70%: 17</span>
            </div>
        </div>
    </section>

    <!-- Processing time -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Processing Time (24h)</h2>
        <div>
            <svg viewBox="0 0 820 250" role="img" aria-label="Dummy model processing time chart" class="h-65 w-full">
                <g style="stroke:#d9dee8; stroke-width:1; stroke-dasharray:3 3;">
                    <line x1="45" y1="25" x2="795" y2="25"></line>
                    <line x1="45" y1="75" x2="795" y2="75"></line>
                    <line x1="45" y1="125" x2="795" y2="125"></line>
                    <line x1="45" y1="175" x2="795" y2="175"></line>
                    <line x1="45" y1="225" x2="795" y2="225"></line>
                    <line x1="45" y1="25" x2="45" y2="225"></line>
                    <line x1="170" y1="25" x2="170" y2="225"></line>
                    <line x1="295" y1="25" x2="295" y2="225"></line>
                    <line x1="420" y1="25" x2="420" y2="225"></line>
                    <line x1="545" y1="25" x2="545" y2="225"></line>
                    <line x1="670" y1="25" x2="670" y2="225"></line>
                    <line x1="795" y1="25" x2="795" y2="225"></line>
                </g>
                <polyline points="45,145 170,156 295,98 420,75 545,88 670,132 795,152" style="fill:none; stroke:#3b82f6; stroke-width:3; stroke-linecap:round; stroke-linejoin:round;"></polyline>
                <g style="fill:#667085; font-size:13px;">
                    <text x="45" y="244">00:00</text>
                    <text x="170" y="244">04:00</text>
                    <text x="295" y="244">08:00</text>
                    <text x="420" y="244">12:00</text>
                    <text x="545" y="244">16:00</text>
                    <text x="670" y="244">20:00</text>
                    <text x="760" y="244">24:00</text>
                </g>
            </svg>
            <div class="mt-2 flex items-center justify-center gap-2 font-bold text-blue-500">
                <span class="h-3 w-3 bg-blue-500"></span> Avg Time (sec)
            </div>
        </div>
    </section>

    <!-- Common misclassifications -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Common Misclassifications</h2>
        <div class="grid gap-3.5">
            <div class="flex items-center justify-between gap-3.5 rounded-xl bg-red-50 p-4">
                <span class="leading-snug text-slate-700">Actual: <strong>Fire</strong><br>Predicted: <strong class="text-red-600">Accident</strong></span>
                <b class="flex h-9.5 w-9.5 shrink-0 items-center justify-center rounded-[10px] bg-red-600 text-white">3</b>
            </div>
            <div class="flex items-center justify-between gap-3.5 rounded-xl bg-red-50 p-4">
                <span class="leading-snug text-slate-700">Actual: <strong>Medical</strong><br>Predicted: <strong class="text-red-600">Accident</strong></span>
                <b class="flex h-9.5 w-9.5 shrink-0 items-center justify-center rounded-[10px] bg-red-600 text-white">4</b>
            </div>
            <div class="flex items-center justify-between gap-3.5 rounded-xl bg-red-50 p-4">
                <span class="leading-snug text-slate-700">Actual: <strong>Traffic</strong><br>Predicted: <strong class="text-red-600">Accident</strong></span>
                <b class="flex h-9.5 w-9.5 shrink-0 items-center justify-center rounded-[10px] bg-red-600 text-white">5</b>
            </div>
            <div class="flex items-center justify-between gap-3.5 rounded-xl bg-red-50 p-4">
                <span class="leading-snug text-slate-700">Actual: <strong>Crime</strong><br>Predicted: <strong class="text-red-600">Traffic</strong></span>
                <b class="flex h-9.5 w-9.5 shrink-0 items-center justify-center rounded-[10px] bg-red-600 text-white">2</b>
            </div>
        </div>
    </section>

    <!-- Model information -->
    <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/60">
        <h2 class="mb-5 text-lg font-black text-slate-900">Model Information</h2>
        <div class="grid">
            <div class="grid gap-1.5 border-b border-slate-100 py-3.5">
                <span class="text-xs font-bold text-slate-500">Primary Model</span>
                <strong class="text-slate-900">Naive Bayes NLP Classifier</strong>
            </div>
            <div class="grid gap-1.5 border-b border-slate-100 py-3.5">
                <span class="text-xs font-bold text-slate-500">Candidate Models</span>
                <strong class="text-slate-900">SVM, Logistic Regression, Random Forest</strong>
            </div>
            <div class="grid gap-1.5 border-b border-slate-100 py-3.5">
                <span class="text-xs font-bold text-slate-500">Training Dataset</span>
                <strong class="text-slate-900">12,450 labeled incidents</strong>
            </div>
            <div class="grid gap-1.5 border-b border-slate-100 py-3.5">
                <span class="text-xs font-bold text-slate-500">Last Updated</span>
                <strong class="text-slate-900">May 20, 2026</strong>
            </div>
            <div class="grid gap-1.5 border-b border-slate-100 py-3.5">
                <span class="text-xs font-bold text-slate-500">Total Classifications</span>
                <strong class="text-slate-900">8,247 this month</strong>
            </div>
            <div class="mt-3.5 grid grid-cols-[1fr_auto] items-center gap-3 rounded-xl bg-emerald-50 p-4">
                <span class="text-xs font-bold text-slate-500">Model Status</span>
                <b class="rounded-full bg-emerald-500 px-3.5 py-2 text-white">Operational</b>
            </div>
        </div>
    </section>

</div>

@endsection