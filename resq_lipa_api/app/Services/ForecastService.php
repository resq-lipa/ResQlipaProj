<?php

namespace App\Services;

use App\Models\IncidentReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A simple, explainable outlook for the next 7 days (predictive analytics).
 *
 * Expected reports = weighted average of the last 4 weekly counts, with the
 * most recent week weighted 4, then 3, 2 and 1. A barangay or category is
 * "rising" when last week is at least 25% above the average of the three
 * weeks before it (and had at least 2 reports), "falling" when 25% below.
 * Busiest day and hours come from the last 8 weeks. Limited to what the
 * signed-in user may see (ReportScope).
 */
class ForecastService
{
    private const WEIGHTS = [4, 3, 2, 1]; // week 1 = the most recent 7 days

    public function __construct(private ReportScope $scope)
    {
    }

    public function outlook(): array
    {
        $now = now();
        $since = $now->copy()->subDays(56)->startOfDay();

        $reports = $this->scope->apply(IncidentReport::query())
            ->where('created_at', '>=', $since)
            ->get(['id', 'category', 'ai_category', 'barangay', 'assigned_barangay', 'created_at']);

        $recent = $reports->filter(fn ($r) => $r->created_at->gte($now->copy()->subDays(28)));

        $byBarangay = $this->forecastGroups($recent, fn ($r) => $r->assigned_barangay ?: $r->barangay ?: 'Unassigned', $now);
        $byCategory = $this->forecastGroups($recent, fn ($r) => $r->category ?: $r->ai_category ?: 'Other', $now);
        $total = $this->forecast($this->weeklyCounts($recent, $now));

        return [
            'total' => $total,
            'barangays' => $byBarangay->take(6)->values(),
            'categories' => $byCategory->take(6)->values(),
            'rising' => $byBarangay->where('trend', 'rising')->pluck('name')->merge(
                $byCategory->where('trend', 'rising')->pluck('name')
            )->values(),
            'busiest' => $this->busiestTimes($reports),
            'recent_reports' => $recent->count(),
            'enough_data' => $recent->count() >= 10,
            'period' => $now->copy()->addDay()->format('M d') . ' to ' . $now->copy()->addDays(7)->format('M d, Y'),
        ];
    }

    /** @return Collection<int, array{name: string, expected: float, weeks: array, trend: string}> */
    private function forecastGroups(Collection $reports, callable $key, Carbon $now): Collection
    {
        return $reports->groupBy($key)
            ->map(fn (Collection $group, string $name) => ['name' => $name] + $this->forecast($this->weeklyCounts($group, $now)))
            ->sortByDesc('expected')
            ->values();
    }

    /** Reports in each of the last 4 weeks; index 0 is the most recent 7 days. */
    private function weeklyCounts(Collection $reports, Carbon $now): array
    {
        $weeks = [0, 0, 0, 0];
        foreach ($reports as $report) {
            $week = intdiv((int) floor($report->created_at->diffInDays($now, true)), 7);
            if ($week >= 0 && $week < 4) {
                $weeks[$week]++;
            }
        }

        return $weeks;
    }

    private function forecast(array $weeks): array
    {
        $expected = array_sum(array_map(fn ($count, $weight) => $count * $weight, $weeks, self::WEIGHTS)) / array_sum(self::WEIGHTS);
        $earlier = ($weeks[1] + $weeks[2] + $weeks[3]) / 3;

        $trend = 'steady';
        if ($weeks[0] >= 2 && $weeks[0] >= $earlier * 1.25) {
            $trend = 'rising';
        } elseif ($earlier >= 2 && $weeks[0] <= $earlier * 0.75) {
            $trend = 'falling';
        }

        return ['expected' => round($expected, 1), 'weeks' => $weeks, 'trend' => $trend];
    }

    private function busiestTimes(Collection $reports): ?array
    {
        if ($reports->count() < 5) {
            return null;
        }

        $day = $reports->countBy(fn ($r) => $r->created_at->format('l'))->sortDesc();
        // 3-hour windows: 0 = 12 AM-3 AM, 1 = 3 AM-6 AM, ...
        $window = $reports->countBy(fn ($r) => intdiv((int) $r->created_at->format('G'), 3))->sortDesc();
        $start = (int) $window->keys()->first() * 3;

        return [
            'day' => $day->keys()->first(),
            'day_share' => $day->first() / $reports->count(),
            'hours' => Carbon::createFromTime($start)->format('g A') . ' to ' . Carbon::createFromTime(($start + 3) % 24)->format('g A'),
            'hours_share' => $window->first() / $reports->count(),
        ];
    }
}
