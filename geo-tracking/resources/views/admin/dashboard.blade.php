@extends('layouts.app')

@section('title', 'Fleet Movement Admin Console — GeoTrack Cargo Fleet')

@section('content')
<div class="mx-auto max-w-[1440px] px-4 py-5 sm:px-6">
    <!-- Top Fleet KPI Bar -->
    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Live Vehicles</div>
            <div class="mt-0.5 text-2xl font-extrabold text-emerald-600" id="stat-live">0</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Paused</div>
            <div class="mt-0.5 text-2xl font-extrabold text-amber-600" id="stat-paused">0</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Finished Trips</div>
            <div class="mt-0.5 text-2xl font-extrabold text-slate-900" id="stat-finished">0</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Fleet Distance</div>
            <div class="mt-0.5 text-2xl font-extrabold text-slate-900" id="stat-distance">0 km</div>
        </div>
        <div class="col-span-2 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm sm:col-span-1">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Dash-Cam Frames</div>
            <div class="mt-0.5 text-2xl font-extrabold text-slate-900" id="stat-pings">0</div>
        </div>
    </div>

    <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-[300px_1fr] xl:grid-cols-[330px_1fr_370px]">
        <!-- Left Pane: Fleet Vehicle Roster -->
        <section class="flex min-h-[580px] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5">
                <h1 class="text-sm font-bold text-slate-900">Cargo Fleet Units</h1>
                <span id="poll-indicator" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-emerald-800">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-current"></span> Live 3s
                </span>
            </div>

            <div class="border-b border-slate-200 bg-slate-50 p-3">
                <input type="text" id="fleet-search" placeholder="Search vehicle, driver, or cargo..."
                       class="mb-2.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                <div class="grid grid-cols-4 gap-1.5">
                    <button type="button" class="tab-btn cursor-pointer rounded-lg border border-slate-900 bg-slate-900 px-1 py-1.5 text-xs font-semibold text-white transition" data-status="">All</button>
                    <button type="button" class="tab-btn cursor-pointer rounded-lg border border-slate-200 bg-white px-1 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-status="live">Live</button>
                    <button type="button" class="tab-btn cursor-pointer rounded-lg border border-slate-200 bg-white px-1 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-status="paused">Paused</button>
                    <button type="button" class="tab-btn cursor-pointer rounded-lg border border-slate-200 bg-white px-1 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-status="finished">Done</button>
                </div>
            </div>

            <div id="fleet-list" class="max-h-[510px] flex-1 overflow-y-auto">
                <div class="p-4 text-sm text-slate-500">Loading fleet telemetry...</div>
            </div>
        </section>

        <!-- Center Pane: Live Fleet Map -->
        <section class="flex min-h-[580px] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Live Fleet Movement Map</h2>
                    <p id="map-subtitle" class="text-xs text-slate-500">Click any vehicle to inspect route &amp; dash-cam stream</p>
                </div>
                <div class="flex items-center gap-2">
                    <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                        <input type="checkbox" id="follow-selected" checked class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                        Follow
                    </label>
                    <button type="button" id="btn-fit-all" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Fit Fleet
                    </button>
                    <button type="button" id="btn-toggle-poll" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Pause Poll
                    </button>
                </div>
            </div>
            <div id="admin-fleet-map" class="min-h-[420px] flex-1 lg:min-h-[560px]"></div>
        </section>

        <!-- Right Pane: Selected Unit Dash-Cam & Route Replay -->
        <section class="flex min-h-[480px] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2 xl:col-span-1 xl:min-h-[580px]">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5">
                <h2 class="text-sm font-bold text-slate-900" id="inspector-title">Unit Inspector</h2>
                <span id="inspector-status" class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-blue-800">
                    None Selected
                </span>
            </div>

            <div id="inspector-empty" class="px-5 py-8 text-center text-sm text-slate-500">
                Select a cargo vehicle from the fleet list or map to view its live dash-cam snapshot, speed, route polyline, and frame timeline.
            </div>

            <div id="inspector-body" class="hidden max-h-[575px] overflow-y-auto p-4">
                <div class="relative mb-3 aspect-video overflow-hidden rounded-xl border border-slate-800 bg-slate-950">
                    <img id="inspector-img" alt="Dash-cam feed" src="" class="block h-full w-full object-cover">
                    <div class="absolute inset-x-2 bottom-2 flex justify-between rounded-md bg-slate-900/80 px-2.5 py-1 text-[11px] text-slate-100">
                        <span id="inspector-img-time">--</span>
                        <span id="inspector-img-coords">--</span>
                    </div>
                </div>

                <div class="mb-3 grid grid-cols-2 gap-2">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2">
                        <small class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Driver</small>
                        <span id="detail-driver" class="text-xs font-bold text-slate-900">--</span>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2">
                        <small class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Interval</small>
                        <span id="detail-interval" class="text-xs font-bold text-slate-900">--</span>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2">
                        <small class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Distance</small>
                        <span id="detail-distance" class="text-xs font-bold text-slate-900">--</span>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2">
                        <small class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Speed</small>
                        <span id="detail-speed" class="text-xs font-bold text-slate-900">--</span>
                    </div>
                    <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2">
                        <small class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Cargo / Manifest</small>
                        <span id="detail-cargo" class="text-xs font-semibold text-slate-800">--</span>
                    </div>
                </div>

                <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <div class="mb-1.5 flex items-center justify-between">
                        <strong class="text-xs font-bold text-slate-800">Route &amp; Dash-Cam Replay</strong>
                        <button type="button" id="btn-replay" class="cursor-pointer rounded-md bg-blue-600 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-blue-700">
                            Play Route
                        </button>
                    </div>
                    <input type="range" id="replay-slider" min="0" max="0" value="0" class="w-full accent-blue-600">
                    <div id="replay-label" class="mt-0.5 text-[11px] text-slate-500">Point 0 of 0</div>
                </div>

                <div>
                    <strong class="text-xs font-bold text-slate-700">Recent Dash-Cam Frames</strong>
                    <div id="frame-filmstrip" class="mt-2 grid grid-cols-3 gap-1.5"></div>
                </div>

                <div class="mt-3.5 flex flex-wrap gap-2">
                    <button type="button" id="btn-admin-call-driver" class="flex-1 cursor-pointer rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-700">
                        Call Driver
                    </button>
                    <button type="button" id="btn-admin-finish" class="flex-1 cursor-pointer rounded-lg bg-amber-400 px-3 py-2 text-xs font-semibold text-slate-900 transition hover:bg-amber-500 hover:text-white disabled:cursor-not-allowed disabled:opacity-50">
                        Mark Finished
                    </button>
                    <button type="button" id="btn-admin-delete" class="flex-1 cursor-pointer rounded-lg bg-rose-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-600">
                        Delete Trip
                    </button>
                </div>
            </div>
        </section>
    </div>

    <!-- Floating Peer-Calling Pop-Up Launcher -->
    <button type="button" id="btn-open-peer-popup"
            class="fixed right-5 bottom-5 z-[1100] flex cursor-pointer items-center gap-2.5 rounded-full border border-slate-700 bg-slate-900 px-4 py-3 text-xs font-bold text-white shadow-xl transition hover:bg-slate-800">
        <span id="admin-peer-fab-dot" class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
        <span id="admin-peer-fab-label">Fleet Dispatch Call</span>
        <span id="admin-peer-fab-count" class="rounded-full bg-white/15 px-2 py-0.5 text-[11px] font-semibold text-slate-100">0 online</span>
    </button>

    <!-- Admin Dispatch Communications Pop-Up Modal -->
    <div id="admin-peer-modal" class="fixed inset-0 z-[1150] hidden items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true" aria-labelledby="admin-peer-modal-title">
        <div class="relative w-full max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-900 px-5 py-3 text-white">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                    <h2 id="admin-peer-modal-title" class="text-sm font-bold">Fleet Dispatch Communications Pop-Up</h2>
                </div>
                <button type="button" id="btn-close-peer-popup" aria-label="Minimize call popup"
                        class="cursor-pointer rounded-lg border border-white/20 bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-100 transition hover:bg-white/20">
                    Minimize ✕
                </button>
            </div>
            <div class="max-h-[82vh] overflow-y-auto p-4">
                @include('partials.peer-call-widget', [
                    'widgetId' => 'admin-peer-widget',
                    'heading' => 'Talk with Fleet Drivers',
                    'showAdminList' => true,
                ])
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('vendor/simple-peer/simplepeer.min.js') }}"></script>
<script src="{{ asset('js/fleet-peer-call.js') }}"></script>
<script>
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const NO_IMG_SVG = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='640' height='360'%3E%3Crect width='100%25' height='100%25' fill='%230f172a'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%2394a3b8' font-family='sans-serif' font-size='20'%3ENo Dash-Cam Frame Recorded%3C/text%3E%3C/svg%3E";

    const BADGE_CLASSES = {
        live: 'inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-emerald-800',
        paused: 'inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-amber-800',
        finished: 'inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-700'
    };

    const TAB_BASE = 'tab-btn cursor-pointer rounded-lg border px-1 py-1.5 text-xs font-semibold transition ';
    const TAB_ACTIVE = TAB_BASE + 'border-slate-900 bg-slate-900 text-white';
    const TAB_INACTIVE = TAB_BASE + 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100';

    const state = {
        trips: [],
        selectedTripId: null,
        selectedTrip: null,
        selectedPings: [],
        statusFilter: '',
        searchTerm: '',
        polling: true,
        pollTimer: null,
        replayTimer: null,
        replayIndex: 0,
        map: null,
        vehicleMarkers: {},
        routePolyline: null,
        startMarker: null,
        replayMarker: null,
        initialFitDone: false
    };

    const el = {
        statLive: document.getElementById('stat-live'),
        statPaused: document.getElementById('stat-paused'),
        statFinished: document.getElementById('stat-finished'),
        statDistance: document.getElementById('stat-distance'),
        statPings: document.getElementById('stat-pings'),
        pollIndicator: document.getElementById('poll-indicator'),
        searchInput: document.getElementById('fleet-search'),
        tabButtons: document.querySelectorAll('.tab-btn[data-status]'),
        fleetList: document.getElementById('fleet-list'),
        mapSubtitle: document.getElementById('map-subtitle'),
        followSelected: document.getElementById('follow-selected'),
        btnFitAll: document.getElementById('btn-fit-all'),
        btnTogglePoll: document.getElementById('btn-toggle-poll'),
        inspectorTitle: document.getElementById('inspector-title'),
        inspectorStatus: document.getElementById('inspector-status'),
        inspectorEmpty: document.getElementById('inspector-empty'),
        inspectorBody: document.getElementById('inspector-body'),
        inspectorImg: document.getElementById('inspector-img'),
        inspectorImgTime: document.getElementById('inspector-img-time'),
        inspectorImgCoords: document.getElementById('inspector-img-coords'),
        detailDriver: document.getElementById('detail-driver'),
        detailInterval: document.getElementById('detail-interval'),
        detailDistance: document.getElementById('detail-distance'),
        detailSpeed: document.getElementById('detail-speed'),
        detailCargo: document.getElementById('detail-cargo'),
        btnReplay: document.getElementById('btn-replay'),
        replaySlider: document.getElementById('replay-slider'),
        replayLabel: document.getElementById('replay-label'),
        frameFilmstrip: document.getElementById('frame-filmstrip'),
        btnCallDriver: document.getElementById('btn-admin-call-driver'),
        btnFinish: document.getElementById('btn-admin-finish'),
        btnDelete: document.getElementById('btn-admin-delete'),
        peerModal: document.getElementById('admin-peer-modal'),
        btnOpenPeerPopup: document.getElementById('btn-open-peer-popup'),
        btnClosePeerPopup: document.getElementById('btn-close-peer-popup'),
        peerFabLabel: document.getElementById('admin-peer-fab-label'),
        peerFabCount: document.getElementById('admin-peer-fab-count'),
        peerFabDot: document.getElementById('admin-peer-fab-dot')
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function formatDistance(meters) {
        if (meters >= 1000) return (meters / 1000).toFixed(2) + ' km';
        return Math.round(meters || 0) + ' m';
    }

    function statusBadgeClass(status) {
        return BADGE_CLASSES[status] || BADGE_CLASSES.finished;
    }

    function initMap() {
        state.map = L.map('admin-fleet-map').setView([40.7128, -74.0060], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(state.map);
        L.control.scale({ imperial: true, metric: true }).addTo(state.map);
        state.routePolyline = L.polyline([], { color: '#2563eb', weight: 4 }).addTo(state.map);
    }

    function buildTruckIcon(trip, isSelected) {
        const bgClass = trip.status === 'live' ? 'bg-emerald-500' : (trip.status === 'paused' ? 'bg-amber-500' : 'bg-slate-500');
        const ringClass = isSelected ? 'ring-4 ring-blue-500/45' : 'shadow-md';
        return L.divIcon({
            className: 'fleet-pin',
            html: `<div class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border-2 border-white px-2 py-0.5 text-[11px] font-bold text-white ${bgClass} ${ringClass}">${escapeHtml(trip.vehicle_code)}</div>`,
            iconSize: [86, 24],
            iconAnchor: [43, 12]
        });
    }

    async function fetchFleet() {
        const params = new URLSearchParams();
        if (state.statusFilter) params.set('status', state.statusFilter);
        if (state.searchTerm) params.set('search', state.searchTerm);

        try {
            const res = await fetch(`/admin/api/fleet?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (res.status === 401) {
                window.location.href = '/admin/login';
                return;
            }
            const data = await res.json();
            state.trips = data.trips || [];

            renderStats(data.stats || {});
            renderFleetList();
            syncMapMarkers();

            if (!state.selectedTripId && state.trips.length > 0) {
                selectTrip(state.trips[0].id, true);
            } else if (state.selectedTripId) {
                const stillExists = state.trips.some(t => t.id === state.selectedTripId);
                if (stillExists) {
                    await fetchSelectedTrace(false);
                }
            }
        } catch (err) {
            console.error('Fleet poll failed:', err);
        }
    }

    function renderStats(stats) {
        el.statLive.textContent = stats.live ?? 0;
        el.statPaused.textContent = stats.paused ?? 0;
        el.statFinished.textContent = stats.finished ?? 0;
        el.statDistance.textContent = formatDistance(stats.total_distance_meters ?? 0);
        el.statPings.textContent = stats.total_pings ?? 0;
    }

    function renderFleetList() {
        if (state.trips.length === 0) {
            el.fleetList.innerHTML = '<div class="p-5 text-xs text-slate-500">No matching vehicles found. Start a transmission on the public home page to see live fleet units here.</div>';
            return;
        }

        el.fleetList.innerHTML = state.trips.map(trip => {
            const isSelected = trip.id === state.selectedTripId;
            const rowClass = isSelected
                ? 'fleet-item cursor-pointer border-b border-slate-200 border-l-4 border-l-blue-600 bg-blue-50 px-4 py-3 transition'
                : 'fleet-item cursor-pointer border-b border-slate-200 px-4 py-3 transition hover:bg-slate-50';
            const dot = trip.status === 'live' ? '<span class="h-2 w-2 animate-pulse rounded-full bg-current"></span>' : '';
            return `
                <div class="${rowClass}" data-trip-id="${trip.id}">
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-slate-900">${escapeHtml(trip.vehicle_code)}</span>
                        <span class="${statusBadgeClass(trip.status)}">${dot}${escapeHtml(trip.status)}</span>
                    </div>
                    <div class="text-xs font-medium text-slate-600">
                        ${escapeHtml(trip.driver_name)}
                    </div>
                    <div class="mt-1 flex justify-between gap-2 text-[11px] text-slate-500">
                        <span>${formatDistance(trip.distance_meters)} • ${trip.ping_count} pings</span>
                        <span>${escapeHtml(trip.last_ping_human || 'No GPS yet')}</span>
                    </div>
                </div>
            `;
        }).join('');

        el.fleetList.querySelectorAll('.fleet-item').forEach(node => {
            node.addEventListener('click', () => {
                selectTrip(Number(node.dataset.tripId), true);
            });
        });
    }

    function syncMapMarkers() {
        const activeIds = new Set();
        const boundsPoints = [];

        state.trips.forEach(trip => {
            if (trip.current_lat === null || trip.current_lng === null) return;
            activeIds.add(trip.id);
            const latLng = [trip.current_lat, trip.current_lng];
            boundsPoints.push(latLng);
            const isSelected = trip.id === state.selectedTripId;
            const icon = buildTruckIcon(trip, isSelected);
            const popupHtml = `
                <strong>${escapeHtml(trip.vehicle_code)}</strong> (${escapeHtml(trip.status)})<br>
                Driver: ${escapeHtml(trip.driver_name)}<br>
                Speed: ${Number(trip.current_speed_kmh || 0).toFixed(1)} km/h<br>
                Distance: ${formatDistance(trip.distance_meters)}
            `;

            if (state.vehicleMarkers[trip.id]) {
                state.vehicleMarkers[trip.id].setLatLng(latLng).setIcon(icon).setPopupContent(popupHtml);
            } else {
                const marker = L.marker(latLng, { icon }).bindPopup(popupHtml).addTo(state.map);
                marker.on('click', () => selectTrip(trip.id, true));
                state.vehicleMarkers[trip.id] = marker;
            }
        });

        Object.keys(state.vehicleMarkers).forEach(idStr => {
            const id = Number(idStr);
            if (!activeIds.has(id)) {
                state.map.removeLayer(state.vehicleMarkers[id]);
                delete state.vehicleMarkers[id];
            }
        });

        if (!state.initialFitDone && boundsPoints.length > 0) {
            state.map.fitBounds(boundsPoints, { padding: [40, 40], maxZoom: 15 });
            state.initialFitDone = true;
        }
    }

    async function selectTrip(tripId, fitRoute) {
        stopReplay();
        state.selectedTripId = tripId;
        renderFleetList();
        syncMapMarkers();
        await fetchSelectedTrace(fitRoute);
    }

    async function fetchSelectedTrace(fitRoute) {
        if (!state.selectedTripId) return;

        try {
            const res = await fetch(`/admin/api/trips/${state.selectedTripId}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            const trip = data.trip;
            const pings = data.pings || [];
            state.selectedTrip = trip;
            state.selectedPings = pings;

            renderInspector(trip, pings);
            drawSelectedRoute(trip, pings, fitRoute);
        } catch (err) {
            console.error('Trace load error:', err);
        }
    }

    function drawSelectedRoute(trip, pings, fitRoute) {
        const latLngs = pings.map(p => [p.lat, p.lng]);
        state.routePolyline.setLatLngs(latLngs);

        if (state.startMarker) {
            state.map.removeLayer(state.startMarker);
            state.startMarker = null;
        }
        if (latLngs.length > 0) {
            state.startMarker = L.circleMarker(latLngs[0], {
                radius: 6,
                color: '#1d4ed8',
                fillColor: '#60a5fa',
                fillOpacity: 1
            }).bindPopup(`Start: ${escapeHtml(trip.vehicle_code)}`).addTo(state.map);
        }

        if (fitRoute && latLngs.length > 0) {
            if (latLngs.length === 1) {
                state.map.setView(latLngs[0], 15);
            } else {
                state.map.fitBounds(state.routePolyline.getBounds(), { padding: [40, 40], maxZoom: 16 });
            }
        } else if (el.followSelected.checked && trip.current_lat !== null && trip.current_lng !== null && !state.replayTimer) {
            state.map.panTo([trip.current_lat, trip.current_lng], { animate: true });
        }
    }

    function renderInspector(trip, pings) {
        el.inspectorEmpty.classList.add('hidden');
        el.inspectorBody.classList.remove('hidden');

        el.inspectorTitle.textContent = trip.vehicle_code;
        el.inspectorStatus.className = statusBadgeClass(trip.status);
        el.inspectorStatus.textContent = trip.status;
        el.mapSubtitle.textContent = `Tracking ${trip.vehicle_code} • ${trip.driver_name} (${trip.ping_count} points)`;

        el.detailDriver.textContent = trip.driver_name;
        el.detailInterval.textContent = `${trip.interval_seconds}s`;
        el.detailDistance.textContent = formatDistance(trip.distance_meters);
        el.detailSpeed.textContent = `${Number(trip.current_speed_kmh || 0).toFixed(1)} km/h`;
        el.detailCargo.textContent = trip.cargo_note || 'No cargo manifest note';
        el.btnFinish.disabled = trip.status === 'finished';

        if (!state.replayTimer) {
            const latestPing = pings.length > 0 ? pings[pings.length - 1] : null;
            showPointAt(pings.length - 1, trip, latestPing);
        }

        el.replaySlider.max = Math.max(0, pings.length - 1);
        if (!state.replayTimer) {
            el.replaySlider.value = Math.max(0, pings.length - 1);
            el.replayLabel.textContent = pings.length > 0 ? `Point ${pings.length} of ${pings.length}` : 'No points yet';
        }

        const frames = pings.filter(p => p.image_url).slice(-9).reverse();
        if (frames.length === 0) {
            el.frameFilmstrip.innerHTML = '<div class="col-span-3 py-1.5 text-xs text-slate-500">No dash-cam snapshots uploaded for this trip yet.</div>';
        } else {
            el.frameFilmstrip.innerHTML = frames.map(p => {
                const idx = pings.findIndex(item => item.id === p.id);
                return `
                    <div class="thumb-tile relative aspect-video cursor-pointer overflow-hidden rounded-md border-2 border-transparent bg-slate-900" data-ping-index="${idx}">
                        <img src="${escapeHtml(p.image_url)}" alt="Frame" class="block h-full w-full object-cover">
                        <span class="absolute inset-x-1 bottom-1 rounded bg-slate-900/80 px-1 py-0.5 text-center text-[10px] text-white">${escapeHtml(p.recorded_time || '')}</span>
                    </div>
                `;
            }).join('');

            el.frameFilmstrip.querySelectorAll('.thumb-tile').forEach(tile => {
                tile.addEventListener('click', () => {
                    stopReplay();
                    const idx = Number(tile.dataset.pingIndex);
                    jumpToReplayPoint(idx);
                });
            });
        }
    }

    function showPointAt(index, trip, ping) {
        if (ping && ping.image_url) {
            el.inspectorImg.src = ping.image_url + '?v=' + ping.id;
        } else if (trip && trip.latest_image_url && index === state.selectedPings.length - 1) {
            el.inspectorImg.src = trip.latest_image_url + '?t=' + Date.now();
        } else {
            el.inspectorImg.src = NO_IMG_SVG;
        }

        if (ping) {
            el.inspectorImgTime.textContent = ping.recorded_time || '--';
            el.inspectorImgCoords.textContent = `${ping.lat.toFixed(5)}, ${ping.lng.toFixed(5)}`;
        } else if (trip && trip.current_lat !== null) {
            el.inspectorImgTime.textContent = trip.last_ping_human || '--';
            el.inspectorImgCoords.textContent = `${trip.current_lat.toFixed(5)}, ${trip.current_lng.toFixed(5)}`;
        } else {
            el.inspectorImgTime.textContent = '--';
            el.inspectorImgCoords.textContent = '--';
        }
    }

    function jumpToReplayPoint(index) {
        if (state.selectedPings.length === 0) return;
        const clamped = Math.max(0, Math.min(state.selectedPings.length - 1, index));
        state.replayIndex = clamped;
        const ping = state.selectedPings[clamped];
        const trip = state.trips.find(t => t.id === state.selectedTripId);

        el.replaySlider.value = clamped;
        el.replayLabel.textContent = `Point ${clamped + 1} of ${state.selectedPings.length} (${ping.recorded_time || ''})`;
        showPointAt(clamped, trip, ping);

        if (state.replayMarker) {
            state.replayMarker.setLatLng([ping.lat, ping.lng]);
        } else {
            state.replayMarker = L.circleMarker([ping.lat, ping.lng], {
                radius: 8,
                color: '#dc2626',
                fillColor: '#facc15',
                fillOpacity: 1,
                weight: 3
            }).addTo(state.map);
        }
        state.map.panTo([ping.lat, ping.lng], { animate: true });
    }

    function toggleReplay() {
        if (state.replayTimer) {
            stopReplay();
            return;
        }
        if (state.selectedPings.length < 2) return;
        state.replayIndex = 0;
        el.btnReplay.textContent = 'Stop Replay';
        jumpToReplayPoint(0);
        state.replayTimer = setInterval(() => {
            state.replayIndex += 1;
            if (state.replayIndex >= state.selectedPings.length) {
                stopReplay();
                return;
            }
            jumpToReplayPoint(state.replayIndex);
        }, 1200);
    }

    function stopReplay() {
        if (state.replayTimer) {
            clearInterval(state.replayTimer);
            state.replayTimer = null;
        }
        el.btnReplay.textContent = 'Play Route';
        if (state.replayMarker) {
            state.map.removeLayer(state.replayMarker);
            state.replayMarker = null;
        }
    }

    function startPolling() {
        if (state.pollTimer) clearInterval(state.pollTimer);
        state.pollTimer = setInterval(() => {
            if (state.polling) fetchFleet();
        }, 3000);
    }

    // --- Event Listeners ---
    el.searchInput.addEventListener('input', () => {
        state.searchTerm = el.searchInput.value.trim();
        fetchFleet();
    });

    el.tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            el.tabButtons.forEach(b => { b.className = TAB_INACTIVE; });
            btn.className = TAB_ACTIVE;
            state.statusFilter = btn.dataset.status;
            fetchFleet();
        });
    });

    el.btnFitAll.addEventListener('click', () => {
        const pts = Object.values(state.vehicleMarkers).map(m => m.getLatLng());
        if (pts.length > 0) {
            state.map.fitBounds(pts, { padding: [45, 45], maxZoom: 15 });
        }
    });

    el.btnTogglePoll.addEventListener('click', () => {
        state.polling = !state.polling;
        el.btnTogglePoll.textContent = state.polling ? 'Pause Poll' : 'Resume Poll';
        el.pollIndicator.className = state.polling ? BADGE_CLASSES.live : BADGE_CLASSES.paused;
        el.pollIndicator.innerHTML = state.polling
            ? '<span class="h-2 w-2 animate-pulse rounded-full bg-current"></span> Live 3s'
            : 'Paused';
    });

    el.replaySlider.addEventListener('input', () => {
        stopReplay();
        jumpToReplayPoint(Number(el.replaySlider.value));
    });

    el.btnReplay.addEventListener('click', toggleReplay);

    function openPeerPopup(show) {
        if (!el.peerModal) return;
        const visible = Boolean(show);
        el.peerModal.classList.toggle('hidden', !visible);
        el.peerModal.classList.toggle('flex', visible);
    }

    if (el.btnOpenPeerPopup) {
        el.btnOpenPeerPopup.addEventListener('click', () => openPeerPopup(true));
    }

    if (el.btnClosePeerPopup) {
        el.btnClosePeerPopup.addEventListener('click', () => openPeerPopup(false));
    }

    if (el.peerModal) {
        el.peerModal.addEventListener('click', (e) => {
            if (e.target === el.peerModal) {
                openPeerPopup(false);
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && el.peerModal && !el.peerModal.classList.contains('hidden')) {
            openPeerPopup(false);
        }
    });

    if (el.btnCallDriver) {
        el.btnCallDriver.addEventListener('click', () => {
            if (!state.selectedTrip || !window.adminPeerCall) return;
            openPeerPopup(true);
            window.adminPeerCall.callByMatch(state.selectedTrip.vehicle_code, state.selectedTrip.driver_name);
        });
    }

    el.btnFinish.addEventListener('click', async () => {
        if (!state.selectedTripId) return;
        await fetch(`/admin/api/trips/${state.selectedTripId}/finish`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        await fetchFleet();
    });

    el.btnDelete.addEventListener('click', async () => {
        if (!state.selectedTripId) return;
        if (!confirm('Delete this trip and all recorded dash-cam frames?')) return;
        const deletingId = state.selectedTripId;
        await fetch(`/admin/api/trips/${deletingId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        state.selectedTripId = null;
        state.selectedPings = [];
        state.routePolyline.setLatLngs([]);
        if (state.startMarker) {
            state.map.removeLayer(state.startMarker);
            state.startMarker = null;
        }
        el.inspectorBody.classList.add('hidden');
        el.inspectorEmpty.classList.remove('hidden');
        await fetchFleet();
    });

    // Boot
    initMap();
    fetchFleet();
    startPolling();

    if (window.initFleetPeerCall) {
        window.adminPeerCall = window.initFleetPeerCall({
            rootId: 'admin-peer-widget',
            userId: @json(auth()->id()),
            name: @json(auth()->user()->name ?? 'Fleet Admin'),
            role: 'admin',
            vehicleCode: null,
            onIncomingCall: () => {
                openPeerPopup(true);
            },
            onPeersUpdate: ({ drivers }) => {
                if (el.peerFabCount) {
                    el.peerFabCount.textContent = `${drivers} driver${drivers === 1 ? '' : 's'} online`;
                }
            },
            onCallStateChange: ({ ringingOrActive, connected }) => {
                if (!el.peerFabLabel || !el.peerFabDot) return;
                if (connected) {
                    el.peerFabLabel.textContent = 'Call Active';
                    el.peerFabDot.className = 'h-2.5 w-2.5 animate-pulse rounded-full bg-emerald-400';
                } else if (ringingOrActive) {
                    el.peerFabLabel.textContent = 'Ringing...';
                    el.peerFabDot.className = 'h-2.5 w-2.5 animate-pulse rounded-full bg-amber-400';
                } else {
                    el.peerFabLabel.textContent = 'Fleet Dispatch Call';
                    el.peerFabDot.className = 'h-2.5 w-2.5 rounded-full bg-emerald-400';
                }
            },
        });
    }
})();
</script>
@endsection
