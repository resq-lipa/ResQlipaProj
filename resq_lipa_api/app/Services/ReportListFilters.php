<?php

namespace App\Services;

use App\Models\IncidentReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Type, barangay and status filters for the Incident Reports and Dismissed
 * Reports lists. Options come from the reports the user may see; the
 * barangay is where the incident happened (what the lists show).
 */
class ReportListFilters
{
    public Collection $typeOptions;
    public Collection $barangayOptions;

    /** @var array{category: ?string, barangay: ?string, status: ?string} */
    public array $selected;

    public function __construct(private ReportScope $scope)
    {
    }

    /** @param callable(Builder): mixed|null $base narrows the list (e.g. only dismissed reports) */
    public function fromRequest(Request $request, ?callable $base = null): static
    {
        $scoped = function () use ($base) {
            $query = $this->scope->apply(IncidentReport::query());
            if ($base) {
                $base($query);
            }

            return $query;
        };

        $this->typeOptions = $scoped()->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category')->filter()->values();
        $this->barangayOptions = $scoped()->whereNotNull('barangay')
            ->distinct()->orderBy('barangay')->pluck('barangay')->filter()->values();

        $pick = fn (string $key, Collection $allowed) => in_array($request->query($key), $allowed->all(), true) ? $request->query($key) : null;

        $this->selected = [
            'category' => $pick('category', $this->typeOptions),
            'barangay' => $pick('barangay', $this->barangayOptions),
            'status' => $pick('status', collect(array_keys(ReportStatusService::LABELS))),
        ];

        return $this;
    }

    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->selected['category'], fn ($q, $category) => $q->where('category', $category))
            ->when($this->selected['barangay'], fn ($q, $barangay) => $q->where('barangay', $barangay))
            ->when($this->selected['status'], fn ($q, $status) => $q->where('status', $status));
    }

    public function active(): bool
    {
        return (bool) array_filter($this->selected);
    }
}
