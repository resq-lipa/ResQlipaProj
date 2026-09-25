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
</style>

<div class="relative -mx-8 -mb-8 h-[calc(100vh-4rem)] overflow-hidden">

    <div id="leafletMap" class="absolute inset-0 z-0"></div>

    <!-- Title + filters (top-left) -->
    <div class="pointer-events-none absolute left-6 right-6 top-6 z-10 lg:right-auto lg:w-80">
        <div class="pointer-events-auto">
            <div class="mb-3 p-1">
                <h1 class="mb-1 text-2xl font-extrabold text-slate-900" style="text-shadow: 0 1px 3px rgba(255,255,255,.9);">Interactive Map</h1>
                <p class="text-slate-500" style="text-shadow: 0 1px 3px rgba(255,255,255,.9);">Incident monitoring across Lipa City · <span class="font-bold text-emerald-600">● Live</span></p>
            </div>

            <div class="map-panel p-4">
                <div class="grid grid-cols-2 gap-2">
                    <select id="filterCategory" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">All categories</option></select>
                    <select id="filterStatus" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                        <option value="">All statuses</option>
                        <option value="active">Active (pending + reviewing)</option>
                        <option value="pending">Pending</option>
                        <option value="reviewing">Reviewing</option>
                        <option value="resolved">Resolved</option>
                        <option value="dismissed">Dismissed</option>
                    </select>
                    <select id="filterPeriod" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
                        <option value="">Any time</option>
                        <option value="1">Last 24 hours</option>
                        <option value="7">Last 7 days</option>
                        <option value="30">Last 30 days</option>
                    </select>
                    <select id="filterBarangay" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700"><option value="">All barangays</option></select>
                </div>

                <div id="mapStats" class="mt-3 grid grid-cols-3 gap-2 text-center"></div>
            </div>
        </div>
    </div>

    <!-- Incident list (top-right) -->
    <div class="pointer-events-none absolute bottom-36 right-6 top-6 z-10 hidden w-80 lg:flex lg:flex-col">
        <div class="map-panel pointer-events-auto flex min-h-0 flex-col p-4" style="max-height: 100%;">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-black text-slate-900">Mapped Incidents <span id="listCount" class="text-slate-400"></span></h2>
                <a href="/incidents" class="text-xs font-extrabold text-[#B42336] hover:text-[#6B0013]">View List</a>
            </div>
            <div id="incidentList" class="grid min-h-0 gap-2 overflow-y-auto pr-1"></div>
        </div>
    </div>

    <!-- Legend + layers (bottom-left) -->
    <div class="pointer-events-none absolute bottom-6 left-6 z-10 max-w-[calc(100%-3rem)] lg:max-w-md">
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
    const LIPA_BOUNDS = L.latLngBounds([13.8750, 121.0950], [14.0200, 121.2450]);
    const DATA_URL = @json(route('map.data'));
    const BOUNDARIES_URL = @json(asset('geo/lipa-barangays.geojson'));
    const VIEW_KEY = 'map-view';
    // Officials: their own barangay is outlined on the map.
    const OWN_BARANGAY = @json(app(\App\Services\ReportScope::class)->barangay());

    const CATEGORIES = [
        { key: 'fire', label: 'Fire', color: '#dc2626', icon: '🔥' },
        { key: 'medical', label: 'Medical', color: '#db2777', icon: '✚' },
        { key: 'accident', label: 'Accident', color: '#f59e0b', icon: '🚗' },
        { key: 'traffic', label: 'Traffic', color: '#ea580c', icon: '🚦' },
        { key: 'crime', label: 'Crime', color: '#7c3aed', icon: '🛡' },
        { key: 'flood', label: 'Flood / Disaster', color: '#0284c7', icon: '🌊' },
    ];
    const OTHER = { key: 'other', label: 'Other', color: '#475569', icon: '!' };
    const STATUS = {
        pending: { label: 'Pending', color: '#b45309', bg: '#fef3c7' },
        reviewing: { label: 'Reviewing', color: '#1d4ed8', bg: '#dbeafe' },
        resolved: { label: 'Resolved', color: '#15803d', bg: '#dcfce7' },
        dismissed: { label: 'Dismissed', color: '#475569', bg: '#e2e8f0' },
    };

    let incidents = @json($mapIncidents);
    let me = null;            // L.LatLng of the user's location
    let meMarker = null;
    let routeLine = null;
    let boundaries = null;
    let barangayCounts = {};

    const map = L.map('leafletMap', { zoomControl: false, maxBounds: LIPA_BOUNDS.pad(0.05), maxBoundsViscosity: 1.0, minZoom: 12, maxZoom: 18 });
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
            <div class="text-slate-500">${esc(i.location)}</div>
            <div class="mb-2 text-xs text-slate-400">${timeAgo(i.createdAt)}</div>
            <div class="flex gap-2">
                ${i.mine
                    ? `<a href="${i.url}" class="map-btn bg-[#6B0013] text-white" style="color:#fff">View report</a>`
                    : `<span class="text-xs font-bold text-slate-400">Handled by Barangay ${esc(i.barangay || '?')}</span>`}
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
                icon: L.divIcon({ className: '', html: `<div class="map-pin${closed ? ' is-closed' : ''}" style="background:${cat.color}">${cat.icon}</div>`, iconSize: [34, 34], iconAnchor: [17, 17], popupAnchor: [0, -16] }),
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
                <span class="map-pin" style="width:30px;height:30px;font-size:13px;background:${cat.color};border-width:2px">${cat.icon}</span>
                <span class="min-w-0">
                    <span class="flex items-center justify-between gap-2"><strong class="truncate text-sm text-slate-900">${esc(i.reportId)}</strong>${statusChip(i.status)}</span>
                    <span class="block truncate text-xs font-extrabold text-slate-500">${esc(i.category)}</span>
                    <span class="block truncate text-xs text-slate-400">${esc(i.location)} · ${timeAgo(i.createdAt)}</span>
                </span>
            </button>`;
        }).join('') : '<div class="rounded-xl bg-slate-50 py-8 text-center"><p class="font-extrabold text-slate-700">No incidents</p><p class="text-sm text-slate-500">Try changing the filters.</p></div>';

        $('incidentList').querySelectorAll('[data-id]').forEach((btn) => btn.addEventListener('click', () => focusIncident(parseInt(btn.dataset.id, 10))));
    }

    function renderStats(list, mapped) {
        const active = list.filter((i) => ['pending', 'reviewing'].includes(i.status)).length;
        const stat = (value, label, color) => `<div class="rounded-lg bg-slate-50 py-2"><div class="text-lg font-black" style="color:${color}">${value}</div><div class="text-[11px] font-bold text-slate-500">${label}</div></div>`;
        $('mapStats').innerHTML = stat(list.length, 'Shown', '#0f172a') + stat(active, 'Active', '#b45309') + stat(mapped, 'On map', '#15803d');
    }

    function renderLegend() {
        $('mapLegend').innerHTML = [...CATEGORIES, OTHER].map((c) =>
            `<span class="flex items-center gap-1.5 text-xs font-extrabold text-slate-600"><span class="map-pin" style="width:20px;height:20px;font-size:10px;border-width:2px;background:${c.color}">${c.icon}</span>${c.label}</span>`
        ).join('') + '<span class="flex items-center gap-1.5 text-xs font-bold text-slate-400">Faded = resolved / dismissed</span>';
    }

    function focusIncident(id) {
        const marker = markersById[id];
        if (!marker) { alert('This report has no map location.'); return; }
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
            $('routeTarget').textContent = `To ${target.reportId} · ${target.location}`;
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
