<?php

namespace App\Services;

use App\Models\IncidentReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Date range and filters shared by the dashboard and its PDF/Excel exports,
 * already limited to what the logged-in user may see (ReportScope).
 *
 * With no dates chosen the range is "all dates": from the first report to
 * today.
 */
class ReportFilters
{
    public Carbon $rangeStart;
    public Carbon $rangeEnd;
    public bool $allDates;

    /** @var array{category: ?string, barangay: ?string, status: ?string} */
    public array $filters;

    public Collection $categoryOptions;
    public Collection $barangayOptions;

    public function __construct(private ReportScope $scope)
    {
    }

    public function fromRequest(Request $request): static
    {
        $scoped = fn () => $this->scope->apply(IncidentReport::query());

        $this->categoryOptions = $scoped()->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category')->filter()->values();

        $this->barangayOptions = $scoped()
            ->selectRaw('COALESCE(assigned_barangay, barangay) as barangay_name')
            ->where(fn ($q) => $q->whereNotNull('assigned_barangay')->orWhereNotNull('barangay'))
            ->distinct()->orderBy('barangay_name')->pluck('barangay_name')->filter()->values();

        $validated = Validator::make($request->query(), [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'category' => ['nullable', 'string', 'max:255', Rule::in($this->categoryOptions->all())],
            'barangay' => ['nullable', 'string', 'max:255', Rule::in($this->barangayOptions->all())],
            'status' => ['nullable', 'in:pending,reviewing,resolved,dismissed'],
        ])->validate();

        $this->allDates = empty($validated['date_from']) && empty($validated['date_to']);

        if ($this->allDates) {
            $first = $scoped()->min('created_at');
            $this->rangeStart = ($first ? Carbon::parse($first) : now())->startOfDay();
            $this->rangeEnd = now()->endOfDay();
        } else {
            $from = $validated['date_from'] ?? $validated['date_to'];
            $this->rangeStart = Carbon::parse($from)->startOfDay();
            $this->rangeEnd = Carbon::parse($validated['date_to'] ?? $from)->endOfDay();
        }

        if ($this->rangeStart->gt($this->rangeEnd)) {
            throw ValidationException::withMessages([
                'date_from' => 'The from date must be before or equal to the to date.',
            ]);
        }

        $this->filters = [
            'category' => $validated['category'] ?? null,
            'barangay' => $validated['barangay'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        return $this;
    }

    /** Reports matching the filters, optionally within another date range. */
    public function query(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->scope->apply(IncidentReport::query())
            ->whereBetween('created_at', [$start ?? $this->rangeStart, $end ?? $this->rangeEnd])
            ->when($this->filters['category'], fn ($q, string $category) => $q->where('category', $category))
            ->when($this->filters['barangay'], fn ($q, string $barangay) => $q->where(
                fn ($b) => $b->where('assigned_barangay', $barangay)->orWhere('barangay', $barangay)
            ))
            ->when($this->filters['status'], fn ($q, string $status) => $q->where('status', $status));
    }

    public function rangeLabel(): string
    {
        $dates = $this->rangeStart->isSameDay($this->rangeEnd)
            ? $this->rangeStart->format('M d, Y')
            : $this->rangeStart->format('M d, Y') . ' to ' . $this->rangeEnd->format('M d, Y');

        return $this->allDates ? "All dates ({$dates})" : $dates;
    }
}
