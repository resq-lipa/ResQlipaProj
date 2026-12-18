{{-- ?v= makes browsers fetch the file again when it changes. --}}
{{-- Light grey shade over everything outside Lipa City, plus the city limit, for Leaflet maps. --}}
<script>
    window.shadeOutsideLipa = async function (map) {
        try {
            const res = await fetch(@json(asset('geo/lipa-city.geojson') . '?v=' . @filemtime(public_path('geo/lipa-city.geojson'))));
            if (!res.ok) return;
            const city = (await res.json()).features[0].geometry.coordinates[0].map(([lng, lat]) => [lat, lng]);
            // Its own pane: above the map tiles, below borders, routes and pins.
            map.createPane('outsideLipa').style.zIndex = 350;
            const options = { pane: 'outsideLipa', interactive: false };
            const far = [[12.5, 119.5], [12.5, 123], [15.5, 123], [15.5, 119.5]];
            L.polygon([far, city], { ...options, stroke: false, className: 'outside-lipa' }).addTo(map);
            L.polyline(city, { ...options, className: 'lipa-limit', smoothFactor: 0.5 }).addTo(map);
        } catch (e) {} // the map still works without the shade
    };
</script>
