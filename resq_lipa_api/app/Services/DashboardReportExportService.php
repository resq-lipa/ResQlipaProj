<?php

namespace App\Services;

use App\Models\IncidentReport;
use App\Support\XlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DashboardReportExportService
{
    public function build(Request $request): array
    {
        $filters = app(ReportFilters::class)->fromRequest($request);

        $reports = $filters->query()
            ->with(['user:id,full_name,email,barangay', 'statusLogs:id,incident_report_id,new_status,created_at'])
            ->orderBy('created_at')
            ->get();
        $user = app(ReportScope::class)->user();

        return [
            'generated_at' => now(),
            'range_label' => $filters->rangeLabel(),
            'filters' => [
                'Date From' => $filters->rangeStart->toDateString(),
                'Date To' => $filters->rangeEnd->toDateString(),
                'Category' => $filters->filters['category'] ?: 'All',
                'Barangay' => $filters->filters['barangay'] ?: (app(ReportScope::class)->barangay() ?? 'All'),
                'Status' => $filters->filters['status'] ? ucwords($filters->filters['status']) : 'All',
            ],
            'reports' => $reports,
            'summary' => $this->summarize($reports),
            'prepared_by' => $user ? [
                'name' => $user->full_name,
                'role' => $user->role === 'official' ? 'Barangay Official, ' . $user->barangay : 'System Administrator',
            ] : null,
        ];
    }

    /**
     * A real .xlsx workbook: Summary, All Reports, By Barangay, By Category,
     * Daily Count, then one sheet per barangay with its own reports.
     */
    public function excel(array $data): string
    {
        $summary = $data['summary'];
        $reports = $data['reports'];
        $xlsx = new XlsxWriter();

        // Summary
        $rows = [
            ['ResQ-Lipa Incident Reports'],
            ['Generated ' . $data['generated_at']->format('M d, Y h:i A') . ($data['prepared_by'] ? ' by ' . $data['prepared_by']['name'] : '')],
            [],
            ['Period', $data['range_label']],
        ];
        foreach ($data['filters'] as $label => $value) {
            if (! in_array($label, ['Date From', 'Date To'], true)) {
                $rows[] = [$label, $value];
            }
        }
        $rows[] = [];
        $rows[] = ['Totals', ''];
        $totalsStart = count($rows);
        $rows[] = ['Total reports', $summary['total']];
        foreach (self::STATUS_LABELS as $key => $label) {
            $rows[] = [$label, $summary['status_counts'][$key] ?? 0];
        }
        $rows[] = ['Sent to a nearby barangay (no official in their own)', $summary['passed_on']];
        $rows[] = ['Average time to first action', $this->duration($summary['avg_first_action_minutes'])];
        $rows[] = ['Average time to resolve', $this->duration($summary['avg_resolve_minutes'])];
        $rows[] = ['Most reported category', $summary['highest_category']];
        $rows[] = ['Barangay with most reports', $summary['overall_hotspot']];
        $xlsx->addSheet('Summary', $rows, [48, 42], null, [1 => XlsxWriter::STYLE_TITLE, 2 => XlsxWriter::STYLE_MUTED, $totalsStart => XlsxWriter::STYLE_BOLD]);

        // All reports
        $xlsx->addSheet('All Reports', array_merge([self::REPORT_HEADERS], $reports->map(fn ($r) => $this->reportRow($r))->all()), self::REPORT_WIDTHS);

        // By barangay
        $rows = [['Barangay', 'Total', 'Pending', 'Reviewing', 'Resolved', 'Dismissed', 'Most reported category', 'Average time to resolve']];
        foreach ($summary['barangay_rows'] as $row) {
            $rows[] = [$row['barangay'], $row['total'], $row['pending'], $row['reviewing'], $row['resolved'], $row['dismissed'], $row['top_category'], $this->duration($row['avg_resolve_minutes'])];
        }
        $xlsx->addSheet('By Barangay', $rows, [26, 9, 10, 11, 10, 11, 28, 22]);

        // By category
        $rows = [['Category', 'Reports', 'Percent of total', 'Barangay with most reports', 'Recommendation']];
        foreach ($summary['category_rows'] as $row) {
            $rows[] = [$row['category'], $row['count'], (float) $row['percentage'] / 100, $row['hotspot'], $row['recommendation']];
        }
        $xlsx->addSheet('By Category', $rows, [24, 10, 15, 30, 70]);

        // Daily count
        $rows = [['Date', 'Reports']];
        foreach ($summary['daily'] as $date => $count) {
            $rows[] = [$date, $count];
        }
        $xlsx->addSheet('Daily Count', $rows, [16, 10]);

        // One sheet per barangay
        foreach ($reports->groupBy(fn ($r) => $this->barangay($r))->sortKeys() as $barangay => $group) {
            $xlsx->addSheet($barangay, array_merge([self::REPORT_HEADERS], $group->map(fn ($r) => $this->reportRow($r))->all()), self::REPORT_WIDTHS);
        }

        return $xlsx->toString();
    }

    private const STATUS_LABELS = ['pending' => 'Pending', 'reviewing' => 'Reviewing', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'];

    private const REPORT_HEADERS = ['Reference', 'Date', 'Time', 'Category', 'Status', 'Barangay (location)', 'Sent to barangay', 'Location', 'Latitude', 'Longitude', 'Reported by', 'Contact', 'Description', 'AI category', 'AI confidence', 'Last status change', 'Minutes to resolve'];

    private const REPORT_WIDTHS = [16, 12, 9, 20, 11, 20, 18, 34, 11, 11, 22, 16, 60, 18, 12, 19, 12];

    private function reportRow(IncidentReport $report): array
    {
        $resolved = $report->status === 'resolved' && $report->status_updated_at && $report->created_at
            ? (int) round(abs($report->created_at->diffInMinutes($report->status_updated_at)))
            : null;

        return [
            $report->reference_number ?: (string) $report->id,
            $report->created_at?->format('Y-m-d'),
            $report->created_at?->format('h:i A'),
            $this->category($report),
            self::STATUS_LABELS[$report->status ?: 'pending'] ?? ucfirst((string) $report->status),
            $report->barangay ?: $this->barangay($report),
            $this->barangay($report),
            $report->manual_location ?: $report->place_name,
            $report->latitude !== null ? (float) $report->latitude : null,
            $report->longitude !== null ? (float) $report->longitude : null,
            $this->residentName($report),
            $report->reporter_contact,
            $report->description,
            $report->ai_category,
            $report->ai_confidence !== null ? round((float) $report->ai_confidence, 2) : null,
            $report->status_updated_at?->format('Y-m-d h:i A'),
            $resolved,
        ];
    }

    private function duration(?float $minutes): string
    {
        if ($minutes === null) {
            return 'N/A';
        }
        if ($minutes < 60) {
            return round($minutes) . ' min';
        }
        if ($minutes < 1440) {
            return round($minutes / 60, 1) . ' hr';
        }

        return round($minutes / 1440, 1) . ' days';
    }

    public function pdf(array $data): string
    {
        $pdf = Pdf::loadView('exports.incident-report-pdf', [
            'data' => $data,
            'statusCounts' => $data['reports']->countBy(fn (IncidentReport $report) => $report->status ?: 'pending'),
            // JPEG copies: dompdf needs the GD extension for PNG images.
            // Top right: Lipa City Disaster Risk Reduction and Management Office (CDRRMO).
            'logo' => $this->imageDataUri(resource_path('pdf/cdrrmo-lipa-logo.jpg')),
            'seal' => $this->imageDataUri(resource_path('pdf/lipa-city-seal.jpg')),
            'residentName' => fn (IncidentReport $report) => $this->residentName($report),
            'category' => fn (IncidentReport $report) => $this->category($report),
            'barangay' => fn (IncidentReport $report) => $this->barangay($report),
            'duration' => fn (?float $minutes) => $this->duration($minutes),
        ])->setPaper('a4', 'portrait');

        // dompdf can't print the total page count from CSS, so the page
        // numbers are drawn onto each page after layout.
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Serif');
        $canvas->page_text($canvas->get_width() - 104, $canvas->get_height() - 28, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.27, 0.27, 0.27]);

        return $dompdf->output();
    }

    private function imageDataUri(string $path): string
    {
        return 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($path));
    }

    private function summarize(Collection $reports): array
    {
        $total = $reports->count();
        $categoryCounts = $reports
            ->groupBy(fn (IncidentReport $report) => $this->category($report))
            ->map->count()
            ->sortDesc();

        $categoryRows = $categoryCounts->map(function (int $count, string $category) use ($reports, $total) {
            $hotspot = $reports
                ->filter(fn (IncidentReport $report) => $this->category($report) === $category)
                ->groupBy(fn (IncidentReport $report) => $this->barangay($report))
                ->map->count()
                ->sortDesc();

            $topBarangay = $hotspot->isEmpty()
                ? 'No barangay data'
                : $hotspot->keys()->first() . ' (' . $hotspot->first() . ')';

            return [
                'category' => $category,
                'count' => $count,
                'percentage' => $total > 0 ? number_format(($count / $total) * 100, 2) : '0.00',
                'hotspot' => $topBarangay,
                'recommendation' => $this->recommendation($category),
            ];
        })->values();

        $barangayCounts = $reports
            ->groupBy(fn (IncidentReport $report) => $this->barangay($report))
            ->map->count()
            ->sortDesc();

        // Minutes from submission to the first status change, and to resolved.
        $firstAction = $reports->map(function (IncidentReport $report) {
            $first = $report->statusLogs->sortBy('created_at')->first();
            return $first && $report->created_at ? abs($report->created_at->diffInMinutes($first->created_at)) : null;
        })->filter(fn ($m) => $m !== null);
        $resolveMinutes = fn (Collection $group) => $group
            ->filter(fn (IncidentReport $r) => $r->status === 'resolved' && $r->status_updated_at && $r->created_at)
            ->map(fn (IncidentReport $r) => abs($r->created_at->diffInMinutes($r->status_updated_at)));

        $barangayRows = $reports->groupBy(fn (IncidentReport $report) => $this->barangay($report))
            ->map(function (Collection $group, string $barangay) use ($resolveMinutes) {
                $statuses = $group->countBy(fn (IncidentReport $r) => $r->status ?: 'pending');
                $topCategory = $group->countBy(fn (IncidentReport $r) => $this->category($r))->sortDesc();
                $resolved = $resolveMinutes($group);

                return [
                    'barangay' => $barangay,
                    'total' => $group->count(),
                    'pending' => $statuses['pending'] ?? 0,
                    'reviewing' => $statuses['reviewing'] ?? 0,
                    'resolved' => $statuses['resolved'] ?? 0,
                    'dismissed' => $statuses['dismissed'] ?? 0,
                    'top_category' => $topCategory->keys()->first() ?? '-',
                    'avg_resolve_minutes' => $resolved->isEmpty() ? null : $resolved->avg(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $allResolved = $resolveMinutes($reports);

        return [
            'total' => $total,
            'status_counts' => $reports->countBy(fn (IncidentReport $r) => $r->status ?: 'pending')->all(),
            'barangay_rows' => $barangayRows,
            'passed_on' => $reports->filter(fn (IncidentReport $r) => $r->assigned_barangay && $r->barangay
                && mb_strtolower($r->assigned_barangay) !== mb_strtolower($r->barangay))->count(),
            'avg_first_action_minutes' => $firstAction->isEmpty() ? null : $firstAction->avg(),
            'avg_resolve_minutes' => $allResolved->isEmpty() ? null : $allResolved->avg(),
            'daily' => $reports->groupBy(fn (IncidentReport $r) => $r->created_at?->format('Y-m-d') ?? '-')
                ->map->count()->sortKeys()->all(),
            'category_rows' => $categoryRows,
            'highest_category' => $categoryCounts->isEmpty()
                ? 'No reports'
                : $categoryCounts->keys()->first() . ' (' . $categoryCounts->first() . ')',
            'overall_hotspot' => $barangayCounts->isEmpty()
                ? 'No barangay data'
                : $barangayCounts->keys()->first() . ' (' . $barangayCounts->first() . ')',
        ];
    }

    private function residentName(IncidentReport $report): string
    {
        return $report->reporter_name
            ?: $report->user?->full_name
            ?: 'Unknown resident';
    }

    private function category(IncidentReport $report): string
    {
        return $report->category ?: $report->ai_category ?: 'Unspecified';
    }

    private function barangay(IncidentReport $report): string
    {
        return $report->assigned_barangay ?: $report->barangay ?: 'Unspecified';
    }

    private function recommendation(string $category): string
    {
        $key = strtolower($category);

        if (str_contains($key, 'fire')) {
            return 'Increase fire safety inspections, hydrant checks, and household fire-prevention campaigns in hotspot barangays.';
        }
        if (str_contains($key, 'traffic') || str_contains($key, 'accident')) {
            return 'Review traffic flow, add warning signs, improve enforcement, and prioritize road-safety visibility in hotspot areas.';
        }
        if (str_contains($key, 'medical')) {
            return 'Coordinate first-aid readiness, ambulance staging, and health awareness campaigns near frequent incident areas.';
        }
        if (str_contains($key, 'crime') || str_contains($key, 'theft')) {
            return 'Strengthen patrol scheduling, lighting, CCTV coverage, and community reporting in identified hotspots.';
        }
        if (str_contains($key, 'flood')) {
            return 'Prioritize drainage clearing, flood monitoring, and early warning notices before heavy rainfall.';
        }
        if (str_contains($key, 'hazard')) {
            return 'Inspect reported hazard sources, coordinate containment teams, and educate residents on safe reporting distances.';
        }
        if (str_contains($key, 'power')) {
            return 'Coordinate with utility providers and map repeated outage areas for preventive maintenance.';
        }
        if (str_contains($key, 'missing')) {
            return 'Improve rapid information sharing with barangays, schools, transport terminals, and nearby establishments.';
        }

        return 'Monitor recurring patterns, validate hotspot causes, and assign prevention actions with barangay officials.';
    }
}
