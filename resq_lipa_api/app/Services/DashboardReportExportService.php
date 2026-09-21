<?php

namespace App\Services;

use App\Models\IncidentReport;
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
        $pdf = Pdf::loadView('exports.incident-report-pdf', [
            'data' => $data,
            'statusCounts' => $data['reports']->countBy(fn (IncidentReport $report) => $report->status ?: 'pending'),
            // JPEG copies: dompdf needs the GD extension for PNG images.
            'logo' => $this->imageDataUri(resource_path('pdf/resq-lipa-logo.jpg')),
            'seal' => $this->imageDataUri(resource_path('pdf/lipa-city-seal.jpg')),
            'residentName' => fn (IncidentReport $report) => $this->residentName($report),
            'category' => fn (IncidentReport $report) => $this->category($report),
            'barangay' => fn (IncidentReport $report) => $this->barangay($report),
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
