@extends('layouts.app')

@section('content')

<div class="page-heading">
    <div>
        <h1>AI Performance</h1>
        <p>NLP model performance and incident category classification metrics</p>
    </div>
    <div class="dashboard-date-pill">Naive Bayes • Dummy Data</div>
</div>

<div class="ai-metric-grid">
    <div class="ai-metric-card metric-purple">
        <span class="ai-metric-icon">NB</span>
        <p>Model Accuracy</p>
        <strong>94.7%</strong>
        <small>+1.5% this week</small>
    </div>
    <div class="ai-metric-card metric-blue">
        <span class="ai-metric-icon">P</span>
        <p>Precision</p>
        <strong>93.1%</strong>
        <small>High confidence</small>
    </div>
    <div class="ai-metric-card metric-green">
        <span class="ai-metric-icon">R</span>
        <p>Recall</p>
        <strong>92.2%</strong>
        <small>Excellent coverage</small>
    </div>
    <div class="ai-metric-card metric-amber">
        <span class="ai-metric-icon">F1</span>
        <p>F1-Score</p>
        <strong>92.6%</strong>
        <small>Balanced model</small>
    </div>
    <div class="ai-metric-card metric-red">
        <span class="ai-metric-icon">ms</span>
        <p>Avg Processing</p>
        <strong>0.95s</strong>
        <small>Real-time ready</small>
    </div>
</div>

<div class="ai-performance-grid">
    <section class="dashboard-panel">
        <h2>Model Performance Trends</h2>
        <div class="ai-line-chart">
            <svg viewBox="0 0 820 250" role="img" aria-label="Dummy model performance trend chart">
                <g class="chart-grid-lines">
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
                <polyline class="ai-trend-line accuracy-line" points="45,132 152,120 259,103 366,95 473,84 580,74 687,66 795,58"></polyline>
                <polyline class="ai-trend-line precision-line" points="45,145 152,128 259,112 366,98 473,90 580,82 687,75 795,66"></polyline>
                <polyline class="ai-trend-line recall-line" points="45,154 152,135 259,118 366,107 473,92 580,88 687,80 795,72"></polyline>
                <g class="chart-labels">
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
            <div class="multi-legend">
                <span><i class="legend-accuracy"></i> Accuracy</span>
                <span><i class="legend-precision"></i> Precision</span>
                <span><i class="legend-recall"></i> Recall</span>
            </div>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Classification Performance by Category</h2>
        <div class="ai-category-chart">
            <div style="--correct: 148; --incorrect: 12"><span>Fire</span></div>
            <div style="--correct: 134; --incorrect: 18"><span>Accident</span></div>
            <div style="--correct: 98; --incorrect: 14"><span>Medical</span></div>
            <div style="--correct: 76; --incorrect: 11"><span>Crime</span></div>
            <div style="--correct: 118; --incorrect: 16"><span>Traffic</span></div>
            <div style="--correct: 45; --incorrect: 7"><span>Disaster</span></div>
        </div>
        <div class="multi-legend mt-3">
            <span><i class="legend-correct"></i> Correct</span>
            <span><i class="legend-incorrect"></i> Incorrect</span>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Confidence Score Distribution</h2>
        <div class="confidence-layout">
            <div class="confidence-pie"></div>
            <div class="confidence-list">
                <span class="confidence-high">90-100%: 425</span>
                <span class="confidence-good">80-89%: 138</span>
                <span class="confidence-mid">70-79%: 45</span>
                <span class="confidence-low">Below 70%: 17</span>
            </div>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Processing Time (24h)</h2>
        <div class="processing-chart">
            <svg viewBox="0 0 820 250" role="img" aria-label="Dummy model processing time chart">
                <g class="chart-grid-lines">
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
                <polyline class="processing-line" points="45,145 170,156 295,98 420,75 545,88 670,132 795,152"></polyline>
                <g class="chart-labels">
                    <text x="45" y="244">00:00</text>
                    <text x="170" y="244">04:00</text>
                    <text x="295" y="244">08:00</text>
                    <text x="420" y="244">12:00</text>
                    <text x="545" y="244">16:00</text>
                    <text x="670" y="244">20:00</text>
                    <text x="760" y="244">24:00</text>
                </g>
            </svg>
            <div class="chart-legend"><span></span> Avg Time (sec)</div>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Common Misclassifications</h2>
        <div class="misclassification-list">
            <div><span>Actual: <strong>Fire</strong><br>Predicted: <strong>Accident</strong></span><b>3</b></div>
            <div><span>Actual: <strong>Medical</strong><br>Predicted: <strong>Accident</strong></span><b>4</b></div>
            <div><span>Actual: <strong>Traffic</strong><br>Predicted: <strong>Accident</strong></span><b>5</b></div>
            <div><span>Actual: <strong>Crime</strong><br>Predicted: <strong>Traffic</strong></span><b>2</b></div>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Model Information</h2>
        <div class="model-info-list">
            <div><span>Primary Model</span><strong>Naive Bayes NLP Classifier</strong></div>
            <div><span>Candidate Models</span><strong>SVM, Logistic Regression, Random Forest</strong></div>
            <div><span>Training Dataset</span><strong>12,450 labeled incidents</strong></div>
            <div><span>Last Updated</span><strong>May 20, 2026</strong></div>
            <div><span>Total Classifications</span><strong>8,247 this month</strong></div>
            <div class="model-status-row"><span>Model Status</span><b>Operational</b></div>
        </div>
    </section>
</div>

@endsection
