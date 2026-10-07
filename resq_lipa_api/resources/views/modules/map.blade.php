@extends('layouts.app')

@section('content')

<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>

<style>
    .map-pin { display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 9999px; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(15, 23, 42, .35); color: #fff; font-size: 15px; }
    .map-pin.is-closed { opacity: .55; }
    .map-me { width: 18px; height: 18px; border-radius: 9999px; background: #2563eb; border: 3px solid #fff; box-shadow: 0 0 0 6px rgba(37, 99, 235, .25); }
    .map-panel { border: 1px solid #f1f5f9; background: rgba(255, 255, 255, .96); box-shadow: 0 10px 25px -10px rgba(148, 163, 184, .6); backdrop-filter: blur(8px); border-radius: 1rem; }
    .map-chip { display: inline-flex; align-items: center; border-radius: 9999px; padding: 2px 8px; font-size: 11px; font-weight: 800; }
    .map-toggle { display: flex; align-items: center; gap: .5rem; font-size: 12px; font-weight: 800; color: #475569; cursor: pointer; }
    .map-btn { display: inline-flex; align-items: center; justify-content: center; gap: .35rem; border-radius: .5rem; padding: .45rem .7rem; font-size: 12px; font-weight: 800; }
    .leaflet-popup-content { margin: 12px 14px; min-width: 220px; }
    .map-filter { border-radius: .5rem; border: 1px solid #cbd5e1; background: #fff; padding: .4rem .6rem; font-size: 13px; color: #334155; }
    .map-stat { display: inline-flex; align-items: baseline; gap: .3rem; border-radius: .5rem; background: #f8fafc; padding: .3rem .6rem; font-size: 11px; font-weight: 700; color: #64748b; }
    .map-stat strong { font-size: 15px; font-weight: 900; }
</style>

<div class="relative -mx-4 -mb-4 h-[calc(100vh-4rem)] overflow-hidden lg:-mx-8 lg:-mb-8">

    <div id="leafletMap" class="absolute inset-0 z-0"></div>

    <!-- Top bar: title, filters, counts -->
    <div class="pointer-events-none absolute left-4 right-4 top-4 z-10">
        <div id="topBar" class="map-panel pointer-events-auto flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3">
            <div class="mr-1">
                <h1 class="text-lg font-extrabold leading-tight text-slate-900">Interactive Map</h1>
                <p class="text-xs text-slate-500">Lipa City · <span class="inline-flex items-center gap-1 font-bold text-emerald-600"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Live</span></p>
            </div>
            <!-- Phones: filters fold behind a button to keep the map visible. -->
            <button type="button" id="filterToggle" class="map-btn border border-slate-300 bg-white text-slate-700 lg:hidden" aria-expanded="false" aria-controls="mapFilters">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/></svg>
                Filters <span id="filterCount"></span>
            </button>
            <div id="mapFilters" class="flex w-full flex-wrap gap-2 max-lg:hidden lg:contents">
            <select id="filterCategory" class="map-filter w-40 max-lg:min-w-0 max-lg:flex-1 max-lg:basis-[45%]"><option value="">All categories</option></select>
            <select id="filterStatus" class="map-filter w-36 max-lg:min-w-0 max-lg:flex-1 max-lg:basis-[45%]">
                <option value="">All statuses</option>
                <option value="active">Active</option>
                <option value="pending">Pending</option>
                <option value="reviewing">Reviewing</option>
                <option value="resolved">Resolved</option>
                <option value="dismissed">Dismissed</option>
            </select>
            <select id="filterPeriod" class="map-filter w-36 max-lg:min-w-0 max-lg:flex-1 max-lg:basis-[45%]">
                <option value="">Any time</option>
                <option value="1">Last 24 hours</option>
                <option value="7">Last 7 days</option>
                <option value="30">Last 30 days</option>
            </select>
            <select id="filterBarangay" class="map-filter w-44 max-lg:min-w-0 max-lg:flex-1 max-lg:basis-[45%]"><option value="">All barangays</option></select>
            </div>
            <div id="mapStats" class="ml-auto flex flex-wrap items-center gap-2"></div>
        </div>
    </div>

    <!-- Mapped incidents (right), can be folded to its header -->
    <div id="listWrap" class="pointer-events-none absolute left-4 right-4 top-28 z-10 flex flex-col max-lg:max-h-[45%] lg:bottom-36 lg:left-auto lg:w-80">
        <div id="listPanel" class="map-panel pointer-events-auto flex min-h-0 flex-col p-4" style="max-height: 100%;">
            <div class="flex items-center justify-between gap-2">
                <button type="button" id="listToggle" class="flex min-w-0 items-center gap-2 text-left" aria-expanded="true" title="Fold or unfold the list">
                    <svg id="listChevron" class="h-4 w-4 shrink-0 text-slate-500 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    <h2 class="text-base font-black text-slate-900">Mapped Incidents <span id="listCount" class="text-slate-400"></span></h2>
                </button>
                <a href="/incidents" class="shrink-0 text-xs font-extrabold text-[#B42336] hover:text-[#6B0013]">View List</a>
            </div>
            <div id="incidentList" class="mt-3 grid min-h-0 gap-2 overflow-y-auto pr-1"></div>
        </div>
    </div>

    <!-- Legend + layers (bottom-left) -->
    <div class="pointer-events-none absolute bottom-4 left-4 right-16 z-10 lg:bottom-6 lg:left-6 lg:right-auto lg:max-w-md">
        <div id="routeCard" class="map-panel pointer-events-auto mb-3 hidden p-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Route from your location</p>
                    <p id="routeSummary" class="mt-1 text-lg font-extrabold text-slate-900"></p>
                    <p id="routeTarget" class="text-xs text-slate-500"></p>
                </div>
                <button type="button" id="routeClear" class="map-btn bg-slate-100 text-slate-600 hover:bg-slate-200">Clear</button>
            </div>
            <a id="routeExternal" target="_blank" rel="noopener" class="mt-2 inline-block text-xs font-extrabold text-[#B42336] hover:text-[#6B0013]">Open in Google Maps &rarr;</a>
        </div>

        <div class="map-panel pointer-events-auto p-4">
            <div id="mapLegend" class="mb-3 flex flex-wrap gap-x-3 gap-y-2"></div>
            <div class="flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-3">
                <label class="map-toggle"><input type="checkbox" id="layerCluster" checked> Group nearby</label>
                <label class="map-toggle"><input type="checkbox" id="layerHeat"> Heatmap</label>
                <label class="map-toggle" id="layerBoundariesWrap" style="display:none"><input type="checkbox" id="layerBoundaries" checked> Barangay boundaries</label>
            </div>
        </div>
    </div>

</div>

<script>
(function () {
    // The city's full extent (from the boundary file), so far corners such
    // as the tips of San Lucas or Talisay can be reached.
    const LIPA_BOUNDS = L.latLngBounds([13.8645, 121.0674], [14.0263, 121.2644]);
    const DATA_URL = @json(route('map.data'));
    const BOUNDARIES_URL = @json(asset('geo/lipa-barangays.geojson'));
    const VIEW_KEY = 'map-view';
    // Officials: their own barangay is outlined on the map.
    const OWN_BARANGAY = @json(app(\App\Services\ReportScope::class)->barangay());

    const CATEGORIES = [
        { key: 'fire', label: 'Fire', color: '#dc2626' },
        { key: 'medical', label: 'Medical', color: '#db2777' },
        { key: 'accident', label: 'Accident', color: '#f59e0b' },
        { key: 'traffic', label: 'Traffic', color: '#ea580c' },
        { key: 'crime', label: 'Crime', color: '#7c3aed' },
        { key: 'flood', label: 'Flood / Disaster', color: '#0284c7' },
    ];
    const OTHER = { key: 'other', label: 'Other', color: '#475569' };
    const STATUS = {
        pending: { label: 'Pending', color: '#b45309', bg: '#fef3c7' },
        reviewing: { label: 'Reviewing', color: '#1d4ed8', bg: '#dbeafe' },
        resolved: { label: 'Resolved', color: '#15803d', bg: '#dcfce7' },
        dismissed: { label: 'Dismissed', color: '#475569', bg: '#e2e8f0' },
    };

    // Lucide-style line icons (white on the colored pin).
    const ICONS = {
        fire: '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        medical: '<path d="M12 5v14"/><path d="M5 12h14"/>',
        accident: '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
        traffic: '<path d="M9.3 6.2a4.55 4.55 0 0 0 5.4 0"/><path d="M7.9 10.7c.9.8 2.4 1.3 4.1 1.3s3.2-.5 4.1-1.3"/><path d="M13.9 3.5a1.93 1.93 0 0 0-3.8-.1l-3 10c-.1.2-.1.4-.1.6 0 1.7 2.2 3 5 3s5-1.3 5-3c0-.2 0-.4-.1-.6Z"/><path d="m7.5 12.2-4.7 2.7c-.5.3-.8.7-.8 1.1s.3.8.8 1.1l7.6 4.5c.9.5 2.1.5 3 0l7.6-4.5c.7-.3 1-.7 1-1.1s-.3-.8-.8-1.1l-4.7-2.8"/>',
        crime: '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        flood: '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
        other: '<circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
    };
    const icon = (key, size) => `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">${ICONS[key] || ICONS.other}</svg>`;

    let incidents = @json($mapIncidents);
    let me = null;            // L.LatLng of the user's location
    let meMarker = null;
    let routeLine = null;
    let boundaries = null;
    let barangayCounts = {};

    const map = L.map('leafletMap', { zoomControl: false, maxBounds: LIPA_BOUNDS.pad(0.25), maxBoundsViscosity: 1.0, minZoom: 12, maxZoom: 18 });
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    const LocateControl = L.Control.extend({
        options: { position: 'bottomright' },
        onAdd() {
            const btn = L.DomUtil.create('button', 'leaflet-bar');
            btn.type = 'button';
            btn.id = 'locateBtn';
            btn.title = 'Show my location';
            btn.style.cssText = 'width:34px;height:34px;background:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#334155';
            btn.innerHTML = '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="8"/></svg>';
            L.DomEvent.disableClickPropagation(btn);
            return btn;
        },
    });
    new LocateControl().addTo(map);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors · Routes &copy; OSRM',
    }).addTo(map);

    // Keep the view across live-update reloads and filter changes.
    try {
        const saved = JSON.parse(sessionStorage.getItem(VIEW_KEY) || 'null');
        saved ? map.setView([saved.lat, saved.lng], saved.zoom) : map.fitBounds(LIPA_BOUNDS, { padding: [20, 20] });
    } catch (e) { map.fitBounds(LIPA_BOUNDS, { padding: [20, 20] }); }
    map.on('moveend', () => {
        const c = map.getCenter();
        try { sessionStorage.setItem(VIEW_KEY, JSON.stringify({ lat: c.lat, lng: c.lng, zoom: map.getZoom() })); } catch (e) {}
    });

    const clusterLayer = L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 45 });
    const plainLayer = L.layerGroup();
    let heatLayer = null;

    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function categoryOf(name) {
        const key = String(name || '').toLowerCase();
        if (key.includes('disaster')) return CATEGORIES[5];
        return CATEGORIES.find((c) => key.includes(c.key)) || OTHER;
    }

    function timeAgo(iso) {
        const diff = (Date.now() - new Date(iso).getTime()) / 1000;
        if (diff < 60) return 'just now';
        if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hr ago';
        return Math.floor(diff / 86400) + ' day' + (diff >= 172800 ? 's' : '') + ' ago';
    }

    function barangayLabel(i) {
        return i.barangay ? `Barangay ${esc(i.barangay)}` : 'Barangay not identified';
    }

    // "Sent to Barangay X" when the report was passed to the nearest barangay with an official.
    function handledElsewhere(i) {
        return i.handledBy && i.barangay && i.handledBy.toLowerCase() !== i.barangay.toLowerCase() ? i.handledBy : null;
    }

    function statusChip(status) {
        const s = STATUS[status] || STATUS.pending;
        return `<span class="map-chip" style="color:${s.color};background:${s.bg}">${s.label}</span>`;
    }

    // ── Filters ───────────────────────────────────────────────────────────
    function fillSelect(select, values) {
        const current = select.value;
        select.querySelectorAll('option:not(:first-child)').forEach((o) => o.remove());
        values.forEach((v) => select.add(new Option(v, v)));
        select.value = values.includes(current) ? current : '';
    }

    function refreshFilterOptions() {
        const unique = (arr) => [...new Set(arr.filter(Boolean))].sort((a, b) => a.localeCompare(b));
        fillSelect($('filterCategory'), unique(incidents.map((i) => i.category)));
        fillSelect($('filterBarangay'), unique(incidents.map((i) => i.barangay)));
    }

    function filtered() {
        const category = $('filterCategory').value;
        const status = $('filterStatus').value;
        const barangay = $('filterBarangay').value;
        const days = parseInt($('filterPeriod').value, 10);
        const since = days ? Date.now() - days * 86400000 : 0;

        return incidents.filter((i) =>
            (!category || i.category === category) &&
            (!barangay || i.barangay === barangay) &&
            (!status || (status === 'active' ? ['pending', 'reviewing'].includes(i.status) : i.status === status)) &&
            (!since || new Date(i.createdAt).getTime() >= since)
        );
    }

    // ── Markers, list, stats ──────────────────────────────────────────────
    const markersById = {};

    function popupHtml(i) {
        return `<div class="text-sm">
            <div class="mb-1 flex items-center justify-between gap-2"><strong>${esc(i.reportId)}</strong>${statusChip(i.status)}</div>
            <div class="font-bold" style="color:${categoryOf(i.category).color}">${esc(i.category)}</div>
            <div class="font-semibold text-slate-600">${barangayLabel(i)}</div>
            ${handledElsewhere(i) ? `<div class="text-xs text-slate-500">Sent to Barangay ${esc(handledElsewhere(i))}</div>` : ''}
            <div class="mb-2 text-xs text-slate-400">${timeAgo(i.createdAt)}</div>
            <div class="flex gap-2">
                ${i.mine
                    ? `<a href="${i.url}" class="map-btn bg-[#6B0013] text-white" style="color:#fff">View report</a>`
                    : `<span class="text-xs font-bold text-slate-400">Handled by Barangay ${esc(i.handledBy || '?')}</span>`}
                <button type="button" class="map-btn bg-slate-100 text-slate-700" onclick="window.routeTo(${i.id}, this)">Directions</button>
            </div>
        </div>`;
    }

    function render() {
        const list = filtered();
        const withCoords = list.filter((i) => i.lat && i.lng && LIPA_BOUNDS.contains([i.lat, i.lng]));

        clusterLayer.clearLayers();
        plainLayer.clearLayers();
        Object.keys(markersById).forEach((k) => delete markersById[k]);

        withCoords.forEach((i) => {
            const cat = categoryOf(i.category);
            const closed = ['resolved', 'dismissed'].includes(i.status);
            const marker = L.marker([i.lat, i.lng], {
                icon: L.divIcon({ className: '', html: `<div class="map-pin${closed ? ' is-closed' : ''}" style="background:${cat.color}">${icon(cat.key, 16)}</div>`, iconSize: [34, 34], iconAnchor: [17, 17], popupAnchor: [0, -16] }),
                title: `${i.reportId} · ${i.category}`,
            }).bindPopup(popupHtml(i));
            markersById[i.id] = marker;
            ($('layerCluster').checked ? clusterLayer : plainLayer).addLayer(marker);
        });

        if (heatLayer) map.removeLayer(heatLayer);
        heatLayer = L.heatLayer(withCoords.map((i) => [i.lat, i.lng, 0.8]), { radius: 28, blur: 22, maxZoom: 16 });
        if ($('layerHeat').checked) map.addLayer(heatLayer);

        renderList(list);
        renderStats(list, withCoords.length);
        barangayCounts = list.reduce((acc, i) => { if (i.barangay) acc[i.barangay.toLowerCase()] = (acc[i.barangay.toLowerCase()] || 0) + 1; return acc; }, {});
        if (boundaries) boundaries.setStyle(boundaryStyle);
    }

    function renderList(list) {
        $('listCount').textContent = `(${list.length})`;
        $('incidentList').innerHTML = list.length ? list.map((i) => {
            const cat = categoryOf(i.category);
            return `<button type="button" data-id="${i.id}" class="grid grid-cols-[auto_1fr] gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-left hover:border-slate-200 hover:bg-white">
                <span class="map-pin" style="width:30px;height:30px;background:${cat.color};border-width:2px">${icon(cat.key, 14)}</span>
                <span class="min-w-0">
                    <span class="flex items-center justify-between gap-2"><strong class="truncate text-sm text-slate-900">${esc(i.reportId)}</strong>${statusChip(i.status)}</span>
                    <span class="block truncate text-xs font-extrabold text-slate-500">${esc(i.category)}</span>
                    <span class="block truncate text-xs text-slate-400">${barangayLabel(i)} · ${timeAgo(i.createdAt)}</span>
                </span>
            </button>`;
        }).join('') : '<div class="rounded-xl bg-slate-50 py-8 text-center"><p class="font-extrabold text-slate-700">No incidents</p><p class="text-sm text-slate-500">Try changing the filters.</p></div>';

        $('incidentList').querySelectorAll('[data-id]').forEach((btn) => btn.addEventListener('click', () => focusIncident(parseInt(btn.dataset.id, 10))));
    }

    function renderStats(list, mapped) {
        const active = list.filter((i) => ['pending', 'reviewing'].includes(i.status)).length;
        const stat = (value, label, color) => `<span class="map-stat"><strong style="color:${color}">${value}</strong>${label}</span>`;
        $('mapStats').innerHTML = stat(list.length, 'Shown', '#0f172a') + stat(active, 'Active', '#b45309') + stat(mapped, 'On map', '#15803d');
    }

    function renderLegend() {
        $('mapLegend').innerHTML = [...CATEGORIES, OTHER].map((c) =>
            `<span class="flex items-center gap-1.5 text-xs font-extrabold text-slate-600"><span class="map-pin" style="width:20px;height:20px;border-width:2px;background:${c.color}">${icon(c.key, 10)}</span>${c.label}</span>`
        ).join('') + '<span class="flex items-center gap-1.5 text-xs font-bold text-slate-400">Faded = resolved / dismissed</span>';
    }

    function focusIncident(id) {
        const marker = markersById[id];
        if (!marker) { alert('This report has no map location.'); return; }
        // On phones the list covers the map, so fold it to show the incident.
        if (window.matchMedia('(max-width: 1023.98px)').matches) setListFolded(true);
        if ($('layerCluster').checked) {
            clusterLayer.zoomToShowLayer(marker, () => marker.openPopup());
        } else {
            map.setView(marker.getLatLng(), 17);
            marker.openPopup();
        }
    }

    // ── My location + routing ─────────────────────────────────────────────
    function locate() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) return reject(new Error('Your browser cannot share its location.'));
            navigator.geolocation.getCurrentPosition((pos) => {
                me = L.latLng(pos.coords.latitude, pos.coords.longitude);
                if (!meMarker) {
                    meMarker = L.marker(me, { icon: L.divIcon({ className: '', html: '<div class="map-me"></div>', iconSize: [18, 18], iconAnchor: [9, 9] }), zIndexOffset: 1000 })
                        .bindTooltip('You are here').addTo(map);
                } else {
                    meMarker.setLatLng(me);
                }
                resolve(me);
            }, () => reject(new Error('Location permission was denied. Allow location for this site in your browser settings.')), { enableHighAccuracy: true, timeout: 15000 });
        });
    }

    $('locateBtn').addEventListener('click', async () => {
        const done = window.setBusy ? window.setBusy($('locateBtn'), '') : null;
        if (done === false) return;
        try {
            const here = await locate();
            if (!LIPA_BOUNDS.contains(here)) alert('You appear to be outside Lipa City, so the map cannot center on you.');
            else map.setView(here, 16);
        } catch (e) { alert(e.message); } finally { if (done) done(); }
    });

    window.routeTo = async function (id, button) {
        const target = incidents.find((i) => i.id === id);
        if (!target) return;
        const done = window.setBusy ? window.setBusy(button, 'Getting route...') : null;
        if (done === false) return; // already working on it
        try {
            const from = me || await locate();
            const url = `https://router.project-osrm.org/route/v1/driving/${from.lng},${from.lat};${target.lng},${target.lat}?overview=full&geometries=geojson`;
            const res = await fetch(url);
            const data = await res.json();
            if (!data.routes || !data.routes.length) throw new Error('No road route was found to this location.');

            const route = data.routes[0];
            if (routeLine) map.removeLayer(routeLine);
            routeLine = L.geoJSON(route.geometry, { style: { color: '#B42336', weight: 6, opacity: 0.85 } }).addTo(map);
            map.fitBounds(routeLine.getBounds(), { padding: [60, 60] });
            map.closePopup();

            const km = (route.distance / 1000).toFixed(1);
            const min = Math.max(1, Math.round(route.duration / 60));
            $('routeSummary').textContent = `${km} km · about ${min} min by car`;
            $('routeTarget').textContent = `To ${target.reportId} · ${target.barangay ? 'Barangay ' + target.barangay : 'Lipa City'}`;
            $('routeExternal').href = `https://www.google.com/maps/dir/?api=1&origin=${from.lat},${from.lng}&destination=${target.lat},${target.lng}`;
            $('routeCard').classList.remove('hidden');
        } catch (e) {
            alert(e.message || 'Could not get directions right now.');
        } finally {
            if (done) done();
        }
    };

    $('routeClear').addEventListener('click', () => {
        if (routeLine) map.removeLayer(routeLine);
        routeLine = null;
        $('routeCard').classList.add('hidden');
    });

    // ── Barangay boundaries (optional file: public/geo/lipa-barangays.geojson)
    function boundaryStyle(feature) {
        const name = String(feature.properties.name || '').toLowerCase();
        const count = barangayCounts[name] || 0;
        const fill = count === 0 ? '#ffffff' : count < 3 ? '#fecaca' : count < 6 ? '#f87171' : '#b91c1c';
        const own = OWN_BARANGAY && name === OWN_BARANGAY.toLowerCase();
        return own
            ? { color: '#B42336', weight: 3.5, opacity: 1, dashArray: null, fillColor: count ? fill : '#B42336', fillOpacity: count ? 0.4 : 0.12 }
            : { color: '#6B0013', weight: 1.2, opacity: 0.7, fillColor: fill, fillOpacity: count ? 0.35 : 0.05 };
    }

    fetch(BOUNDARIES_URL).then((res) => (res.ok ? res.json() : null)).then((geojson) => {
        if (!geojson) return;
        boundaries = L.geoJSON(geojson, {
            style: boundaryStyle,
            onEachFeature: (feature, layer) => layer.bindTooltip(() => {
                const name = feature.properties.name || 'Barangay';
                const count = barangayCounts[String(name).toLowerCase()] || 0;
                return `<strong>${esc(name)}</strong><br>${count} report${count === 1 ? '' : 's'} shown`;
            }, { sticky: true }),
        });
        $('layerBoundariesWrap').style.display = '';
        if ($('layerBoundaries').checked) boundaries.addTo(map).bringToBack();
        // Officials start zoomed to their own barangay (unless they already
        // moved the map this session).
        if (OWN_BARANGAY && !sessionStorage.getItem(VIEW_KEY)) {
            boundaries.eachLayer((layer) => {
                if (String(layer.feature.properties.name).toLowerCase() === OWN_BARANGAY.toLowerCase()) {
                    map.fitBounds(layer.getBounds(), { padding: [40, 40] });
                }
            });
        }
    }).catch(() => {});

    // ── Layer toggles, filters, live updates ──────────────────────────────
    // Folding the list keeps just its header; the choice is remembered.
    const LIST_KEY = 'map-list-folded';
    function setListFolded(folded) {
        $('incidentList').classList.toggle('hidden', folded);
        $('incidentList').classList.toggle('grid', !folded);
        $('listChevron').style.transform = folded ? 'rotate(-90deg)' : '';
        $('listToggle').setAttribute('aria-expanded', String(!folded));
        try { localStorage.setItem(LIST_KEY, folded ? '1' : '0'); } catch (e) {}
    }
    // The top bar wraps to two rows on narrower screens; keep the list below it.
    new ResizeObserver(() => { $('listWrap').style.top = ($('topBar').offsetHeight + 28) + 'px'; }).observe($('topBar'));
    $('listToggle').addEventListener('click', () => setListFolded(!$('incidentList').classList.contains('hidden')));
    // Phones start with the list folded so the map stays visible.
    const narrow = window.matchMedia('(max-width: 1023.98px)').matches;
    try {
        const saved = localStorage.getItem(LIST_KEY);
        setListFolded(saved === null ? narrow : saved === '1');
    } catch (e) { setListFolded(narrow); }

    $('filterToggle').addEventListener('click', () => {
        const open = $('mapFilters').classList.toggle('max-lg:hidden') === false;
        $('filterToggle').setAttribute('aria-expanded', String(open));
    });
    function updateFilterCount() {
        const n = ['filterCategory', 'filterStatus', 'filterPeriod', 'filterBarangay'].filter((id) => $(id).value).length;
        $('filterCount').textContent = n ? `(${n})` : '';
    }
    ['filterCategory', 'filterStatus', 'filterPeriod', 'filterBarangay'].forEach((id) => $(id).addEventListener('change', updateFilterCount));

    $('layerCluster').addEventListener('change', () => {
        map.removeLayer($('layerCluster').checked ? plainLayer : clusterLayer);
        map.addLayer($('layerCluster').checked ? clusterLayer : plainLayer);
        render();
    });
    $('layerHeat').addEventListener('change', () => {
        $('layerHeat').checked ? map.addLayer(heatLayer) : map.removeLayer(heatLayer);
    });
    $('layerBoundaries').addEventListener('change', () => {
        if (!boundaries) return;
        $('layerBoundaries').checked ? boundaries.addTo(map).bringToBack() : map.removeLayer(boundaries);
    });
    ['filterCategory', 'filterStatus', 'filterBarangay', 'filterPeriod'].forEach((id) => $(id).addEventListener('change', () => { map.closePopup(); render(); }));

    // The layout's live-update poll calls this instead of reloading the page,
    // so the map keeps its zoom, open route and filters.
    window.onLiveUpdate = async function () {
        try {
            const res = await fetch(DATA_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            incidents = (await res.json()).incidents;
            refreshFilterOptions();
            render();
        } catch (e) {}
    };

    map.addLayer(clusterLayer);
    renderLegend();
    refreshFilterOptions();
    render();

    document.getElementById('sidebar-toggle')?.addEventListener('click', () => setTimeout(() => map.invalidateSize(), 350));
})();
</script>

@endsection
