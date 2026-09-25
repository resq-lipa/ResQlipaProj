<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Incident Report</title>
@php
    $summary = $data['summary'];
    $total = $summary['total'];
    $rows = $summary['category_rows'];
    $from = \Illuminate\Support\Carbon::parse($data['filters']['Date From']);
    $to = \Illuminate\Support\Carbon::parse($data['filters']['Date To']);
    $period = $from->isSameDay($to) ? $from->format('F j, Y') : $from->format('F j, Y') . ' to ' . $to->format('F j, Y');
    $statusOrder = ['pending' => 'pending', 'reviewing' => 'under review', 'resolved' => 'resolved', 'dismissed' => 'dismissed'];
    $statusParts = collect($statusOrder)
        ->filter(fn ($label, $key) => ($statusCounts[$key] ?? 0) > 0)
        ->map(fn ($label, $key) => number_format($statusCounts[$key]) . ' ' . ($statusCounts[$key] === 1 ? 'was' : 'were') . ' ' . $label)
        ->values();
    $statusSentence = match ($statusParts->count()) {
        0 => '',
        1 => $statusParts[0],
        default => $statusParts->slice(0, -1)->implode(', ') . ', and ' . $statusParts->last(),
    };
    $appliedFilters = collect($data['filters'])
        ->except(['Date From', 'Date To', 'Barangay'])
        ->reject(fn ($value) => $value === 'All');
