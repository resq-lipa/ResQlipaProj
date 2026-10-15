{{-- Type / barangay (/ status) dropdowns for the report lists. Expects $filters (ReportListFilters) and $withStatus. --}}
@php
    $selectClass = 'min-w-0 flex-1 basis-40 rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm focus:border-[#6B0013] focus:outline-none focus:ring-4 focus:ring-red-100 sm:flex-none sm:basis-auto';
@endphp
<select name="category" aria-label="Type" class="{{ $selectClass }}">
    <option value="">All types</option>
    @foreach($filters->typeOptions as $option)
        <option value="{{ $option }}" @selected($filters->selected['category'] === $option)>{{ $option }}</option>
    @endforeach
</select>
<select name="barangay" aria-label="Barangay" class="{{ $selectClass }}">
    <option value="">All barangays</option>
    @foreach($filters->barangayOptions as $option)
        <option value="{{ $option }}" @selected($filters->selected['barangay'] === $option)>Barangay {{ $option }}</option>
    @endforeach
</select>
@if($withStatus ?? false)
    <select name="status" aria-label="Status" class="{{ $selectClass }}">
        <option value="">All statuses</option>
        @foreach(\App\Services\ReportStatusService::LABELS as $value => $label)
            <option value="{{ $value }}" @selected($filters->selected['status'] === $value)>{{ $label }}</option>
        @endforeach
    </select>
@endif
