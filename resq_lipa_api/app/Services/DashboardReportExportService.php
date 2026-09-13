<?php

namespace App\Services;

use App\Models\IncidentReport;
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
        $categoryOptions = IncidentReport::whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values();

        $barangayOptions = IncidentReport::query()
            ->selectRaw('COALESCE(assigned_barangay, barangay) as barangay_name')
            ->where(function ($query) {
                $query->whereNotNull('assigned_barangay')
                    ->orWhereNotNull('barangay');
            })
            ->distinct()
            ->orderBy('barangay_name')
            ->pluck('barangay_name')
            ->filter()
            ->values();

        $validated = Validator::make($request->query(), [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'category' => ['nullable', 'string', 'max:255', Rule::in($categoryOptions->all())],
            'barangay' => ['nullable', 'string', 'max:255', Rule::in($barangayOptions->all())],
            'status' => ['nullable', 'in:pending,reviewing,resolved,dismissed'],
        ])->validate();

        $defaultDate = now()->toDateString();
        $dateFrom = $validated['date_from'] ?? $validated['date_to'] ?? $defaultDate;
        $dateTo = $validated['date_to'] ?? $dateFrom;
        $rangeStart = Carbon::parse($dateFrom)->startOfDay();
        $rangeEnd = Carbon::parse($dateTo)->endOfDay();

        if ($rangeStart->gt($rangeEnd)) {
            throw ValidationException::withMessages([
                'date_from' => 'The from date must be before or equal to the to date.',
            ]);
        }

        $filters = [
            'category' => $validated['category'] ?? null,
            'barangay' => $validated['barangay'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        $reports = IncidentReport::query()
            ->with('user:id,full_name,email,barangay')
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->when($filters['category'], fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['barangay'], function ($query, string $barangay) {
                $query->where(function ($barangayQuery) use ($barangay) {
                    $barangayQuery
                        ->where('assigned_barangay', $barangay)
                        ->orWhere('barangay', $barangay);
                });
            })
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('reporter_name')
            ->orderBy('created_at')
            ->get();

        return [
            'generated_at' => now(),
            'range_label' => $rangeStart->isSameDay($rangeEnd)
                ? $rangeStart->format('M d, Y')
                : $rangeStart->format('M d, Y') . ' to ' . $rangeEnd->format('M d, Y'),
            'filters' => [
                'Date From' => $rangeStart->toDateString(),
                'Date To' => $rangeEnd->toDateString(),
                'Category' => $filters['category'] ?: 'All',
                'Barangay' => $filters['barangay'] ?: 'All',
                'Status' => $filters['status'] ? ucwords($filters['status']) : 'All',
            ],
            'reports' => $reports,
            'summary' => $this->summarize($reports),
        ];
    }

    public function excel(array $data): string
    {
        $summary = $data['summary'];
        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= '<h2>ResQ Lipa Incident Reports</h2>';
        $html .= '<p><strong>Period:</strong> ' . e($data['range_label']) . '<br>';
        $html .= '<strong>Generated:</strong> ' . e($data['generated_at']->format('M d, Y h:i A')) . '</p>';

        $html .= '<table border="1"><tr><th>Filter</th><th>Value</th></tr>';
        foreach ($data['filters'] as $label => $value) {
            $html .= '<tr><td>' . e($label) . '</td><td>' . e($value) . '</td></tr>';
        }
        $html .= '</table><br>';

        $html .= '<table border="1"><tr><th>Reference</th><th>Resident</th><th>Contact</th><th>Category</th><th>Barangay</th><th>Status</th><th>Location</th><th>Submitted</th></tr>';
        foreach ($data['reports'] as $report) {
            $html .= '<tr>'
                . '<td>' . e($report->reference_number ?: $report->id) . '</td>'
                . '<td>' . e($this->residentName($report)) . '</td>'
                . '<td>' . e($report->reporter_contact ?: '-') . '</td>'
                . '<td>' . e($this->category($report)) . '</td>'
                . '<td>' . e($this->barangay($report)) . '</td>'
                . '<td>' . e(ucwords($report->status ?: 'pending')) . '</td>'
                . '<td>' . e($report->manual_location ?: $report->place_name ?: '-') . '</td>'
                . '<td>' . e($report->created_at?->format('M d, Y h:i A') ?: '-') . '</td>'
                . '</tr>';
        }
        $html .= '</table><br>';

        $html .= '<h3>Summary</h3>';
        $html .= '<p><strong>Total Reports:</strong> ' . $summary['total'] . '</p>';
        $html .= '<table border="1"><tr><th>Category</th><th>Count</th><th>Percentage</th><th>Top Barangay Hotspot</th><th>Recommendation</th></tr>';
        foreach ($summary['category_rows'] as $row) {
            $html .= '<tr>'
                . '<td>' . e($row['category']) . '</td>'
                . '<td>' . e($row['count']) . '</td>'
                . '<td>' . e($row['percentage']) . '%</td>'
                . '<td>' . e($row['hotspot']) . '</td>'
                . '<td>' . e($row['recommendation']) . '</td>'
                . '</tr>';
        }
        $html .= '</table>';

        $html .= '<p><strong>Highest Category in Lipa City:</strong> ' . e($summary['highest_category']) . '</p>';
        $html .= '<p><strong>Overall Hotspot Barangay:</strong> ' . e($summary['overall_hotspot']) . '</p>';
        $html .= '</body></html>';

        return $html;
    }

    public function pdf(array $data): string
    {
        $lines = $this->pdfLines($data);
        $pages = array_chunk($lines, 46);
        $objects = [];
        $pagesObjectNumber = 2;
        $fontObjectNumber = 3;
        $contentStartNumber = 4;
        $pageObjectStartNumber = $contentStartNumber + count($pages);

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';

        $kids = [];
        foreach ($pages as $index => $pageLines) {
            $pageObjectNumber = $pageObjectStartNumber + $index;
            $kids[] = "{$pageObjectNumber} 0 R";
        }
        $objects[$pagesObjectNumber] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
        $objects[$fontObjectNumber] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        foreach ($pages as $index => $pageLines) {
            $contentObjectNumber = $contentStartNumber + $index;
            $pageObjectNumber = $pageObjectStartNumber + $index;
            $stream = $this->pdfPageStream($pageLines);
            $objects[$contentObjectNumber] = "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream";
            $objects[$pageObjectNumber] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentObjectNumber} 0 R >>";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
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

        return [
            'total' => $total,
            'category_rows' => $categoryRows,
            'highest_category' => $categoryCounts->isEmpty()
                ? 'No reports'
                : $categoryCounts->keys()->first() . ' (' . $categoryCounts->first() . ')',
            'overall_hotspot' => $barangayCounts->isEmpty()
                ? 'No barangay data'
                : $barangayCounts->keys()->first() . ' (' . $barangayCounts->first() . ')',
        ];
    }

    private function pdfLines(array $data): array
    {
        $lines = [
            'ResQ Lipa Incident Reports',
            'Period: ' . $data['range_label'],
            'Generated: ' . $data['generated_at']->format('M d, Y h:i A'),
            '',
            'Filters:',
        ];

        foreach ($data['filters'] as $label => $value) {
            $lines[] = "  {$label}: {$value}";
        }

        $lines[] = '';
        $lines[] = 'Reports by Resident:';
        $lines[] = 'Ref | Resident | Category | Barangay | Status | Submitted';

        foreach ($data['reports'] as $report) {
            $lines[] = $this->clip(implode(' | ', [
                $report->reference_number ?: $report->id,
                $this->residentName($report),
                $this->category($report),
                $this->barangay($report),
                ucwords($report->status ?: 'pending'),
                $report->created_at?->format('M d, Y h:i A') ?: '-',
            ]), 115);
        }

        $lines[] = '';
        $lines[] = 'Summary:';
        $lines[] = 'Total Reports: ' . $data['summary']['total'];
        $lines[] = 'Highest Category in Lipa City: ' . $data['summary']['highest_category'];
        $lines[] = 'Overall Hotspot Barangay: ' . $data['summary']['overall_hotspot'];
        $lines[] = '';
        $lines[] = 'Category Breakdown, Hotspots, and Recommendations:';

        foreach ($data['summary']['category_rows'] as $row) {
            $lines[] = $this->clip("{$row['category']}: {$row['count']} reports ({$row['percentage']}%)", 115);
            $lines[] = $this->clip("  Hotspot: {$row['hotspot']}", 115);
            $lines[] = $this->clip("  Recommendation: {$row['recommendation']}", 115);
        }

        if ($data['summary']['total'] === 0) {
            $lines[] = 'No reports found for the selected filters.';
        }

        return $lines;
    }

    private function pdfPageStream(array $lines): string
    {
        $stream = "BT\n/F1 9 Tf\n40 752 Td\n12 TL\n";
        foreach ($lines as $line) {
            $stream .= '(' . $this->escapePdfText($line) . ") Tj\nT*\n";
        }
        return $stream . "ET";
    }

    private function escapePdfText(string $text): string
    {
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function clip(string $text, int $length): string
    {
        return strlen($text) <= $length ? $text : substr($text, 0, $length - 3) . '...';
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
