@extends('layouts.app')

@section('title', 'Driver Dash-Cam Transmitter — GeoTrack Cargo Fleet')

@section('content')
<div class="mx-auto max-w-[1440px] px-4 py-5 sm:px-6">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[420px_1fr]">
        <!-- Left Column: Trip Config, Dash-Cam & Transmission Controls -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <h1 class="text-base font-bold text-slate-900">Cargo Unit Transmitter</h1>
                <span id="status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-blue-800">
                    Standby
                </span>
            </div>

            <div class="p-5">
                <div class="relative mb-3 aspect-video overflow-hidden rounded-xl border border-slate-800 bg-slate-950">
                    <video id="dashcam-video" autoplay playsinline muted class="block h-full w-full object-cover"></video>
                    <canvas id="dashcam-sim-canvas" width="640" height="360" class="hidden h-full w-full object-cover"></canvas>
                    <canvas id="capture-canvas" width="640" height="360" class="hidden"></canvas>
                    <div class="pointer-events-none absolute inset-x-2.5 bottom-2.5 flex items-center justify-between gap-2">
                        <span id="cam-mode-pill" class="rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-slate-100 backdrop-blur-sm">
                            Initializing camera...
                        </span>
                        <span id="countdown-pill" class="rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-slate-100 backdrop-blur-sm">
                            Interval: 5s
                        </span>
                    </div>
                </div>

                <div class="mb-4 flex flex-wrap gap-2">
                    <select id="camera-select" class="min-w-[140px] flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">Default Camera</option>
                    </select>
                    <button type="button" id="btn-swap-cam" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Switch Cam
                    </button>
                    <button type="button" id="btn-toggle-sim-cam" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Demo Cam
                    </button>
                </div>

                <div class="mb-3.5">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="vehicle-code">Vehicle / Truck ID *</label>
                    <input type="text" id="vehicle-code" value="{{ $peerUser['vehicleCode'] ?? 'TRK-204' }}" placeholder="e.g. TRK-204" maxlength="64" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 disabled:bg-slate-100 disabled:text-slate-500">
                </div>

                <div class="mb-3.5">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="driver-name">Driver Name *</label>
                    <input type="text" id="driver-name" value="{{ $peerUser['name'] ?? 'Driver One' }}" placeholder="Full name" maxlength="120" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 disabled:bg-slate-100 disabled:text-slate-500">
                </div>

                <div class="mb-3.5">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="cargo-note">Cargo / Manifest Note</label>
                    <input type="text" id="cargo-note" placeholder="e.g. Pallet #84 — Refrigerated Freight" maxlength="255"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                </div>

                <div class="mb-3.5">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600" for="interval-seconds">Transmission Interval (seconds)</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="chip-btn cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-interval="2">2s</button>
                        <button type="button" class="chip-btn cursor-pointer rounded-lg border border-blue-600 bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white transition" data-interval="5">5s</button>
                        <button type="button" class="chip-btn cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-interval="10">10s</button>
                        <button type="button" class="chip-btn cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-interval="15">15s</button>
                        <button type="button" class="chip-btn cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100" data-interval="30">30s</button>
                        <input type="number" id="interval-seconds" value="5" min="1" max="3600"
                               class="w-20 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Default is 5 seconds. You can adjust this anytime, even while live.
                    </p>
                </div>

                <div class="mb-3.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-600">
                    <div class="font-semibold text-slate-700">Browser GPS Status</div>
                    <div id="location-address" class="mt-0.5 text-slate-500">Locating your position via browser GPS…</div>
                </div>

                <div class="mt-3.5 grid grid-cols-2 gap-2.5">
                    <button type="button" id="btn-start" class="col-span-2 cursor-pointer rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:opacity-50">
                        Start Transmitting
                    </button>
                    <button type="button" id="btn-pause" disabled class="hidden cursor-pointer rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-900 transition hover:bg-amber-500 hover:text-white disabled:cursor-not-allowed disabled:opacity-50">
                        Pause
                    </button>
                    <button type="button" id="btn-stop" disabled class="hidden cursor-pointer rounded-lg bg-rose-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-600 disabled:cursor-not-allowed disabled:opacity-50">
                        Stop Trip
                    </button>
                    <button type="button" id="btn-ping-now" disabled class="hidden col-span-2 cursor-pointer rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Send Location &amp; Frame Now
                    </button>
                </div>
            </div>
        </section>

        <!-- Middle Column: Telemetry, Live Route Map, Last Frame & Log -->
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Duration</div>
                    <div class="mt-0.5 text-xl font-bold text-slate-900" id="kpi-duration">00:00:00</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Distance</div>
                    <div class="mt-0.5 text-xl font-bold text-slate-900" id="kpi-distance">0 m</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Speed</div>
                    <div class="mt-0.5 text-xl font-bold text-slate-900" id="kpi-speed">0.0 km/h</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Frames Sent</div>
                    <div class="mt-0.5 text-xl font-bold text-slate-900" id="kpi-pings">0</div>
                </div>
            </div>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Live Route &amp; GPS Telemetry</h2>
                        <p id="gps-coords-text" class="text-xs text-slate-500">Acquiring GPS fix...</p>
                    </div>
                    <span id="gps-source-pill" class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-blue-800">
                        GPS Ready
                    </span>
                </div>
                <div id="transmitter-map" class="h-[430px] w-full"></div>
            </section>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-[260px_1fr]">
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-4 py-3">
                        <h3 class="text-sm font-bold text-slate-900">Last Transmitted Frame</h3>
                    </div>
                    <div class="p-4">
                        <img id="last-frame-img" class="aspect-video w-full rounded-lg border border-slate-200 bg-slate-900 object-cover" alt="No frame sent yet"
                             src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='640' height='360'%3E%3Crect width='100%25' height='100%25' fill='%230f172a'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%2394a3b8' font-family='sans-serif' font-size='20'%3EAwaiting first dash-cam frame%3C/text%3E%3C/svg%3E">
                        <div id="last-frame-meta" class="mt-2 text-xs text-slate-500">
                            No frames transmitted yet.
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                        <h3 class="text-sm font-bold text-slate-900">Transmission Packet Log</h3>
                        <button type="button" id="btn-clear-log" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Clear
                        </button>
                    </div>
                    <div class="p-4">
                        <div id="packet-log" class="max-h-48 overflow-y-auto text-xs">
                            <div class="text-slate-500">Ready to transmit location + dash-cam snapshot.</div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <!-- Floating Peer-Calling Pop-Up Launcher -->
    <button type="button" id="btn-open-driver-peer-popup"
            class="fixed right-5 bottom-5 z-[1100] flex cursor-pointer items-center gap-2.5 rounded-full border border-slate-700 bg-slate-900 px-4 py-3 text-xs font-bold text-white shadow-xl transition hover:bg-slate-800">
        <span id="driver-peer-fab-dot" class="h-2.5 w-2.5 rounded-full {{ $peerUser ? 'bg-emerald-400' : 'bg-slate-400' }}"></span>
        <span id="driver-peer-fab-label">Fleet Dispatch Call</span>
        <span id="driver-peer-fab-count" class="rounded-full bg-white/15 px-2 py-0.5 text-[11px] font-semibold text-slate-100">
            {{ $peerUser ? '0 online' : 'Sign in' }}
        </span>
    </button>

    <!-- Driver Peer-Calling Pop-Up Modal -->
    <div id="driver-peer-modal" class="fixed inset-0 z-[1150] hidden items-center justify-center bg-slate-900/55 p-4 backdrop-blur-[2px]" role="dialog" aria-modal="true" aria-labelledby="driver-peer-modal-title">
        <div class="relative w-full max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-900 px-5 py-3 text-white">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full {{ $peerUser ? 'bg-emerald-400' : 'bg-slate-400' }}"></span>
                    <h2 id="driver-peer-modal-title" class="text-sm font-bold">Fleet Voice &amp; Peer Calling Pop-Up</h2>
                </div>
                <button type="button" id="btn-close-driver-peer-popup" aria-label="Minimize call popup"
                        class="cursor-pointer rounded-lg border border-white/20 bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-100 transition hover:bg-white/20">
                    Minimize ✕
                </button>
            </div>
            <div class="max-h-[82vh] overflow-y-auto p-4">
                @if($peerUser)
                    @include('partials.peer-call-widget', [
                        'widgetId' => 'driver-peer-widget',
                        'heading' => 'Talk with Admin Dispatch & Fleet Drivers',
                        'showAdminList' => true,
                    ])
                @else
                    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h3 class="text-base font-bold text-slate-900">Sign In for Fleet Voice &amp; Peer Calling</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                            Log in with your fleet driver account to initiate or answer live calls with <strong>Admin Dispatch</strong> and other online fleet drivers.
                        </p>
                        <div class="mt-4 flex flex-wrap items-center gap-2.5">
                            <a href="{{ route('driver.login') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700">
                                Driver Sign In
                            </a>
                            <a href="{{ route('driver.register') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                Register Driver
                            </a>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@if($peerUser)
