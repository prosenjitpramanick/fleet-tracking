@extends('layouts.app')

@section('title', 'System Health Monitor — GeoTrack Cargo Fleet')

@section('content')
<div class="mx-auto max-w-[1440px] px-4 py-5 sm:px-6">
    <!-- Top Cluster Health Banner -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-lg font-bold text-slate-900">Infrastructure &amp; Replica Health Monitor</h1>
                <span id="overall-badge" class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide text-blue-800">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-current"></span> Checking...
                </span>
            </div>
            <p id="overall-meta" class="mt-1 text-xs text-slate-500">
                Inspecting Nginx load balancer, MySQL database, and scaled Laravel app replicas...
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span id="served-by-badge" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-mono text-xs text-slate-700">
                Handler: --
            </span>
            <label for="refresh-interval" class="text-xs font-semibold text-slate-600">Auto-Poll:</label>
            <select id="refresh-interval" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-600 focus:outline-none">
                <option value="3000">3s</option>
                <option value="5000" selected>5s</option>
                <option value="10000">10s</option>
                <option value="0">Paused</option>
            </select>
            <button type="button" id="btn-refresh-health"
                    class="cursor-pointer rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                Refresh Now
            </button>
        </div>
    </div>

    <!-- Error / Alert Banner -->
    <div id="health-alert" class="mb-4 hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"></div>

    <!-- Three Core Service Cards: Nginx, MySQL, App Cluster -->
    <div class="mb-5 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <!-- Nginx Card -->
        <section class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Nginx Load Balancer</h2>
                    <p class="text-[11px] text-slate-500" id="nginx-subtitle">geo-tracking-nginx</p>
                </div>
                <span id="nginx-badge" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Checking
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 p-4 text-xs">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Probe Latency</span>
                    <span id="nginx-latency" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Active Conns</span>
                    <span id="nginx-active" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Requests</span>
                    <span id="nginx-requests" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Pool Backends</span>
                    <span id="nginx-backends-count" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Worker States (R / W / Wait)</span>
                    <span id="nginx-rw" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">TLS Certificate</span>
                    <span id="nginx-ssl" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
            </div>
        </section>

        <!-- MySQL Card -->
        <section class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">MySQL Database</h2>
                    <p class="text-[11px] text-slate-500" id="mysql-subtitle">geo-tracking-mysql</p>
                </div>
                <span id="mysql-badge" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Checking
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 p-4 text-xs">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Ping Latency</span>
                    <span id="mysql-latency" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Uptime</span>
                    <span id="mysql-uptime" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Connections</span>
                    <span id="mysql-connections" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Queries</span>
                    <span id="mysql-questions" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Rows (Trips / Pings / Active Sessions)</span>
                    <span id="mysql-tables" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Version &amp; Running Threads</span>
                    <span id="mysql-version" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
            </div>
        </section>

        <!-- App Cluster Card -->
        <section class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">App Replica Cluster</h2>
                    <p class="text-[11px] text-slate-500" id="cluster-subtitle">Docker Service: app</p>
                </div>
                <span id="cluster-badge" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Checking
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 p-4 text-xs">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Healthy Replicas</span>
                    <span id="cluster-healthy" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Shared Storage</span>
                    <span id="cluster-storage" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Free Disk Space</span>
                    <span id="cluster-disk" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Telemetry Mode</span>
                    <span id="cluster-mode" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">PHP &amp; Laravel Runtime</span>
                    <span id="cluster-runtime" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Dash-Cam Storage Driver</span>
                    <span id="cluster-s3" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
            </div>
        </section>
    </div>

    <!-- Peer Calling & Redis Service Cards -->
    <div class="mb-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <!-- Peer Calling Card -->
        <section class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Peer Calling Signaling Server</h2>
                    <p class="text-[11px] text-slate-500" id="peer-subtitle">geo-tracking_peer-calling</p>
                </div>
                <span id="peer-badge" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Checking
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 p-4 text-xs sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">HTTP Latency</span>
                    <span id="peer-latency" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Online Peers</span>
                    <span id="peer-online" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Active Calls</span>
                    <span id="peer-calls" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Redis Link</span>
                    <span id="peer-redis-link" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 sm:col-span-4">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Role Breakdown &amp; Connected Peers</span>
                    <span id="peer-breakdown" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
            </div>
        </section>

        <!-- Redis Card -->
        <section class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Redis Peer State Store</h2>
                    <p class="text-[11px] text-slate-500" id="redis-subtitle">geo-tracking_redis</p>
                </div>
                <span id="redis-badge" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-700">
                    Checking
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 p-4 text-xs sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">PING Latency</span>
                    <span id="redis-latency" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Uptime</span>
                    <span id="redis-uptime" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Clients</span>
                    <span id="redis-clients" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Used Memory</span>
                    <span id="redis-memory" class="mt-0.5 block font-mono text-sm font-bold text-slate-900">--</span>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 sm:col-span-4">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Version &amp; Active Peer Keys</span>
                    <span id="redis-meta" class="mt-0.5 block font-mono text-xs font-semibold text-slate-800">--</span>
                </div>
            </div>
        </section>
    </div>

    <!-- Detailed App Replicas Table -->
    <section class="mb-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">App Container Replicas</h2>
                <p class="text-xs text-slate-500">Each replica is discovered dynamically via Docker DNS and probed concurrently for DB, OPcache, and shared volume health.</p>
            </div>
            <span id="replicas-count-pill" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">0 replicas</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Container ID / Hostname</th>
                        <th class="px-4 py-3">Container IP</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Load Balancer</th>
                        <th class="px-4 py-3">HTTP Latency</th>
                        <th class="px-4 py-3">MySQL Ping</th>
                        <th class="px-4 py-3">PHP Memory</th>
                        <th class="px-4 py-3">OPcache</th>
                        <th class="px-4 py-3">Shared Volume</th>
                    </tr>
                </thead>
                <tbody id="replicas-tbody" class="divide-y divide-slate-200 bg-white">
                    <tr>
                        <td colspan="10" class="px-4 py-6 text-center text-slate-500">Probing app replicas...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Nginx Upstream Pool List -->
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Nginx Active Upstream Pool (geo_app_pool)</h2>
                <p id="upstream-updated-at" class="text-xs text-slate-500">Synced automatically when app containers scale</p>
            </div>
            <code class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-[11px] text-slate-700">
                ./docker-stack.sh scale &lt;N&gt;
            </code>
        </div>
        <div id="upstream-pills" class="flex flex-wrap gap-2 p-4 text-xs">
            <span class="text-slate-500">Loading upstream targets...</span>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const el = {
        overallBadge: document.getElementById('overall-badge'),
        overallMeta: document.getElementById('overall-meta'),
        servedByBadge: document.getElementById('served-by-badge'),
        refreshSelect: document.getElementById('refresh-interval'),
        btnRefresh: document.getElementById('btn-refresh-health'),
        healthAlert: document.getElementById('health-alert'),
        nginxBadge: document.getElementById('nginx-badge'),
        nginxSubtitle: document.getElementById('nginx-subtitle'),
        nginxLatency: document.getElementById('nginx-latency'),
        nginxActive: document.getElementById('nginx-active'),
        nginxRequests: document.getElementById('nginx-requests'),
        nginxBackendsCount: document.getElementById('nginx-backends-count'),
        nginxRw: document.getElementById('nginx-rw'),
        nginxSsl: document.getElementById('nginx-ssl'),
        mysqlBadge: document.getElementById('mysql-badge'),
        mysqlSubtitle: document.getElementById('mysql-subtitle'),
        mysqlLatency: document.getElementById('mysql-latency'),
        mysqlUptime: document.getElementById('mysql-uptime'),
        mysqlConnections: document.getElementById('mysql-connections'),
        mysqlQuestions: document.getElementById('mysql-questions'),
        mysqlTables: document.getElementById('mysql-tables'),
        mysqlVersion: document.getElementById('mysql-version'),
        clusterBadge: document.getElementById('cluster-badge'),
        clusterHealthy: document.getElementById('cluster-healthy'),
        clusterStorage: document.getElementById('cluster-storage'),
        clusterDisk: document.getElementById('cluster-disk'),
        clusterMode: document.getElementById('cluster-mode'),
        clusterRuntime: document.getElementById('cluster-runtime'),
        clusterS3: document.getElementById('cluster-s3'),
        peerBadge: document.getElementById('peer-badge'),
        peerSubtitle: document.getElementById('peer-subtitle'),
        peerLatency: document.getElementById('peer-latency'),
        peerOnline: document.getElementById('peer-online'),
        peerCalls: document.getElementById('peer-calls'),
        peerRedisLink: document.getElementById('peer-redis-link'),
        peerBreakdown: document.getElementById('peer-breakdown'),
        redisBadge: document.getElementById('redis-badge'),
        redisSubtitle: document.getElementById('redis-subtitle'),
        redisLatency: document.getElementById('redis-latency'),
        redisUptime: document.getElementById('redis-uptime'),
        redisClients: document.getElementById('redis-clients'),
        redisMemory: document.getElementById('redis-memory'),
        redisMeta: document.getElementById('redis-meta'),
        replicasCountPill: document.getElementById('replicas-count-pill'),
        replicasTbody: document.getElementById('replicas-tbody'),
        upstreamUpdatedAt: document.getElementById('upstream-updated-at'),
        upstreamPills: document.getElementById('upstream-pills'),
    };

    let pollTimer = null;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatUptime(sec) {
        if (sec === null || sec === undefined) return '--';
        const d = Math.floor(sec / 86400);
        const h = Math.floor((sec % 86400) / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        if (d > 0) return `${d}d ${h}h ${m}m`;
        if (h > 0) return `${h}h ${m}m ${s}s`;
        return `${m}m ${s}s`;
    }

    function applyStatusBadge(node, status, customLabel) {
        node.className = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide';
        if (status === 'healthy') {
            node.classList.add('bg-emerald-100', 'text-emerald-800');
            node.textContent = customLabel || 'Healthy';
        } else if (status === 'not_detected') {
            node.classList.add('bg-slate-100', 'text-slate-700');
            node.textContent = customLabel || 'Local Mode';
        } else if (status === 'degraded') {
            node.classList.add('bg-amber-100', 'text-amber-800');
            node.textContent = customLabel || 'Degraded';
        } else {
            node.classList.add('bg-red-100', 'text-red-800');
            node.textContent = customLabel || 'Down';
        }
    }

    function renderHealth(data) {
        el.healthAlert.classList.add('hidden');

        // Overall banner
        const isHealthy = data.overall_status === 'healthy';
        applyStatusBadge(el.overallBadge, data.overall_status, isHealthy ? 'All Systems Healthy' : 'Degraded');
        const checkedTime = data.checked_at ? new Date(data.checked_at).toLocaleTimeString() : '--';
        el.overallMeta.textContent = `Last checked at ${checkedTime} · Environment: ${data.runtime?.app_env || 'unknown'}`;
        el.servedByBadge.textContent = `Handler: ${data.served_by?.hostname || '--'} (${data.served_by?.ip || '--'})`;

        // Nginx card
        const nx = data.nginx || {};
        applyStatusBadge(el.nginxBadge, nx.status);
        el.nginxSubtitle.textContent = nx.detected
            ? `geo-tracking-nginx (${(nx.container_ips || []).join(', ')})`
            : 'Nginx Docker service not detected';
        el.nginxLatency.textContent = nx.latency_ms !== null && nx.latency_ms !== undefined ? `${nx.latency_ms} ms` : '--';

        if (nx.connections) {
            el.nginxActive.textContent = String(nx.connections.active);
            el.nginxRequests.textContent = Number(nx.connections.requests || 0).toLocaleString();
            el.nginxRw.textContent = `Reading: ${nx.connections.reading} · Writing: ${nx.connections.writing} · Waiting: ${nx.connections.waiting}`;
        } else {
            el.nginxActive.textContent = '--';
            el.nginxRequests.textContent = '--';
            el.nginxRw.textContent = nx.error || 'stub_status unavailable';
        }

        const upstreams = nx.upstreams || [];
        el.nginxBackendsCount.textContent = `${upstreams.length} target(s)`;

        if (nx.ssl) {
            el.nginxSsl.textContent = `CN=${nx.ssl.cn || '--'} · Expires ${nx.ssl.valid_to || '--'} (${nx.ssl.days_remaining ?? '--'}d left)`;
        } else {
            el.nginxSsl.textContent = nx.detected ? 'TLS inspection unavailable' : 'N/A (local HTTP)';
        }

        // MySQL card
        const db = data.mysql || {};
        applyStatusBadge(el.mysqlBadge, db.status);
        el.mysqlSubtitle.textContent = `${db.host || '--'}:${db.port || '--'} / ${db.database || '--'}`;
        el.mysqlLatency.textContent = db.latency_ms !== null && db.latency_ms !== undefined ? `${db.latency_ms} ms` : '--';
        el.mysqlUptime.textContent = formatUptime(db.uptime_seconds);
        el.mysqlConnections.textContent = db.threads_connected !== null && db.threads_connected !== undefined
            ? `${db.threads_connected} / ${db.max_connections ?? '--'}`
            : '--';
        el.mysqlQuestions.textContent = db.questions !== null && db.questions !== undefined
            ? Number(db.questions).toLocaleString()
            : '--';
        el.mysqlTables.textContent = db.tables
            ? `Trips: ${db.tables.fleet_trips} · Pings: ${db.tables.trip_pings} · Sessions: ${db.tables.active_sessions}`
            : (db.error || '--');
        el.mysqlVersion.textContent = db.version
            ? `MySQL ${db.version} · Threads Running: ${db.threads_running ?? '--'} · Slow: ${db.slow_queries ?? 0}`
            : (db.error || 'Unavailable');

        // Cluster summary card
        const rep = data.replicas || {};
        const sum = rep.summary || {};
        const clusterStatus = sum.unhealthy === 0 && (sum.total || 0) > 0 ? 'healthy' : 'degraded';
        applyStatusBadge(el.clusterBadge, clusterStatus);
        el.clusterHealthy.textContent = `${sum.healthy ?? 0} / ${sum.total ?? 0}`;
        el.clusterStorage.textContent = sum.shared_storage_writable ? 'Writable' : 'Check Error';
        el.clusterStorage.className = `mt-0.5 block font-mono text-sm font-bold ${sum.shared_storage_writable ? 'text-emerald-700' : 'text-red-700'}`;
        el.clusterDisk.textContent = sum.disk_free_gb !== null && sum.disk_free_gb !== undefined
            ? `${sum.disk_free_gb} GB free`
            : '--';
        el.clusterMode.textContent = 'Direct API';
        el.clusterRuntime.textContent = `PHP ${data.runtime?.php_version || '--'} · Laravel ${data.runtime?.laravel_version || '--'}`;
        el.clusterS3.textContent = data.runtime?.dashcam_use_s3
            ? 'AWS S3 SDK Enabled (fallback: app_public_storage)'
            : 'Shared Local Volume (app_public_storage)';

        // Peer Calling card
        const pc = data.peer_calling || {};
        applyStatusBadge(el.peerBadge, pc.status);
        el.peerSubtitle.textContent = pc.detected
            ? `geo-tracking_peer-calling (${(pc.container_ips || []).join(', ')})`
            : 'Peer-calling service not detected';
        el.peerLatency.textContent = pc.latency_ms !== null && pc.latency_ms !== undefined ? `${pc.latency_ms} ms` : '--';
        el.peerOnline.textContent = pc.detected ? String(pc.online_peers ?? 0) : '--';
        el.peerCalls.textContent = pc.detected ? String(pc.active_calls ?? 0) : '--';
        el.peerRedisLink.textContent = pc.detected ? (pc.redis_ready ? 'Connected' : 'In-Memory') : '--';
        el.peerRedisLink.className = `mt-0.5 block font-mono text-sm font-bold ${pc.redis_ready ? 'text-emerald-700' : 'text-amber-700'}`;
        if (pc.detected && pc.status === 'healthy') {
            el.peerBreakdown.textContent = `Admins: ${pc.admin_peers ?? 0} · Drivers: ${pc.driver_peers ?? 0} · Endpoint: wss://${window.location.host}/peer-call/ws`;
        } else {
            el.peerBreakdown.textContent = pc.error || '--';
        }

        // Redis card
        const rd = data.redis || {};
        applyStatusBadge(el.redisBadge, rd.status);
        el.redisSubtitle.textContent = rd.detected
            ? `geo-tracking_redis (${(rd.container_ips || []).join(', ')})`
            : 'Redis service not detected';
        el.redisLatency.textContent = rd.latency_ms !== null && rd.latency_ms !== undefined ? `${rd.latency_ms} ms` : '--';
        el.redisUptime.textContent = formatUptime(rd.uptime_seconds);
        el.redisClients.textContent = rd.connected_clients !== null && rd.connected_clients !== undefined ? String(rd.connected_clients) : '--';
        el.redisMemory.textContent = rd.used_memory_human || '--';
        el.redisMeta.textContent = rd.version
            ? `Redis ${rd.version} · Active peer keys (peers:active): ${rd.active_peer_keys ?? 0}`
            : (rd.error || 'Unavailable');

        // Replicas table
        const items = rep.items || [];
        el.replicasCountPill.textContent = `${items.length} replica${items.length === 1 ? '' : 's'}`;

        if (!items.length) {
            el.replicasTbody.innerHTML = '<tr><td colspan="10" class="px-4 py-6 text-center text-slate-500">No replicas discovered.</td></tr>';
        } else {
            el.replicasTbody.innerHTML = items.map(item => {
                const statusBadge = item.status === 'healthy'
                    ? '<span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold uppercase text-emerald-800">Healthy</span>'
                    : (item.status === 'degraded'
                        ? '<span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold uppercase text-amber-800">Degraded</span>'
                        : '<span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold uppercase text-red-800">Down</span>');

                const poolBadge = item.in_nginx_pool
                    ? '<span class="inline-flex rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold uppercase text-blue-800">In Pool</span>'
                    : '<span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-600">Not Pooled</span>';

                const handlerTag = item.is_current_handler
                    ? '<span class="ml-1.5 inline-flex rounded bg-slate-900 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">Handler</span>'
                    : '';

                const dbCell = item.db_connected
                    ? `<span class="font-mono font-semibold text-emerald-700">OK (${item.db_latency_ms ?? '--'} ms)</span>`
                    : `<span class="font-mono font-semibold text-red-700">${escapeHtml(item.error || 'Error')}</span>`;

                const opcacheCell = item.opcache_enabled
                    ? `<span class="font-mono text-emerald-700">ON (${item.opcache_hit_rate ?? '--'}%)</span>`
                    : '<span class="font-mono text-slate-500">OFF</span>';

                const volCell = item.storage_writable
                    ? `<span class="font-mono text-emerald-700">RW (${item.disk_free_gb ?? '--'} GB)</span>`
                    : '<span class="font-mono text-red-700">Read-Only/Missing</span>';

                return `
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono font-bold text-slate-700">#${item.index}</td>
                        <td class="px-4 py-3 font-mono text-slate-900">${escapeHtml(item.hostname || 'unreachable')}${handlerTag}</td>
                        <td class="px-4 py-3 font-mono text-slate-700">${escapeHtml(item.ip)}</td>
                        <td class="px-4 py-3">${statusBadge}</td>
                        <td class="px-4 py-3">${poolBadge}</td>
                        <td class="px-4 py-3 font-mono text-slate-700">${item.latency_ms !== null ? `${item.latency_ms} ms` : '--'}</td>
                        <td class="px-4 py-3">${dbCell}</td>
                        <td class="px-4 py-3 font-mono text-slate-700">${item.memory_usage_mb !== null ? `${item.memory_usage_mb} MB` : '--'}</td>
                        <td class="px-4 py-3">${opcacheCell}</td>
                        <td class="px-4 py-3">${volCell}</td>
                    </tr>
                `;
            }).join('');
        }

        // Upstream pills
        el.upstreamUpdatedAt.textContent = nx.upstreams_updated_at
            ? `Last upstream sync: ${new Date(nx.upstreams_updated_at).toLocaleString()}`
            : 'Synced automatically when app containers scale';

        if (!upstreams.length) {
            el.upstreamPills.innerHTML = '<span class="text-slate-500">No Nginx upstream targets reported (check if Nginx container is running).</span>';
        } else {
            el.upstreamPills.innerHTML = upstreams.map(target => `
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-mono text-xs font-semibold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    ${escapeHtml(target)}
                </span>
            `).join('');
        }
    }

    async function fetchHealth() {
        try {
            const res = await fetch('/admin/api/health', {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            });
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            const data = await res.json();
            renderHealth(data);
        } catch (err) {
            el.healthAlert.textContent = `Failed to load cluster health: ${err.message}`;
            el.healthAlert.classList.remove('hidden');
            applyStatusBadge(el.overallBadge, 'down', 'Check Failed');
        }
    }

    function resetTimer() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        const ms = Number(el.refreshSelect.value || 0);
        if (ms > 0) {
            pollTimer = setInterval(fetchHealth, ms);
        }
    }

    el.btnRefresh.addEventListener('click', fetchHealth);
    el.refreshSelect.addEventListener('change', resetTimer);

    fetchHealth();
    resetTimer();
})();
</script>
@endsection