@endphp
<style>
    @page { margin: 150px 60px 70px 60px; }

    body { font-family: DejaVu Serif, serif; font-size: 10.5px; line-height: 1.5; color: #111; }

    header { position: fixed; top: -125px; left: 0; right: 0; }
    .letterhead { width: 100%; border-collapse: collapse; }
    .letterhead td { vertical-align: middle; text-align: center; }
    .letterhead img { width: 62px; height: 62px; }
    .lh-small { font-size: 10px; }
    .lh-city { font-size: 14px; font-weight: bold; letter-spacing: 1px; }
    .lh-system { font-size: 9.5px; font-style: italic; margin-top: 2px; }
    .rule { border-top: 2px solid #111; margin-top: 8px; }
    .rule-thin { border-top: 0.6px solid #111; margin-top: 2px; }

    footer { position: fixed; bottom: -48px; left: 0; right: 0; font-size: 8.5px; color: #444; border-top: 0.6px solid #888; padding-top: 5px; }

    .title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 2px; margin: 0; }
    .subtitle { text-align: center; font-size: 10.5px; margin: 2px 0 0; }

    .meta { width: 100%; border-collapse: collapse; margin: 16px 0 6px; }
    .meta td { padding: 1px 0; vertical-align: top; }
    .meta td.k { width: 90px; font-weight: bold; }

    h2 { font-size: 11.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; margin: 18px 0 6px; }
    p { margin: 0 0 8px; text-align: justify; }

    table.grid { width: 100%; border-collapse: collapse; font-size: 9.5px; }
    table.grid th, table.grid td { border: 0.6px solid #555; padding: 4px 6px; vertical-align: top; }
    table.grid th { background: #e9e9e9; font-weight: bold; text-align: center; }
    table.grid td.c { text-align: center; }
    table.grid td.r { text-align: right; }
    table.grid tfoot td { font-weight: bold; background: #f4f4f4; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }

    ol.recs { margin: 0; padding-left: 18px; }
    ol.recs li { margin-bottom: 5px; text-align: justify; }

    .end { text-align: center; font-size: 9.5px; font-style: italic; margin-top: 18px; }
    .small { font-size: 8.5px; color: #444; }
    .sign { width: 100%; margin-top: 34px; border-collapse: collapse; page-break-inside: avoid; }
    .sign td { width: 50%; vertical-align: top; padding-right: 30px; }
    .sign .line { border-top: 0.6px solid #111; margin-top: 30px; padding-top: 3px; font-weight: bold; }
</style>
</head>
<body>

<header>
    <table class="letterhead">
        <tr>
            <td style="width: 80px; text-align: left;"><img src="{{ $seal }}" alt=""></td>
            <td>
                <div class="lh-small">Republic of the Philippines</div>
                <div class="lh-small">Province of Batangas</div>
                <div class="lh-city">CITY OF LIPA</div>
                <div class="lh-system">ResQ-Lipa Emergency Incident Monitoring</div>
            </td>
            <td style="width: 80px; text-align: right;"><img src="{{ $logo }}" alt=""></td>
        </tr>
    </table>
    <div class="rule"></div>
    <div class="rule-thin"></div>
</header>

<footer>
    Incident Report &mdash; {{ $period }}
</footer>

<main>
    <p class="title">INCIDENT REPORT</p>
    <p class="subtitle">For the period {{ $period }}</p>

    <table class="meta">
        <tr><td class="k">Date issued:</td><td>{{ $data['generated_at']->format('F j, Y') }}</td></tr>
        <tr><td class="k">Coverage:</td><td>{{ $data['filters']['Barangay'] === 'All' ? 'All barangays of Lipa City' : 'Barangay ' . $data['filters']['Barangay'] }}</td></tr>
        @foreach($appliedFilters as $label => $value)
            <tr><td class="k">{{ $label }}:</td><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    <h2>I. Summary</h2>
    @if($total === 0)
        <p>No incident reports were received for the period covered by this report.</p>
    @else
        <p>
            A total of <strong>{{ number_format($total) }}</strong> incident {{ $total === 1 ? 'report was' : 'reports were' }}
            received through the ResQ-Lipa reporting system for the period {{ $period }}.
            @if($statusSentence)
                As of the date of this report, {{ $statusSentence }}.
            @endif
        </p>
        <p>
            The most frequently reported category was <strong>{{ $rows->first()['category'] }}</strong>,
            with {{ number_format($rows->first()['count']) }} {{ $rows->first()['count'] === 1 ? 'report' : 'reports' }}
            ({{ $rows->first()['percentage'] }}% of the total).
            @if(! str_starts_with($summary['overall_hotspot'], 'No barangay') && ! str_starts_with($summary['overall_hotspot'], 'Unspecified'))
                The barangay with the highest number of reports was <strong>{{ preg_replace('/\s*\(\d+\)$/', '', $summary['overall_hotspot']) }}</strong>.
            @endif
        </p>
        @if($summary['avg_first_action_minutes'] !== null || $summary['avg_resolve_minutes'] !== null)
            <p>
                @if($summary['avg_first_action_minutes'] !== null)
                    On average, officials first acted on a report within <strong>{{ $duration($summary['avg_first_action_minutes']) }}</strong> of it being submitted.
                @endif
                @if($summary['avg_resolve_minutes'] !== null)
                    Resolved reports took an average of <strong>{{ $duration($summary['avg_resolve_minutes']) }}</strong> from submission to resolution.
                @endif
            </p>
        @endif
        @if($summary['passed_on'] > 0)
            <p>
                {{ number_format($summary['passed_on']) }} {{ $summary['passed_on'] === 1 ? 'report was' : 'reports were' }}
                forwarded to the nearest barangay with an active official because the barangay where the incident happened had none.
            </p>
        @endif
    @endif

    @if($total > 0)
        <h2>II. Reports by Category</h2>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 6%;">No.</th>
                    <th>Category</th>
                    <th style="width: 15%;">No. of Reports</th>
                    <th style="width: 13%;">Percentage</th>
                    <th style="width: 30%;">Barangay with Most Reports</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $row)
                    <tr>
                        <td class="c">{{ $i + 1 }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td class="c">{{ number_format($row['count']) }}</td>
                        <td class="c">{{ $row['percentage'] }}%</td>
                        <td>{{ $row['hotspot'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="r">Total</td>
                    <td class="c">{{ number_format($total) }}</td>
                    <td class="c">100%</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <h2>III. Reports by Barangay</h2>
        <table class="grid">
            <thead>
                <tr>
                    <th>Barangay</th>
                    <th style="width: 9%;">Total</th>
                    <th style="width: 10%;">Pending</th>
                    <th style="width: 11%;">Under Review</th>
                    <th style="width: 10%;">Resolved</th>
                    <th style="width: 11%;">Dismissed</th>
                    <th style="width: 22%;">Most Reported</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary['barangay_rows'] as $row)
                    <tr>
                        <td>{{ $row['barangay'] }}</td>
                        <td class="c">{{ number_format($row['total']) }}</td>
                        <td class="c">{{ $row['pending'] }}</td>
                        <td class="c">{{ $row['reviewing'] }}</td>
                        <td class="c">{{ $row['resolved'] }}</td>
                        <td class="c">{{ $row['dismissed'] }}</td>
                        <td>{{ $row['top_category'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>IV. Recommendations</h2>
        <ol class="recs">
            @foreach($rows as $row)
                <li><strong>{{ $row['category'] }}.</strong> {{ $row['recommendation'] }}</li>
            @endforeach
        </ol>

        <h2>V. List of Incident Reports</h2>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
                    <th style="width: 15%;">Reference No.</th>
                    <th style="width: 15%;">Date and Time</th>
                    <th style="width: 17%;">Category</th>
                    <th style="width: 17%;">Barangay</th>
                    <th>Reported By</th>
                    <th style="width: 11%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['reports']->sortBy('created_at')->values() as $i => $report)
                    <tr>
                        <td class="c">{{ $i + 1 }}</td>
                        <td>{{ $report->reference_number ?: $report->id }}</td>
                        <td>{{ $report->created_at?->format('M j, Y') }}<br>{{ $report->created_at?->format('g:i A') }}</td>
                        <td>{{ $category($report) }}</td>
                        <td>
                            {{ $report->barangay ?: $barangay($report) }}
                            @if($report->barangay && $report->assigned_barangay && strcasecmp($report->barangay, $report->assigned_barangay) !== 0)
                                <br><span class="small">sent to {{ $report->assigned_barangay }}</span>
                            @endif
                        </td>
                        <td>{{ $residentName($report) }}</td>
                        <td class="c">{{ $report->status === 'reviewing' ? 'Under Review' : ucfirst($report->status ?: 'pending') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="end">&mdash; End of Report &mdash;</p>

    <table class="sign">
        <tr>
            <td>
                Prepared by:
                <div class="line">{{ $data['prepared_by']['name'] ?? '' }}</div>
                <div class="small">{{ $data['prepared_by']['role'] ?? '' }}</div>
            </td>
            <td>
                Noted by:
                <div class="line">&nbsp;</div>
                <div class="small">Signature over printed name</div>
            </td>
        </tr>
    </table>
</main>

</body>
</html>
