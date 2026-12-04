@extends('layouts.app')

@section('title', 'Transit Map')

@push('page-css')
<style>
    .transit-map-shell { display: flex; gap: 0; height: calc(100vh - 132px); min-height: 480px; border-radius: 0.5rem; overflow: hidden; box-shadow: 0 0.125rem 0.5rem rgba(67, 89, 113, 0.12); }
    .tm-sidebar { width: 370px; min-width: 370px; background: #fff; display: flex; flex-direction: column; z-index: 500; border-right: 1px solid #e7e7e8; }
    .tm-sidebar-head { padding: 1rem 1rem 0.65rem; border-bottom: 1px solid #f0f0f1; }
    .tm-search { position: relative; }
    .tm-search input { width: 100%; border: 1px solid #e7e7e8; border-radius: 0.5rem; padding: 0.55rem 0.75rem 0.55rem 2.2rem; font-size: 0.9rem; background: #f8f9fa; }
    .tm-search input:focus { outline: none; border-color: #1d7cf2; background: #fff; }
    .tm-search i { position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #a1acb8; }
    .tm-filter-chips { display: flex; gap: 0.4rem; margin-top: 0.65rem; }
    .tm-chip { border: 1px solid #e7e7e8; background: #fff; color: #566a7f; font-size: 0.78rem; padding: 0.22rem 0.7rem; border-radius: 2rem; cursor: pointer; }
    .tm-chip.active { background: #1d7cf2; border-color: #1d7cf2; color: #fff; }
    .tm-route-list { flex: 1; overflow-y: auto; padding: 0.65rem 0.75rem; }
    .tm-card { display: flex; border: 1px solid #eceef1; border-radius: 0.6rem; margin-bottom: 0.6rem; overflow: hidden; cursor: pointer; transition: border-color 0.15s, box-shadow 0.15s; background: #fff; }
    .tm-card:hover { border-color: #1d7cf2; box-shadow: 0 2px 8px rgba(29, 124, 242, 0.12); }
    .tm-card-color { width: 5px; flex-shrink: 0; }
    .tm-card-body { padding: 0.6rem 0.75rem; flex: 1; min-width: 0; }
    .tm-card-title { font-weight: 600; font-size: 0.88rem; color: #384551; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tm-card-meta { display: flex; gap: 0.8rem; margin-top: 0.3rem; font-size: 0.76rem; color: #8592a3; flex-wrap: wrap; }
    .tm-card-meta span { display: inline-flex; align-items: center; gap: 0.25rem; }
    .tm-badge { font-size: 0.64rem; padding: 0.1rem 0.45rem; border-radius: 1rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
    .tm-badge-hitee { background: #e8f5e9; color: #2e7d32; }
    .tm-badge-community { background: #eef2ff; color: #4f46e5; }

    /* detail view */
    .tm-detail { display: none; flex-direction: column; flex: 1; min-height: 0; }
    .tm-detail-head { padding: 0.9rem 1rem 0.75rem; border-bottom: 1px solid #f0f0f1; }
    .tm-back { background: none; border: none; color: #1d7cf2; font-size: 0.84rem; padding: 0; margin-bottom: 0.5rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem; }
    .tm-detail-title { font-size: 1.02rem; font-weight: 700; color: #384551; line-height: 1.3; display: flex; align-items: center; gap: 0.5rem; }
    .tm-color-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
    .tm-dir-switch { display: flex; background: #f0f2f5; border-radius: 0.5rem; padding: 3px; margin-top: 0.7rem; }
    .tm-dir-btn { flex: 1; border: none; background: transparent; border-radius: 0.4rem; padding: 0.4rem 0.5rem; font-size: 0.78rem; font-weight: 600; color: #566a7f; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tm-dir-btn.active { background: #fff; color: #1d7cf2; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .tm-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem 0.75rem; margin-top: 0.75rem; }
    .tm-meta-item { font-size: 0.8rem; color: #566a7f; display: flex; align-items: center; gap: 0.4rem; }
    .tm-meta-item i { color: #a1acb8; font-size: 1rem; }
    .tm-meta-item strong { color: #384551; font-weight: 600; }
    .tm-stops-head { padding: 0.65rem 1rem 0.45rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #8592a3; border-top: 1px solid #f0f0f1; margin-top: 0.4rem; }
    .tm-timeline { flex: 1; overflow-y: auto; padding: 0.25rem 1rem 1rem; }
    .tm-stop { display: flex; align-items: flex-start; gap: 0.7rem; padding: 0.32rem 0; cursor: pointer; position: relative; }
    .tm-stop::before { content: ''; position: absolute; left: 6px; top: 0; bottom: 0; width: 2px; background: #e3e6ea; }
    .tm-stop:first-child::before { top: 50%; }
    .tm-stop:last-child::before { bottom: 50%; }
    .tm-stop-dot { width: 14px; height: 14px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 0 2px #c8cdd4; flex-shrink: 0; margin-top: 0.15rem; position: relative; z-index: 2; background: #c8cdd4; }
    .tm-stop:first-child .tm-stop-dot, .tm-stop:last-child .tm-stop-dot { background: #fff; width: 16px; height: 16px; }
    .tm-stop-name { font-size: 0.85rem; color: #4b5665; line-height: 1.35; padding-top: 0.1rem; }
    .tm-stop:hover .tm-stop-name { color: #1d7cf2; }
    .tm-stop-end-label { font-size: 0.66rem; color: #8592a3; display: block; text-transform: uppercase; letter-spacing: 0.04em; font-weight: 600; }

    #transitMap { flex: 1; min-width: 0; background: #e9ecef; }
    .tm-attrib { padding: 0.45rem 1rem; font-size: 0.68rem; color: #a1acb8; border-top: 1px solid #f0f0f1; background: #fafbfc; }

    .tm-bus-marker { background: #22c55e; border: 2.5px solid #fff; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 6px rgba(0,0,0,0.35); font-size: 14px; }
    .tm-bus-marker svg { width: 16px; height: 16px; fill: #fff; }
    .tm-pulse { animation: tmPulse 1.4s ease-out infinite; }
    @keyframes tmPulse { 0% { box-shadow: 0 0 0 0 rgba(29,124,242,0.5); } 70% { box-shadow: 0 0 0 12px rgba(29,124,242,0); } 100% { box-shadow: 0 0 0 0 rgba(29,124,242,0); } }

    .tm-loading { display: flex; align-items: center; justify-content: center; height: 100%; color: #8592a3; font-size: 0.9rem; flex-direction: column; gap: 0.7rem; }
    .tm-empty { text-align: center; color: #a1acb8; font-size: 0.85rem; padding: 2rem 1rem; }

    @media (max-width: 767px) {
        .transit-map-shell { flex-direction: column-reverse; height: calc(100vh - 120px); }
        .tm-sidebar { width: 100%; min-width: 100%; max-height: 46%; border-right: none; border-top: 1px solid #e7e7e8; }
    }
</style>
@endpush

@section('content')
<div class="transit-map-shell">
    <div class="tm-sidebar">
        <div class="tm-sidebar-head">
            <div class="tm-search">
                <i class="bx bx-search"></i>
                <input type="text" id="tmSearch" placeholder="Search routes or stops…" autocomplete="off">
            </div>
            <div class="tm-filter-chips" id="tmFilters">
                <button class="tm-chip active" data-filter="all">All routes</button>
                <button class="tm-chip" data-filter="hitee">Hitee</button>
                <button class="tm-chip" data-filter="community">Community</button>
            </div>
        </div>

        <div class="tm-route-list" id="tmListView">
            <div class="tm-loading">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <div>Loading transit network…</div>
            </div>
        </div>

        <div class="tm-detail" id="tmDetailView">
            <div class="tm-detail-head">
                <button class="tm-back" id="tmBack"><i class="bx bx-arrow-back"></i> All routes</button>
                <div class="tm-detail-title"><span class="tm-color-dot" id="tmDetailDot"></span><span id="tmDetailName"></span></div>
                <div class="tm-dir-switch" id="tmDirSwitch" style="display:none"></div>
                <div class="tm-meta-grid" id="tmMetaGrid"></div>
            </div>
            <div class="tm-stops-head">Stops</div>
            <div class="tm-timeline" id="tmTimeline"></div>
        </div>

        <div class="tm-attrib">Stop &amp; route data: Hitee + GaadiGuide community · Map © OpenStreetMap contributors © CARTO</div>
    </div>
    <div id="transitMap"></div>
</div>
@endsection

@push('page-js')
<script>
(function () {
    const map = L.map('transitMap', { zoomControl: true, preferCanvas: true }).setView([27.692, 85.324], 12);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/">CARTO</a>',
        subdomains: 'abcd', maxZoom: 20,
    }).addTo(map);
    map.zoomControl.setPosition('topright');

    const canvasRenderer = L.canvas({ padding: 0.4 });
    const state = {
        data: null, filter: 'all', search: '',
        stopsLayer: L.layerGroup().addTo(map),
        routeLayer: null, routeStopLayer: null,
        busLayer: L.layerGroup().addTo(map),
        busMarkers: {}, activeRoute: null, activeDirection: 0,
        highlightMarker: null,
    };

    const COMMUNITY_STOP_STYLE = { radius: 5, weight: 1.5, color: '#ffffff', fillColor: '#3b82f6', fillOpacity: 0.95 };
    const OWN_STOP_STYLE = { radius: 5, weight: 1.5, color: '#ffffff', fillColor: '#16a34a', fillOpacity: 0.95 };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function formatMeta(route) {
        const bits = [];
        if (route.duration_mins) bits.push(`<span><i class="bx bx-time-five"></i>${Math.floor(route.duration_mins / 60) ? Math.floor(route.duration_mins / 60) + 'h ' : ''}${route.duration_mins % 60 ? (route.duration_mins % 60) + 'm' : ''}</span>`);
        if (route.distance_meters) bits.push(`<span><i class="bx bx-trip"></i>${(route.distance_meters / 1000).toFixed(1)} km</span>`);
        bits.push(`<span><i class="bx bx-stop-circle"></i>${route.stop_count} stops</span>`);
        return bits.join('');
    }

    function renderList() {
        const container = document.getElementById('tmListView');
        const query = state.search.trim().toLowerCase();
        const routes = state.data.routes.filter(route => {
            if (state.filter !== 'all' && route.source !== state.filter) return false;
            if (query && !route.name.toLowerCase().includes(query) && !(route.operator || '').toLowerCase().includes(query)) return false;
            return true;
        });

        if (!routes.length) {
            container.innerHTML = '<div class="tm-empty">No routes match your search.</div>';
            return;
        }

        container.innerHTML = routes.map((route) => {
            const badge = route.source === 'hitee' ? '<span class="tm-badge tm-badge-hitee">Hitee</span>' : '<span class="tm-badge tm-badge-community">Community</span>';
            return `<div class="tm-card" data-route-id="${escapeHtml(route.id)}">
                <div class="tm-card-color" style="background:#${escapeHtml(route.color)}"></div>
                <div class="tm-card-body">
                    <div class="tm-card-title">${escapeHtml(route.name)}</div>
                    <div class="tm-card-meta">${formatMeta(route)}</div>
                    <div class="tm-card-meta">${badge}${route.operator && route.source !== 'hitee' ? `<span>${escapeHtml(route.operator)}</span>` : ''}</div>
                </div>
            </div>`;
        }).join('');

        container.querySelectorAll('.tm-card').forEach(card => {
            card.addEventListener('click', () => openRoute(card.dataset.routeId));
        });
    }

    function plotStops(dimmed = false) {
        state.stopsLayer.clearLayers();
        if (!state.data) return;
        state.data.stops.forEach(stop => {
            const base = stop.source === 'hitee' ? OWN_STOP_STYLE : COMMUNITY_STOP_STYLE;
            const style = dimmed
                ? Object.assign({}, base, { fillOpacity: 0.16, opacity: 0.2, radius: 4 })
                : base;
            const marker = L.circleMarker([stop.latitude, stop.longitude], Object.assign({ renderer: canvasRenderer }, style));
            marker.bindTooltip(escapeHtml(stop.name), { direction: 'top', offset: [0, -6] });
            marker.addTo(state.stopsLayer);
        });
    }

    function setBusyDetail() {
        document.getElementById('tmDetailName').textContent = 'Loading…';
        document.getElementById('tmTimeline').innerHTML = '<div class="tm-loading" style="height:180px"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
    }

    async function openRoute(routeId) {
        const [type, rawId] = routeId.split('-', 2);
        document.getElementById('tmListView').style.display = 'none';
        document.querySelector('.tm-sidebar-head').style.display = 'none';
        document.getElementById('tmDetailView').style.display = 'flex';
        setBusyDetail();
        plotStops(true);

        try {
            const response = await fetch(`{{ url('/transit-map/route') }}/${type}/${encodeURIComponent(rawId)}`, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) throw new Error('failed');
            const detail = await response.json();
            state.activeRoute = detail;
            state.activeDirection = (detail.directions[0] && detail.directions[0].direction_code) || 0;
            renderDetail();
        } catch (error) {
            closeRoute();
        }
    }

    function closeRoute() {
        document.getElementById('tmListView').style.display = '';
        document.querySelector('.tm-sidebar-head').style.display = '';
        document.getElementById('tmDetailView').style.display = 'none';
        state.activeRoute = null;
        clearRouteLayers();
        plotStops(false);
    }

    function clearRouteLayers() {
        if (state.routeLayer) { map.removeLayer(state.routeLayer); state.routeLayer = null; }
        if (state.routeStopLayer) { map.removeLayer(state.routeStopLayer); state.routeStopLayer = null; }
        if (state.highlightMarker) { map.removeLayer(state.highlightMarker); state.highlightMarker = null; }
    }

    function directionStops(directionCode) {
        const stops = (state.activeRoute.stops || []).slice().sort((a, b) => a.order - b.order);
        const filtered = stops.filter(stop => !Array.isArray(stop.preview_direction) || stop.preview_direction.length === 0 || stop.preview_direction.includes(directionCode));
        return filtered.length ? filtered : stops;
    }

    function renderDetail() {
        const route = state.activeRoute;
        const color = '#' + (route.color || '6060FF');
        const direction = route.directions.find(d => d.direction_code === state.activeDirection) || route.directions[0];

        document.getElementById('tmDetailName').textContent = route.name;
        document.getElementById('tmDetailDot').style.background = color;

        // direction switcher — only when the route really has two directions
        const switcher = document.getElementById('tmDirSwitch');
        if (route.directions.length > 1) {
            switcher.style.display = 'flex';
            switcher.innerHTML = route.directions.map((d) => {
                const stops = directionStopsFor(route, d.direction_code);
                const first = stops[0] ? stops[0].name : 'Origin';
                const last = stops[stops.length - 1] ? stops[stops.length - 1].name : 'Destination';
                return `<button class="tm-dir-btn ${d.direction_code === state.activeDirection ? 'active' : ''}" data-dir="${d.direction_code}" title="${escapeHtml(first)} → ${escapeHtml(last)}">${escapeHtml(first)} → ${escapeHtml(last)}</button>`;
            }).join('');
            switcher.querySelectorAll('.tm-dir-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    state.activeDirection = parseInt(btn.dataset.dir, 10);
                    renderDetail();
                });
            });
        } else {
            switcher.style.display = 'none';
            switcher.innerHTML = '';
        }

        const meta = [];
        if (route.duration_mins) meta.push(`<div class="tm-meta-item"><i class="bx bx-time-five"></i>Duration <strong>${route.duration_mins} min</strong></div>`);
        if (route.distance_meters) meta.push(`<div class="tm-meta-item"><i class="bx bx-trip"></i>Distance <strong>${(route.distance_meters / 1000).toFixed(1)} km</strong></div>`);
        if (route.operator) meta.push(`<div class="tm-meta-item"><i class="bx bx-buildings"></i>Operator <strong>${escapeHtml(route.operator)}</strong></div>`);
        if (route.mode) meta.push(`<div class="tm-meta-item"><i class="bx bx-bus"></i>Mode <strong>${escapeHtml(route.mode)}</strong></div>`);
        document.getElementById('tmMetaGrid').innerHTML = meta.join('');

        const stops = directionStops(state.activeDirection);
        const timeline = document.getElementById('tmTimeline');
        timeline.innerHTML = stops.map((stop, index) => {
            const endLabel = index === 0 ? '<span class="tm-stop-end-label">Origin</span>' : (index === stops.length - 1 ? '<span class="tm-stop-end-label">Destination</span>' : '');
            return `<div class="tm-stop" data-lat="${stop.latitude}" data-lng="${stop.longitude}">
                <div class="tm-stop-dot" style="box-shadow:0 0 0 2px ${color};${index === 0 || index === stops.length - 1 ? 'background:' + color : ''}"></div>
                <div class="tm-stop-name">${endLabel}${escapeHtml(stop.name)}</div>
            </div>`;
        }).join('');
        timeline.querySelectorAll('.tm-stop').forEach(row => {
            row.addEventListener('click', () => {
                const lat = parseFloat(row.dataset.lat), lng = parseFloat(row.dataset.lng);
                map.flyTo([lat, lng], Math.max(map.getZoom(), 16), { duration: 0.6 });
                pulse(lat, lng, color);
            });
        });

        plotRoute(direction, stops, color);
    }

    function directionStopsFor(route, directionCode) {
        const stops = (route.stops || []).slice().sort((a, b) => a.order - b.order);
        const filtered = stops.filter(stop => !Array.isArray(stop.preview_direction) || stop.preview_direction.length === 0 || stop.preview_direction.includes(directionCode));
        return filtered.length ? filtered : stops;
    }

    function pulse(lat, lng, color) {
        if (state.highlightMarker) map.removeLayer(state.highlightMarker);
        state.highlightMarker = L.circleMarker([lat, lng], { radius: 12, weight: 3, color: color, fill: false, className: 'tm-pulse' }).addTo(map);
        setTimeout(() => { if (state.highlightMarker) { map.removeLayer(state.highlightMarker); state.highlightMarker = null; } }, 2600);
    }

    function plotRoute(direction, stops, color) {
        clearRouteLayers();
        state.routeLayer = L.layerGroup().addTo(map);
        state.routeStopLayer = L.layerGroup().addTo(map);

        const latLngs = (direction.geometry || []).map(coord => [coord[1], coord[0]]);
        if (latLngs.length >= 2) {
            // white casing underneath keeps the colored line readable on the basemap
            L.polyline(latLngs, { color: '#ffffff', weight: 8, opacity: 0.85, lineJoin: 'round', lineCap: 'round' }).addTo(state.routeLayer);
            L.polyline(latLngs, { color: color, weight: 4.5, opacity: 1, lineJoin: 'round', lineCap: 'round' }).addTo(state.routeLayer);
        }

        const bounds = [];
        stops.forEach((stop, index) => {
            const isEnd = index === 0 || index === stops.length - 1;
            L.circleMarker([stop.latitude, stop.longitude], {
                radius: isEnd ? 8 : 5.5,
                weight: 2.5,
                color: '#ffffff',
                fillColor: color,
                fillOpacity: isEnd ? 1 : 0.92,
            }).bindTooltip(escapeHtml(stop.name), { direction: 'top', offset: [0, -8] }).addTo(state.routeStopLayer);
            bounds.push([stop.latitude, stop.longitude]);
        });
        latLngs.forEach(ll => bounds.push(ll));
        if (bounds.length) map.flyToBounds(L.latLngBounds(bounds).pad(0.08), { duration: 0.7 });
    }

    // live buses — Hitee's own fleet, refreshed continuously
    const BUS_ICON = '<svg viewBox="0 0 24 24"><path d="M4 16c0 .88.39 1.67 1 2.22V20c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h8v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1.78c.61-.55 1-1.34 1-2.22V6c0-3.5-3.58-4-8-4s-8 .5-8 4v10zm3.5 1c-.83 0-1.5-.67-1.5-1.5S6.67 14 7.5 14s1.5.67 1.5 1.5S8.33 17 7.5 17zm9 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm1.5-6H6V6h12v5z"/></svg>';

    async function refreshBuses() {
        try {
            const response = await fetch(`{{ url('/transit-map/buses') }}`, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) return;
            const payload = await response.json();
            const seen = new Set();
            (payload.buses || []).forEach(bus => {
                seen.add(bus.id);
                const popup = `<strong>${escapeHtml(bus.name)}</strong>${bus.bus_number ? '<br>' + escapeHtml(bus.bus_number) : ''}`;
                if (state.busMarkers[bus.id]) {
                    state.busMarkers[bus.id].setLatLng([bus.latitude, bus.longitude]).setPopupContent(popup);
                } else {
                    const marker = L.marker([bus.latitude, bus.longitude], {
                        icon: L.divIcon({ className: '', html: `<div class="tm-bus-marker">${BUS_ICON}</div>`, iconSize: [30, 30], iconAnchor: [15, 15] }),
                        zIndexOffset: 900,
                    }).bindPopup(popup).addTo(state.busLayer);
                    state.busMarkers[bus.id] = marker;
                }
            });
            Object.keys(state.busMarkers).forEach(id => {
                if (!seen.has(parseInt(id, 10))) {
                    state.busLayer.removeLayer(state.busMarkers[id]);
                    delete state.busMarkers[id];
                }
            });
        } catch (error) { /* keep the layer quiet on network issues */ }
    }

    async function boot() {
        try {
            const response = await fetch(`{{ url('/transit-map/data') }}`, { headers: { 'Accept': 'application/json' } });
            state.data = await response.json();
            plotStops(false);
            renderList();
        } catch (error) {
            document.getElementById('tmListView').innerHTML = '<div class="tm-empty">Could not load the transit network. Please refresh.</div>';
        }
        refreshBuses();
        setInterval(refreshBuses, 15000);
    }

    document.getElementById('tmSearch').addEventListener('input', event => {
        state.search = event.target.value;
        renderList();
    });
    document.getElementById('tmFilters').querySelectorAll('.tm-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.getElementById('tmFilters').querySelectorAll('.tm-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            state.filter = chip.dataset.filter;
            renderList();
        });
    });
    document.getElementById('tmBack').addEventListener('click', closeRoute);

    boot();
})();
</script>
@endpush