<script src="{{ asset('vendor/simple-peer/simplepeer.min.js') }}"></script>
<script src="{{ asset('js/fleet-peer-call.js') }}"></script>
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
    const peerModal = document.getElementById('driver-peer-modal');
    const btnOpen = document.getElementById('btn-open-driver-peer-popup');
    const btnClose = document.getElementById('btn-close-driver-peer-popup');
    const fabLabel = document.getElementById('driver-peer-fab-label');
    const fabCount = document.getElementById('driver-peer-fab-count');
    const fabDot = document.getElementById('driver-peer-fab-dot');

    function openDriverPeerPopup(show) {
        if (!peerModal) return;
        const visible = Boolean(show);
        peerModal.classList.toggle('hidden', !visible);
        peerModal.classList.toggle('flex', visible);
    }

    if (btnOpen) btnOpen.addEventListener('click', () => openDriverPeerPopup(true));
    if (btnClose) btnClose.addEventListener('click', () => openDriverPeerPopup(false));
    if (peerModal) {
        peerModal.addEventListener('click', (e) => {
            if (e.target === peerModal) openDriverPeerPopup(false);
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && peerModal && !peerModal.classList.contains('hidden')) {
            openDriverPeerPopup(false);
        }
    });

    const peerUser = @json($peerUser);
    if (window.initFleetPeerCall && peerUser) {
        window.driverPeerCall = window.initFleetPeerCall({
            rootId: 'driver-peer-widget',
            userId: peerUser.id,
            name: peerUser.name,
            role: peerUser.role,
            vehicleCode: peerUser.vehicleCode,
            onIncomingCall: () => {
                openDriverPeerPopup(true);
            },
            onPeersUpdate: ({ onlineCount }) => {
                if (fabCount) {
                    fabCount.textContent = `${onlineCount} online`;
                }
            },
            onCallStateChange: ({ ringingOrActive, connected }) => {
                if (!fabLabel || !fabDot) return;
                if (connected) {
                    fabLabel.textContent = 'Call Active';
                    fabDot.className = 'h-2.5 w-2.5 animate-pulse rounded-full bg-emerald-400';
                } else if (ringingOrActive) {
                    fabLabel.textContent = 'Ringing...';
                    fabDot.className = 'h-2.5 w-2.5 animate-pulse rounded-full bg-amber-400';
                } else {
                    fabLabel.textContent = 'Fleet Dispatch Call';
                    fabDot.className = 'h-2.5 w-2.5 rounded-full bg-emerald-400';
                }
            },
        });
    }
});
</script>
<script>
(function () {
    'use strict';

    const BADGE_CLASSES = {
        live: 'inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800',
        paused: 'inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-amber-800',
        finished: 'inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-slate-700',
        standby: 'inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-blue-800'
    };

    const CHIP_BASE = 'chip-btn cursor-pointer rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition ';
    const CHIP_ACTIVE = CHIP_BASE + 'border-blue-600 bg-blue-600 text-white';
    const CHIP_INACTIVE = CHIP_BASE + 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100';

    const geoOptions = {
        enableHighAccuracy: true,
        timeout: 15000,
        maximumAge: 15000
    };

    const state = {
        tripId: null,
        sessionToken: null,
        directPingUrl: null,
        status: 'standby',
        intervalSeconds: 5,
        countdownSeconds: 5,
        pingTimer: null,
        clockTimer: null,
        simCamTimer: null,
        startedAtMs: null,
        elapsedSeconds: 0,
        pingCount: 0,
        totalDistanceMeters: 0,
        lastSentPos: null,
        watchId: null,
        useSimCam: false,
        mediaStream: null,
        cameras: [],
        camIndex: 0,
        currentPos: {
            lat: null,
            lng: null,
            accuracy: null,
            speedKmh: 0,
            heading: null,
            timestamp: 0
        },
        hasRealGps: false,
        lastDecodedAt: 0,
        routeLatLngs: [],
        map: null,
        truckMarker: null,
        accuracyCircle: null,
        routePolyline: null,
        simFrameTick: 0
    };

    const el = {
        video: document.getElementById('dashcam-video'),
        simCanvas: document.getElementById('dashcam-sim-canvas'),
        captureCanvas: document.getElementById('capture-canvas'),
        cameraSelect: document.getElementById('camera-select'),
        btnSwapCam: document.getElementById('btn-swap-cam'),
        btnToggleSimCam: document.getElementById('btn-toggle-sim-cam'),
        camModePill: document.getElementById('cam-mode-pill'),
        countdownPill: document.getElementById('countdown-pill'),
        statusBadge: document.getElementById('status-badge'),
        vehicleCode: document.getElementById('vehicle-code'),
        driverName: document.getElementById('driver-name'),
        cargoNote: document.getElementById('cargo-note'),
        intervalInput: document.getElementById('interval-seconds'),
        intervalChips: document.querySelectorAll('.chip-btn[data-interval]'),
        locationAddress: document.getElementById('location-address'),
        btnStart: document.getElementById('btn-start'),
        btnPause: document.getElementById('btn-pause'),
        btnStop: document.getElementById('btn-stop'),
        btnPingNow: document.getElementById('btn-ping-now'),
        btnClearLog: document.getElementById('btn-clear-log'),
        kpiDuration: document.getElementById('kpi-duration'),
        kpiDistance: document.getElementById('kpi-distance'),
        kpiSpeed: document.getElementById('kpi-speed'),
        kpiPings: document.getElementById('kpi-pings'),
        gpsCoordsText: document.getElementById('gps-coords-text'),
        gpsSourcePill: document.getElementById('gps-source-pill'),
        lastFrameImg: document.getElementById('last-frame-img'),
        lastFrameMeta: document.getElementById('last-frame-meta'),
        packetLog: document.getElementById('packet-log')
    };

    function formatDuration(totalSec) {
        const hrs = Math.floor(totalSec / 3600);
        const mins = Math.floor((totalSec % 3600) / 60);
        const secs = totalSec % 60;
        return [hrs, mins, secs].map(v => String(v).padStart(2, '0')).join(':');
    }

    function formatDistance(meters) {
        if (meters >= 1000) {
            return (meters / 1000).toFixed(2) + ' km';
        }
        return Math.round(meters) + ' m';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function appendLog(message, type = 'info') {
        const time = new Date().toLocaleTimeString();
        const row = document.createElement('div');
        row.className = 'flex justify-between gap-2.5 border-b border-slate-100 py-2 last:border-b-0';
        const colorClass = type === 'error' ? 'text-rose-600' : (type === 'ok' ? 'text-emerald-600' : 'text-slate-700');
        row.innerHTML = `<span class="${colorClass} font-medium">${escapeHtml(message)}</span><span class="whitespace-nowrap text-slate-400">${time}</span>`;
        if (el.packetLog.children.length === 1 && el.packetLog.textContent.includes('Ready to transmit')) {
            el.packetLog.innerHTML = '';
        }
        el.packetLog.prepend(row);
        while (el.packetLog.children.length > 40) {
            el.packetLog.removeChild(el.packetLog.lastChild);
        }
    }

    function setStatus(status) {
        state.status = status;
        el.statusBadge.className = BADGE_CLASSES[status] || BADGE_CLASSES.standby;
        if (status === 'live') {
            el.statusBadge.innerHTML = '<span class="h-2 w-2 animate-pulse rounded-full bg-current"></span> Transmitting';
            el.btnStart.classList.add('hidden');
            el.btnStart.disabled = true;
            el.btnPause.classList.remove('hidden');
            el.btnPause.disabled = false;
            el.btnPause.textContent = 'Pause';
            el.btnStop.classList.remove('hidden');
            el.btnStop.disabled = false;
            el.btnPingNow.classList.remove('hidden');
            el.btnPingNow.disabled = false;
            el.vehicleCode.disabled = true;
            el.driverName.disabled = true;
        } else if (status === 'paused') {
            el.statusBadge.textContent = 'Paused';
            el.btnStart.classList.add('hidden');
            el.btnStart.disabled = true;
            el.btnPause.classList.remove('hidden');
            el.btnPause.disabled = false;
            el.btnPause.textContent = 'Resume';
            el.btnStop.classList.remove('hidden');
            el.btnStop.disabled = false;
            el.btnPingNow.classList.remove('hidden');
            el.btnPingNow.disabled = false;
        } else if (status === 'finished') {
            el.statusBadge.textContent = 'Trip Finished';
            el.btnStart.classList.remove('hidden');
            el.btnStart.disabled = false;
            el.btnStart.textContent = 'Start New Trip';
            el.btnPause.classList.add('hidden');
            el.btnPause.disabled = true;
            el.btnStop.classList.add('hidden');
            el.btnStop.disabled = true;
            el.btnPingNow.classList.add('hidden');
            el.btnPingNow.disabled = true;
            el.vehicleCode.disabled = false;
            el.driverName.disabled = false;
        } else {
            el.statusBadge.textContent = 'Standby';
            el.btnStart.classList.remove('hidden');
            el.btnStart.disabled = false;
            el.btnPause.classList.add('hidden');
            el.btnPause.disabled = true;
            el.btnStop.classList.add('hidden');
            el.btnStop.disabled = true;
            el.btnPingNow.classList.add('hidden');
            el.btnPingNow.disabled = true;
        }
    }

    // --- Leaflet Map (matches startwalk.blade.php) ---
    function initMap() {
        state.map = L.map('transmitter-map').setView([20, 0], 2);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(state.map);
        L.control.scale({ imperial: true, metric: true }).addTo(state.map);

        state.routePolyline = L.polyline([], { color: '#ef4444', weight: 4 }).addTo(state.map);
    }

    function ensureMapLayers(lat, lng, accuracy) {
        const latLng = [lat, lng];
        if (!state.truckMarker) {
            const truckIcon = L.divIcon({
                className: 'truck-marker-wrap',
                html: `<div class="h-4.5 w-4.5 rounded-full border-2 border-white bg-blue-600 shadow-md"></div>`,
                iconSize: [18, 18],
                iconAnchor: [9, 9]
            });
            state.truckMarker = L.marker(latLng, { icon: truckIcon }).bindPopup('Vehicle Position').addTo(state.map);
        }
        if (!state.accuracyCircle) {
            state.accuracyCircle = L.circle(latLng, {
                color: '#ef4444',
                fillColor: '#f03',
                fillOpacity: 0.08,
                radius: Math.min(accuracy || 20, 300)
            }).addTo(state.map);
        }
    }

    function updateMapPosition(lat, lng, accuracy, appendRoute) {
        if (lat === null || lng === null) return;
        const latLng = [lat, lng];
        ensureMapLayers(lat, lng, accuracy);

        state.truckMarker.setLatLng(latLng);
        state.accuracyCircle.setLatLng(latLng);
        if (accuracy) {
            state.accuracyCircle.setRadius(Math.min(accuracy, 300));
        }
        if (appendRoute) {
            state.routeLatLngs.push(latLng);
            state.routePolyline.setLatLngs(state.routeLatLngs);
        }
        state.map.panTo(latLng, { animate: true });
        el.gpsCoordsText.textContent = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)} (±${Math.round(accuracy || 0)}m)`;
        el.kpiSpeed.textContent = `${Number(state.currentPos.speedKmh || 0).toFixed(1)} km/h`;
    }

    // --- Real Browser Geolocation (referenced from startwalk.blade.php locateMe / watchPosition) ---
    function locateMe() {
        if (!navigator.geolocation) {
            const msg = 'Geolocation is not supported by your browser.';
            el.gpsSourcePill.className = BADGE_CLASSES.finished;
            el.gpsSourcePill.textContent = 'GPS Unsupported';
            el.gpsCoordsText.textContent = msg;
            el.locationAddress.textContent = msg;
            appendLog(msg, 'error');
            return;
        }

        el.locationAddress.textContent = 'Locating…';
        navigator.geolocation.getCurrentPosition(locateMeSuccess, locateMeError, geoOptions);
        startWatchPosition();
    }

    function startWatchPosition() {
        if (!navigator.geolocation || state.watchId !== null) return;
        state.watchId = navigator.geolocation.watchPosition(watchSuccess, locateMeError, geoOptions);
    }

    function stopWatchPosition() {
        if (navigator.geolocation && state.watchId !== null) {
            navigator.geolocation.clearWatch(state.watchId);
            state.watchId = null;
        }
    }

    function applyBrowserPosition(position, centerZoom) {
        const coords = position.coords;
        const prevLat = state.currentPos.lat;
        const prevLng = state.currentPos.lng;
        const prevTime = state.currentPos.timestamp;

        let speedKmh = 0;
        if (coords.speed !== null && !Number.isNaN(coords.speed) && coords.speed >= 0) {
            speedKmh = Number((coords.speed * 3.6).toFixed(2));
        } else if (prevLat !== null && prevLng !== null && prevTime > 0 && position.timestamp > prevTime) {
            const dtSec = (position.timestamp - prevTime) / 1000;
            const distM = haversineMeters(prevLat, prevLng, coords.latitude, coords.longitude);
            if (dtSec > 0 && distM > 0.5) {
                speedKmh = Number(((distM / dtSec) * 3.6).toFixed(2));
            }
        }

        state.hasRealGps = true;
        state.currentPos.lat = coords.latitude;
        state.currentPos.lng = coords.longitude;
        state.currentPos.accuracy = coords.accuracy || 0;
        state.currentPos.speedKmh = speedKmh;
        state.currentPos.heading = (coords.heading !== null && !Number.isNaN(coords.heading))
            ? Number(coords.heading.toFixed(1))
            : state.currentPos.heading;
        state.currentPos.timestamp = position.timestamp || Date.now();

        el.gpsSourcePill.className = BADGE_CLASSES.live;
        el.gpsSourcePill.textContent = 'Live Browser GPS';

        if (centerZoom) {
            ensureMapLayers(coords.latitude, coords.longitude, coords.accuracy);
            state.map.setView([coords.latitude, coords.longitude], 16);
        }

        updateMapPosition(coords.latitude, coords.longitude, coords.accuracy, false);

        // Reverse geocode occasionally (on first fix or every 60s) like startwalk.blade.php decodeLatLon
        if (Date.now() - state.lastDecodedAt > 60000) {
            state.lastDecodedAt = Date.now();
            decodeLatLon(coords.latitude, coords.longitude);
        }
    }

    function locateMeSuccess(position) {
        applyBrowserPosition(position, true);
        appendLog(`GPS lock acquired: ${position.coords.latitude.toFixed(5)}, ${position.coords.longitude.toFixed(5)}`, 'ok');
    }

    function watchSuccess(position) {
        applyBrowserPosition(position, false);
    }

    function locateMeError(error) {
        const codeMsg = error && error.code === 1
            ? 'Location permission denied. Please allow browser GPS access.'
            : (error && error.code === 2
                ? 'Location unavailable from device GPS.'
                : 'GPS request timed out.');
        el.gpsSourcePill.className = BADGE_CLASSES.paused;
        el.gpsSourcePill.textContent = 'GPS Required';
        el.gpsCoordsText.textContent = codeMsg;
        el.locationAddress.textContent = codeMsg;
        appendLog(codeMsg, 'error');
    }

    function decodeLatLon(latitude, longitude) {
        const apiUrl = `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${encodeURIComponent(latitude)}&longitude=${encodeURIComponent(longitude)}&localityLanguage=en`;
        fetch(apiUrl)
            .then(res => res.ok ? res.json() : null)
            .then(r => {
                if (!r) return;
                const parts = [r.locality, r.city, r.principalSubdivision, r.countryName].filter(Boolean);
                if (parts.length > 0) {
                    el.locationAddress.textContent = `Current location: ${parts.join(' / ')}`;
                }
            })
            .catch(() => {});
    }

    function haversineMeters(lat1, lon1, lat2, lon2) {
        const R = 6371e3;
        const phi1 = lat1 * Math.PI / 180;
        const phi2 = lat2 * Math.PI / 180;
        const dPhi = (lat2 - lat1) * Math.PI / 180;
        const dLam = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dPhi / 2) * Math.sin(dPhi / 2)
            + Math.cos(phi1) * Math.cos(phi2) * Math.sin(dLam / 2) * Math.sin(dLam / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    function getFreshBrowserPosition() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Geolocation is not supported by your browser.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    applyBrowserPosition(pos, !state.hasRealGps);
                    resolve(pos);
                },
                (err) => {
                    if (state.hasRealGps && state.currentPos.lat !== null && state.currentPos.lng !== null) {
                        resolve(null);
                    } else {
                        reject(new Error(err?.message || 'Unable to acquire browser GPS position.'));
                    }
                },
                geoOptions
            );
        });
    }

    // --- Dash-Cam Capture ---
    async function initCamera(deviceId = null) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            activateSimulatedCamera('Camera API unavailable — using Synthetic Dash-Cam');
            return;
        }

        if (state.mediaStream) {
            state.mediaStream.getTracks().forEach(t => t.stop());
            state.mediaStream = null;
        }

        try {
            const constraints = {
                audio: false,
                video: deviceId
                    ? { deviceId: { exact: deviceId }, width: { ideal: 960 }, height: { ideal: 540 } }
                    : { facingMode: { ideal: 'environment' }, width: { ideal: 960 }, height: { ideal: 540 } }
            };
            const stream = await navigator.mediaDevices.getUserMedia(constraints);
            state.mediaStream = stream;
            state.useSimCam = false;
            el.video.srcObject = stream;
            el.video.classList.remove('hidden');
            el.simCanvas.classList.add('hidden');
            el.camModePill.textContent = 'Live Dash-Cam Active';
            stopSimulatedCameraLoop();

            const devices = await navigator.mediaDevices.enumerateDevices();
            state.cameras = devices.filter(d => d.kind === 'videoinput');
            el.cameraSelect.innerHTML = '';
            state.cameras.forEach((cam, idx) => {
                const opt = document.createElement('option');
                opt.value = cam.deviceId;
                opt.textContent = cam.label || `Camera ${idx + 1}`;
                if (deviceId && cam.deviceId === deviceId) opt.selected = true;
                el.cameraSelect.appendChild(opt);
            });
        } catch (err) {
            activateSimulatedCamera('Webcam unavailable — using Demo Dash-Cam feed');
        }
    }

    function activateSimulatedCamera(reason) {
        state.useSimCam = true;
        el.video.classList.add('hidden');
        el.simCanvas.classList.remove('hidden');
        el.camModePill.textContent = 'Demo Dash-Cam Feed';
        if (reason) appendLog(reason);
        startSimulatedCameraLoop();
    }

    function startSimulatedCameraLoop() {
        if (state.simCamTimer) return;
        const draw = () => {
            const ctx = el.simCanvas.getContext('2d');
            const w = el.simCanvas.width;
            const h = el.simCanvas.height;
            state.simFrameTick += 1;

            const sky = ctx.createLinearGradient(0, 0, 0, h * 0.56);
            sky.addColorStop(0, '#0f172a');
            sky.addColorStop(1, '#1e3a5f');
            ctx.fillStyle = sky;
            ctx.fillRect(0, 0, w, h * 0.56);

            ctx.fillStyle = '#1f2937';
            ctx.fillRect(0, h * 0.56, w, h * 0.44);

            ctx.fillStyle = '#334155';
            ctx.beginPath();
            ctx.moveTo(w * 0.43, h * 0.56);
            ctx.lineTo(w * 0.57, h * 0.56);
            ctx.lineTo(w * 0.92, h);
            ctx.lineTo(w * 0.08, h);
            ctx.closePath();
            ctx.fill();

            ctx.strokeStyle = '#facc15';
            ctx.lineWidth = 4;
            const offset = (state.simFrameTick * 6) % 48;
            for (let y = h * 0.58 + offset * 0.4; y < h; y += 36) {
                const progress = (y - h * 0.56) / (h * 0.44);
                ctx.beginPath();
                ctx.moveTo(w * 0.5, y);
                ctx.lineTo(w * 0.5, Math.min(h, y + 16 * (0.4 + progress)));
                ctx.stroke();
            }

            ctx.fillStyle = 'rgba(15, 23, 42, 0.72)';
            ctx.fillRect(14, 14, 340, 56);
            ctx.fillStyle = '#38bdf8';
            ctx.font = 'bold 15px monospace';
            const veh = (el.vehicleCode.value || 'TRK-204').toUpperCase();
            ctx.fillText(`DASHCAM • ${veh} • ${Number(state.currentPos.speedKmh || 0).toFixed(1)} KM/H`, 24, 36);
            ctx.fillStyle = '#e2e8f0';
            ctx.font = '12px monospace';
            const coordHud = state.hasRealGps
                ? `${state.currentPos.lat.toFixed(5)}, ${state.currentPos.lng.toFixed(5)}`
                : 'Waiting for GPS fix';
            ctx.fillText(`${coordHud} • ${new Date().toLocaleTimeString()}`, 24, 57);
        };
        draw();
        state.simCamTimer = setInterval(draw, 120);
    }

    function stopSimulatedCameraLoop() {
        if (state.simCamTimer) {
            clearInterval(state.simCamTimer);
            state.simCamTimer = null;
        }
    }

    function captureDashcamDataUri() {
        const ctx = el.captureCanvas.getContext('2d');
        const w = el.captureCanvas.width;
        const h = el.captureCanvas.height;

        if (!state.useSimCam && el.video.readyState >= 2 && el.video.videoWidth > 0) {
            ctx.drawImage(el.video, 0, 0, w, h);
            ctx.fillStyle = 'rgba(15, 23, 42, 0.65)';
            ctx.fillRect(10, h - 34, 360, 24);
            ctx.fillStyle = '#f8fafc';
            ctx.font = '12px monospace';
            const coordStamp = state.hasRealGps
                ? `${state.currentPos.lat.toFixed(5)}, ${state.currentPos.lng.toFixed(5)}`
                : 'GPS Pending';
            ctx.fillText(
                `${(el.vehicleCode.value || 'TRK').toUpperCase()} | ${coordStamp} | ${new Date().toLocaleTimeString()}`,
                18,
                h - 18
            );
        } else {
            ctx.drawImage(el.simCanvas, 0, 0, w, h);
        }

        return el.captureCanvas.toDataURL('image/jpeg', 0.75);
    }

    // --- Transmission Loop ---
    function setIntervalValue(seconds) {
        const clamped = Math.max(1, Math.min(3600, parseInt(seconds, 10) || 5));
        state.intervalSeconds = clamped;
        state.countdownSeconds = clamped;
        el.intervalInput.value = clamped;
        el.countdownPill.textContent = `Interval: ${clamped}s`;

        el.intervalChips.forEach(btn => {
            btn.className = Number(btn.dataset.interval) === clamped ? CHIP_ACTIVE : CHIP_INACTIVE;
        });
    }

    function startTimers() {
        stopTimers();
        state.countdownSeconds = state.intervalSeconds;

        state.clockTimer = setInterval(() => {
            if (state.status === 'live') {
                state.elapsedSeconds = Math.max(0, Math.floor((Date.now() - state.startedAtMs) / 1000));
                el.kpiDuration.textContent = formatDuration(state.elapsedSeconds);
            }
        }, 1000);

        state.pingTimer = setInterval(() => {
            if (state.status !== 'live') return;
            state.countdownSeconds -= 1;
            el.countdownPill.textContent = `Next ping: ${Math.max(0, state.countdownSeconds)}s`;
            if (state.countdownSeconds <= 0) {
                state.countdownSeconds = state.intervalSeconds;
                sendPing();
            }
        }, 1000);
    }

    function stopTimers() {
        if (state.pingTimer) {
            clearInterval(state.pingTimer);
            state.pingTimer = null;
        }
        if (state.clockTimer) {
            clearInterval(state.clockTimer);
            state.clockTimer = null;
        }
    }

    async function startTrip() {
        const vehicleCode = el.vehicleCode.value.trim();
        const driverName = el.driverName.value.trim();
        if (!vehicleCode || !driverName) {
            appendLog('Please enter both Vehicle ID and Driver Name.', 'error');
            return;
        }

        el.btnStart.disabled = true;
        try {
            if (!state.hasRealGps) {
                appendLog('Waiting for browser GPS coordinates...');
                await getFreshBrowserPosition();
            }
            startWatchPosition();

            const initialFrameUri = captureDashcamDataUri();
            const startBody = {
                vehicle_code: vehicleCode,
                driver_name: driverName,
                cargo_note: el.cargoNote.value.trim(),
                interval_seconds: state.intervalSeconds,
                latitude: state.currentPos.lat,
                longitude: state.currentPos.lng,
                accuracy: state.currentPos.accuracy,
                speed_kmh: state.currentPos.speedKmh,
                heading: state.currentPos.heading,
                image_base64: initialFrameUri
            };

            const res = await fetch('/api/trips/start', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(startBody)
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'OK') {
                throw new Error(data.message || 'Unable to start trip');
            }

            state.tripId = data.trip_id;
            state.sessionToken = data.session_token;
            state.directPingUrl = data.ingest_url || `/api/trips/${state.tripId}/ping`;
            state.startedAtMs = Date.now();
            state.elapsedSeconds = 0;
            state.pingCount = 0;
            state.totalDistanceMeters = 0;
            state.lastSentPos = null;
            state.routeLatLngs = [];

            setStatus('live');
            startTimers();

            updateMapPosition(state.currentPos.lat, state.currentPos.lng, state.currentPos.accuracy, true);
            updateDirectTelemetryUi(data.trip, initialFrameUri);
            appendLog(`Started trip #${state.tripId} (${data.trip.vehicle_code}) @ ${state.intervalSeconds}s`, 'ok');
        } catch (err) {
            el.btnStart.disabled = false;
            appendLog(`Start failed: ${err.message}`, 'error');
        }
    }

    async function sendPing() {
        if (!state.tripId || !state.sessionToken) return;

        try {
            await getFreshBrowserPosition();
        } catch (err) {
            appendLog(`GPS unavailable for ping: ${err.message}`, 'error');
            return;
        }

        const frameDataUri = captureDashcamDataUri();
        const lat = state.currentPos.lat;
        const lng = state.currentPos.lng;

        // Direct Laravel API (/api/trips/{trip}/ping)
        const directPayload = {
            session_token: state.sessionToken,
            latitude: lat,
            longitude: lng,
            accuracy: state.currentPos.accuracy,
            speed_kmh: state.currentPos.speedKmh,
            heading: state.currentPos.heading,
            interval_seconds: state.intervalSeconds,
            image_base64: frameDataUri
        };

        try {
            const targetUrl = state.directPingUrl || `/api/trips/${state.tripId}/ping`;
            const res = await fetch(targetUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(directPayload)
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'OK') {
                throw new Error(data.message || 'Ping rejected');
            }

            updateMapPosition(lat, lng, state.currentPos.accuracy, true);
            updateDirectTelemetryUi(data.trip, frameDataUri);
            appendLog(`Ping #${data.trip.ping_count}: ${lat.toFixed(5)}, ${lng.toFixed(5)} + frame`, 'ok');
        } catch (err) {
            appendLog(`Ping error: ${err.message}`, 'error');
        }
    }

    function updateDirectTelemetryUi(trip, localFrameUri) {
        if (!trip) return;
        state.pingCount = trip.ping_count || 0;
        state.totalDistanceMeters = trip.distance_meters || 0;
        el.kpiDistance.textContent = formatDistance(state.totalDistanceMeters);
        el.kpiPings.textContent = String(state.pingCount);
        el.kpiSpeed.textContent = `${Number(trip.current_speed_kmh || 0).toFixed(1)} km/h`;

        if (trip.latest_image_url) {
            el.lastFrameImg.src = trip.latest_image_url + '?t=' + Date.now();
            el.lastFrameMeta.textContent = `Ping #${state.pingCount} stored on server at ${new Date().toLocaleTimeString()}`;
        } else if (localFrameUri) {
            el.lastFrameImg.src = localFrameUri;
        }
    }

    async function togglePause() {
        if (!state.tripId) return;
        try {
            const res = await fetch(`/api/trips/${state.tripId}/pause`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ session_token: state.sessionToken })
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'OK') throw new Error(data.message || 'Pause failed');

            setStatus(data.trip.status);
            appendLog(data.trip.status === 'paused' ? 'Transmission paused' : 'Transmission resumed', 'info');
        } catch (err) {
            appendLog(`Pause error: ${err.message}`, 'error');
        }
    }

    async function stopTrip() {
        if (!state.tripId) return;
        stopTimers();
        stopWatchPosition();
        try {
            const res = await fetch(`/api/trips/${state.tripId}/stop`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ session_token: state.sessionToken })
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'OK') throw new Error(data.message || 'Stop failed');

            setStatus('finished');
            el.countdownPill.textContent = `Interval: ${state.intervalSeconds}s`;
            appendLog(`Trip #${state.tripId} stopped. Total distance: ${formatDistance(data.trip.distance_meters)}`, 'ok');
        } catch (err) {
            appendLog(`Stop error: ${err.message}`, 'error');
        }
    }

    // --- Event Bindings ---
    el.intervalChips.forEach(btn => {
        btn.addEventListener('click', () => {
            setIntervalValue(btn.dataset.interval);
            appendLog(`Interval updated to ${state.intervalSeconds}s`);
        });
    });

    el.intervalInput.addEventListener('change', () => {
        setIntervalValue(el.intervalInput.value);
        appendLog(`Interval updated to ${state.intervalSeconds}s`);
    });

    el.cameraSelect.addEventListener('change', () => {
        if (el.cameraSelect.value) {
            initCamera(el.cameraSelect.value);
        }
    });

    el.btnSwapCam.addEventListener('click', () => {
        if (state.cameras.length < 2) {
            appendLog('Only one camera detected.');
            return;
        }
        state.camIndex = (state.camIndex + 1) % state.cameras.length;
        initCamera(state.cameras[state.camIndex].deviceId);
    });

    el.btnToggleSimCam.addEventListener('click', () => {
        if (state.useSimCam) {
            initCamera();
        } else {
            activateSimulatedCamera('Switched to Demo Dash-Cam feed');
        }
    });

    el.btnStart.addEventListener('click', startTrip);
    el.btnPause.addEventListener('click', togglePause);
    el.btnStop.addEventListener('click', stopTrip);
    el.btnPingNow.addEventListener('click', () => {
        state.countdownSeconds = state.intervalSeconds;
        sendPing();
    });
    el.btnClearLog.addEventListener('click', () => {
        el.packetLog.innerHTML = '<div class="text-slate-500">Log cleared.</div>';
    });

    // Boot
    initMap();
    locateMe();
    initCamera();
})();
</script>
@endsection
