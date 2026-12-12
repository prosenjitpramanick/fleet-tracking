<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class AdminHealthController extends Controller
{
    public function index(): View
    {
        return view('admin.health');
    }

    public function status(): JsonResponse
    {
        $nginx = $this->checkNginx();
        $mysql = $this->checkMysql();
        $peerCalling = $this->checkPeerCalling();
        $redis = $this->checkRedis();
        $replicas = $this->checkAppReplicas($nginx['upstreams'] ?? []);

        $nginxOk = ($nginx['status'] ?? 'down') === 'healthy';
        $mysqlOk = ($mysql['status'] ?? 'down') === 'healthy';
        $peerCallingOk = ($peerCalling['status'] ?? 'down') === 'healthy';
        $redisOk = ($redis['status'] ?? 'down') === 'healthy';
        $replicasHealthy = (int) ($replicas['summary']['healthy'] ?? 0);
        $replicasTotal = (int) ($replicas['summary']['total'] ?? 0);

        $overallStatus = 'healthy';
        if (
            ! $mysqlOk
            || $replicasHealthy === 0
            || (! $nginxOk && $nginx['detected'])
            || (! $peerCallingOk && $peerCalling['detected'])
            || (! $redisOk && $redis['detected'])
        ) {
            $overallStatus = 'degraded';
        } elseif ($replicasTotal > 0 && $replicasHealthy < $replicasTotal) {
            $overallStatus = 'degraded';
        }

        return response()->json([
            'overall_status' => $overallStatus,
            'checked_at' => now()->toIso8601String(),
            'served_by' => [
                'hostname' => gethostname() ?: 'unknown',
                'ip' => $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname() ?: 'localhost'),
            ],
            'runtime' => [
                'app_env' => config('app.env'),
                'laravel_version' => app()->version(),
                'php_version' => PHP_VERSION,
                'dashcam_use_s3' => (bool) config('filesystems.dashcam_use_s3', false),
            ],
            'nginx' => $nginx,
            'mysql' => $mysql,
            'peer_calling' => $peerCalling,
            'redis' => $redis,
            'replicas' => $replicas,
        ]);
    }

    public function replicaProbe(Request $request): JsonResponse
    {
        $expectedToken = self::healthToken();
        $providedToken = (string) $request->header('X-Health-Token', '');

        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json(['status' => 'ERROR', 'message' => 'Forbidden'], 403);
        }

        return response()->json($this->collectLocalReplicaMetrics());
    }

    private static function healthToken(): string
    {
        return hash_hmac('sha256', 'geo-replica-health', (string) config('app.key'));
    }

    /**
     * Collect local container/process runtime metrics, DB ping, and storage disk health.
     *
     * @return array<string, mixed>
     */
    private function collectLocalReplicaMetrics(): array
    {
        $dbConnected = false;
        $dbLatencyMs = null;

        try {
            $t0 = microtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $t0) * 1000, 2);
            $dbConnected = true;
        } catch (\Throwable) {
            $dbConnected = false;
        }

        $publicStoragePath = storage_path('app/public');
        $storageWritable = is_dir($publicStoragePath) && is_writable($publicStoragePath);
        $diskFreeBytes = @disk_free_space($publicStoragePath);
        $diskTotalBytes = @disk_total_space($publicStoragePath);

        $opcacheEnabled = false;
        $opcacheHitRate = null;
        if (function_exists('opcache_get_status')) {
            $opcacheStatus = @opcache_get_status(false);
            if (is_array($opcacheStatus) && ! empty($opcacheStatus['opcache_enabled'])) {
                $opcacheEnabled = true;
                $hitRate = $opcacheStatus['opcache_statistics']['opcache_hit_rate'] ?? null;
                $opcacheHitRate = $hitRate !== null ? round((float) $hitRate, 1) : null;
            }
        }

        return [
            'status' => $dbConnected ? 'healthy' : 'degraded',
            'hostname' => gethostname() ?: 'unknown',
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname() ?: 'localhost'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => config('app.env'),
            'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 2),
            'opcache_enabled' => $opcacheEnabled,
            'opcache_hit_rate' => $opcacheHitRate,
            'storage_writable' => $storageWritable,
            'disk_free_gb' => is_numeric($diskFreeBytes) ? round(((float) $diskFreeBytes) / 1073741824, 2) : null,
            'disk_total_gb' => is_numeric($diskTotalBytes) ? round(((float) $diskTotalBytes) / 1073741824, 2) : null,
            'db_connected' => $dbConnected,
            'db_latency_ms' => $dbLatencyMs,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Inspect Nginx container health, stub_status metrics, upstream pool, and TLS certificate.
     *
     * @return array<string, mixed>
     */
    private function checkNginx(): array
    {
        $swarmIps = @gethostbynamel('tasks.nginx');
        $resolvedIps = (is_array($swarmIps) && count($swarmIps) > 0)
            ? $swarmIps
            : @gethostbynamel('nginx');
        $detected = is_array($resolvedIps) && count($resolvedIps) > 0;

        $result = [
            'detected' => $detected,
            'container_ips' => $detected ? array_values($resolvedIps) : [],
            'status' => $detected ? 'down' : 'not_detected',
            'http_code' => null,
            'latency_ms' => null,
            'connections' => null,
            'upstreams' => [],
            'upstreams_updated_at' => null,
            'ssl' => null,
            'error' => null,
        ];

        if (! $detected) {
            $result['error'] = 'Nginx container DNS hostname ("nginx") not found (likely running outside Docker Compose).';

            return $result;
        }

        try {
            $t0 = microtime(true);
            $healthResp = Http::timeout(2)->get('http://nginx/nginx-health');
            $result['latency_ms'] = round((microtime(true) - $t0) * 1000, 2);
            $result['http_code'] = $healthResp->status();
            $result['status'] = $healthResp->successful() ? 'healthy' : 'degraded';
        } catch (\Throwable $e) {
            $result['status'] = 'down';
            $result['error'] = $e->getMessage();

            return $result;
        }

        try {
            $stubResp = Http::timeout(2)->get('http://nginx/nginx-internal-status');
            if ($stubResp->successful()) {
                $result['connections'] = $this->parseNginxStubStatus($stubResp->body());
            }
        } catch (\Throwable) {
            // Keep basic health if stub_status isn't available yet
        }

        try {
            $upResp = Http::timeout(2)->acceptJson()->get('http://nginx/nginx-internal-upstreams');
            if ($upResp->successful()) {
                $json = $upResp->json();
                $result['upstreams'] = is_array($json['backends'] ?? null) ? $json['backends'] : [];
                $result['upstreams_updated_at'] = $json['updated_at'] ?? null;
            }
        } catch (\Throwable) {
            // Keep empty upstreams array
        }

        $result['ssl'] = $this->inspectNginxSslCert();

        return $result;
    }

    /**
     * Parse output of Nginx ngx_http_stub_status_module.
     *
     * @return array<string, int>|null
     */
    private function parseNginxStubStatus(string $body): ?array
    {
        if (! preg_match('/Active connections:\s+(\d+)/', $body, $active)) {
            return null;
        }

        $accepts = 0;
        $handled = 0;
        $requests = 0;
        if (preg_match('/^\s*(\d+)\s+(\d+)\s+(\d+)\s*$/m', $body, $counts)) {
            $accepts = (int) $counts[1];
            $handled = (int) $counts[2];
            $requests = (int) $counts[3];
        }

        $reading = 0;
        $writing = 0;
        $waiting = 0;
        if (preg_match('/Reading:\s+(\d+)\s+Writing:\s+(\d+)\s+Waiting:\s+(\d+)/', $body, $rw)) {
            $reading = (int) $rw[1];
            $writing = (int) $rw[2];
            $waiting = (int) $rw[3];
        }

        return [
            'active' => (int) $active[1],
            'accepts' => $accepts,
            'handled' => $handled,
            'requests' => $requests,
            'reading' => $reading,
            'writing' => $writing,
            'waiting' => $waiting,
        ];
    }

    /**
     * Inspect self-signed TLS certificate served by Nginx on port 443.
     *
     * @return array<string, mixed>|null
     */
    private function inspectNginxSslCert(): ?array
    {
        try {
            $ctx = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'SNI_enabled' => true,
                    'peer_name' => 'fleet.local',
                ],
            ]);

            $socket = @stream_socket_client('ssl://nginx:443', $errno, $errstr, 2, STREAM_CLIENT_CONNECT, $ctx);
            if (! $socket) {
                return null;
            }

            $params = stream_context_get_params($socket);
            fclose($socket);

            $cert = $params['options']['ssl']['peer_certificate'] ?? null;
            if (! $cert) {
                return null;
            }

            $parsed = openssl_x509_parse($cert);
            if (! is_array($parsed)) {
                return null;
            }

            $validToTs = isset($parsed['validTo_time_t']) ? (int) $parsed['validTo_time_t'] : null;
            $validFromTs = isset($parsed['validFrom_time_t']) ? (int) $parsed['validFrom_time_t'] : null;
            $daysRemaining = $validToTs !== null ? (int) floor(($validToTs - time()) / 86400) : null;

            return [
                'cn' => $parsed['subject']['CN'] ?? null,
                'san' => $parsed['extensions']['subjectAltName'] ?? null,
                'valid_from' => $validFromTs ? date('Y-m-d', $validFromTs) : null,
                'valid_to' => $validToTs ? date('Y-m-d', $validToTs) : null,
                'days_remaining' => $daysRemaining,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Inspect MySQL server health, latency, status metrics, and schema row counts.
     *
     * @return array<string, mixed>
     */
    private function checkMysql(): array
    {
        $connName = config('database.default', 'mysql');
        $connConfig = config("database.connections.{$connName}", []);

        $result = [
            'status' => 'down',
            'driver' => $connConfig['driver'] ?? $connName,
            'host' => $connConfig['host'] ?? null,
            'port' => $connConfig['port'] ?? null,
            'database' => $connConfig['database'] ?? null,
            'version' => null,
            'latency_ms' => null,
            'uptime_seconds' => null,
            'threads_connected' => null,
            'threads_running' => null,
            'max_connections' => null,
            'questions' => null,
            'slow_queries' => null,
            'aborted_connects' => null,
            'tables' => [],
            'error' => null,
        ];

        try {
            $t0 = microtime(true);
            DB::select('SELECT 1');
            $result['latency_ms'] = round((microtime(true) - $t0) * 1000, 2);

            $versionRow = DB::selectOne('SELECT VERSION() AS version');
            $result['version'] = $versionRow->version ?? null;

            $statusRows = DB::select("SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime','Threads_connected','Threads_running','Questions','Slow_queries','Aborted_connects')");
            $statusMap = [];
            foreach ($statusRows as $row) {
                $statusMap[$row->Variable_name] = $row->Value;
            }

            $varRows = DB::select("SHOW VARIABLES WHERE Variable_name IN ('max_connections')");
            $varMap = [];
            foreach ($varRows as $row) {
                $varMap[$row->Variable_name] = $row->Value;
            }

            $result['uptime_seconds'] = isset($statusMap['Uptime']) ? (int) $statusMap['Uptime'] : null;
            $result['threads_connected'] = isset($statusMap['Threads_connected']) ? (int) $statusMap['Threads_connected'] : null;
            $result['threads_running'] = isset($statusMap['Threads_running']) ? (int) $statusMap['Threads_running'] : null;
            $result['questions'] = isset($statusMap['Questions']) ? (int) $statusMap['Questions'] : null;
            $result['slow_queries'] = isset($statusMap['Slow_queries']) ? (int) $statusMap['Slow_queries'] : null;
            $result['aborted_connects'] = isset($statusMap['Aborted_connects']) ? (int) $statusMap['Aborted_connects'] : null;
            $result['max_connections'] = isset($varMap['max_connections']) ? (int) $varMap['max_connections'] : null;

            $result['tables'] = [
                'fleet_trips' => DB::table('fleet_trips')->count(),
                'trip_pings' => DB::table('trip_pings')->count(),
                'users' => DB::table('users')->count(),
                'active_sessions' => DB::table('sessions')
                    ->where('last_activity', '>=', now()->subMinutes(15)->getTimestamp())
                    ->count(),
            ];

            $result['status'] = 'healthy';
        } catch (\Throwable $e) {
            $result['status'] = 'down';
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Discover all Docker `app` replicas via DNS + Nginx upstream list and probe each concurrently.
     *
     * @param  array<int, string>  $nginxBackends
     * @return array<string, mixed>
     */
    private function checkAppReplicas(array $nginxBackends): array
    {
        $nginxIpSet = [];
        foreach ($nginxBackends as $backend) {
            $hostIp = explode(':', (string) $backend)[0] ?? '';
            if (filter_var($hostIp, FILTER_VALIDATE_IP)) {
                $nginxIpSet[$hostIp] = true;
            }
        }

        $swarmDnsIps = @gethostbynamel('tasks.app');
        $dnsIps = (is_array($swarmDnsIps) && count($swarmDnsIps) > 0)
            ? $swarmDnsIps
            : @gethostbynamel('app');
        $discoveredIps = is_array($dnsIps) ? $dnsIps : [];
        $allIps = array_values(array_unique(array_merge($discoveredIps, array_keys($nginxIpSet))));
        sort($allIps, SORT_NATURAL);

        $currentHostname = gethostname() ?: 'unknown';
        $currentIp = $_SERVER['SERVER_ADDR'] ?? gethostbyname($currentHostname);

        // Local single-process fallback (non-Docker runs)
        if (empty($allIps)) {
            $localMetrics = $this->collectLocalReplicaMetrics();
            $localMetrics['index'] = 1;
            $localMetrics['ip'] = $currentIp;
            $localMetrics['http_code'] = 200;
            $localMetrics['latency_ms'] = $localMetrics['db_latency_ms'] ?? 0;
            $localMetrics['in_nginx_pool'] = false;
            $localMetrics['is_current_handler'] = true;

            return [
                'summary' => [
                    'total' => 1,
                    'healthy' => $localMetrics['status'] === 'healthy' ? 1 : 0,
                    'unhealthy' => $localMetrics['status'] === 'healthy' ? 0 : 1,
                    'shared_storage_writable' => $localMetrics['storage_writable'],
                    'disk_free_gb' => $localMetrics['disk_free_gb'],
                    'disk_total_gb' => $localMetrics['disk_total_gb'],
                ],
                'items' => [$localMetrics],
            ];
        }

        $token = self::healthToken();
        $startedAt = [];

        $responses = Http::pool(function (Pool $pool) use ($allIps, $token, &$startedAt) {
            foreach ($allIps as $ip) {
                $startedAt[$ip] = microtime(true);
                $pool->as($ip)
                    ->timeout(2)
                    ->acceptJson()
                    ->withHeaders(['X-Health-Token' => $token])
                    ->get("http://{$ip}/api/internal/replica-health");
            }
        });

        $items = [];
        $healthyCount = 0;
        $sharedWritable = true;
        $diskFreeGb = null;
        $diskTotalGb = null;

        foreach ($allIps as $idx => $ip) {
            $resp = $responses[$ip] ?? null;
            $latencyMs = isset($startedAt[$ip]) ? round((microtime(true) - $startedAt[$ip]) * 1000, 2) : null;

            if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful()) {
                $body = $resp->json();
                $isHealthy = ($body['status'] ?? '') === 'healthy';
                if ($isHealthy) {
                    $healthyCount++;
                }

                $writable = (bool) ($body['storage_writable'] ?? false);
                if (! $writable) {
                    $sharedWritable = false;
                }
                if ($diskFreeGb === null && isset($body['disk_free_gb'])) {
                    $diskFreeGb = $body['disk_free_gb'];
                    $diskTotalGb = $body['disk_total_gb'] ?? null;
                }

                $items[] = [
                    'index' => $idx + 1,
                    'ip' => $ip,
                    'hostname' => $body['hostname'] ?? 'unknown',
                    'status' => $body['status'] ?? 'degraded',
                    'http_code' => $resp->status(),
                    'latency_ms' => $latencyMs,
                    'in_nginx_pool' => isset($nginxIpSet[$ip]),
                    'is_current_handler' => ($body['hostname'] ?? '') === $currentHostname || $ip === $currentIp,
                    'php_version' => $body['php_version'] ?? null,
                    'laravel_version' => $body['laravel_version'] ?? null,
                    'memory_usage_mb' => $body['memory_usage_mb'] ?? null,
                    'opcache_enabled' => $body['opcache_enabled'] ?? false,
                    'opcache_hit_rate' => $body['opcache_hit_rate'] ?? null,
                    'storage_writable' => $writable,
                    'disk_free_gb' => $body['disk_free_gb'] ?? null,
                    'disk_total_gb' => $body['disk_total_gb'] ?? null,
                    'db_connected' => $body['db_connected'] ?? false,
                    'db_latency_ms' => $body['db_latency_ms'] ?? null,
                    'error' => null,
                ];
            } else {
                $errorMsg = $resp instanceof \Throwable
                    ? $resp->getMessage()
                    : ($resp instanceof \Illuminate\Http\Client\Response ? 'HTTP '.$resp->status() : 'Unreachable');

                $sharedWritable = false;
                $items[] = [
                    'index' => $idx + 1,
                    'ip' => $ip,
                    'hostname' => null,
                    'status' => 'down',
                    'http_code' => $resp instanceof \Illuminate\Http\Client\Response ? $resp->status() : null,
                    'latency_ms' => $latencyMs,
                    'in_nginx_pool' => isset($nginxIpSet[$ip]),
                    'is_current_handler' => $ip === $currentIp,
                    'php_version' => null,
                    'laravel_version' => null,
                    'memory_usage_mb' => null,
                    'opcache_enabled' => false,
                    'opcache_hit_rate' => null,
                    'storage_writable' => false,
                    'disk_free_gb' => null,
                    'disk_total_gb' => null,
                    'db_connected' => false,
                    'db_latency_ms' => null,
                    'error' => $errorMsg,
                ];
            }
        }

        return [
            'summary' => [
                'total' => count($items),
                'healthy' => $healthyCount,
                'unhealthy' => count($items) - $healthyCount,
                'shared_storage_writable' => $sharedWritable,
                'disk_free_gb' => $diskFreeGb,
                'disk_total_gb' => $diskTotalGb,
            ],
            'items' => $items,
        ];
    }

    /**
     * Inspect geo-tracking_peer-calling Node.js WebRTC signaling container health.
     *
     * @return array<string, mixed>
     */
    private function checkPeerCalling(): array
    {
        $swarmIps = @gethostbynamel('tasks.peer-calling');
        $resolvedIps = (is_array($swarmIps) && count($swarmIps) > 0)
            ? $swarmIps
            : @gethostbynamel('peer-calling');
        $detected = is_array($resolvedIps) && count($resolvedIps) > 0;

        $result = [
            'detected' => $detected,
            'container_ips' => $detected ? array_values($resolvedIps) : [],
            'status' => $detected ? 'down' : 'not_detected',
            'http_code' => null,
            'latency_ms' => null,
            'redis_ready' => false,
            'online_peers' => 0,
            'admin_peers' => 0,
            'driver_peers' => 0,
            'active_calls' => 0,
            'peers' => [],
            'error' => null,
        ];

        if (! $detected) {
            $result['error'] = 'Peer-calling service ("peer-calling") not resolved in container DNS.';

            return $result;
        }

        try {
            $t0 = microtime(true);
            $resp = Http::timeout(2)->acceptJson()->get('http://peer-calling:4000/health');
            $result['latency_ms'] = round((microtime(true) - $t0) * 1000, 2);
            $result['http_code'] = $resp->status();

            if (! $resp->successful()) {
                $result['status'] = 'degraded';
                $result['error'] = 'HTTP '.$resp->status();

                return $result;
            }

            $body = $resp->json();
            $peers = is_array($body['peers'] ?? null) ? $body['peers'] : [];
            $adminCount = 0;
            $driverCount = 0;
            foreach ($peers as $peer) {
                if (($peer['role'] ?? '') === 'admin') {
                    $adminCount++;
                } else {
                    $driverCount++;
                }
            }

            $result['redis_ready'] = (bool) ($body['redisReady'] ?? false);
            $result['online_peers'] = (int) ($body['onlinePeers'] ?? count($peers));
            $result['admin_peers'] = $adminCount;
            $result['driver_peers'] = $driverCount;
            $result['active_calls'] = (int) ($body['activeCalls'] ?? 0);
            $result['peers'] = $peers;
            $result['status'] = ($body['status'] ?? '') === 'ok' ? 'healthy' : 'degraded';
        } catch (\Throwable $e) {
            $result['status'] = 'down';
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Inspect geo-tracking_redis container health via lightweight RESP TCP probe.
     *
     * @return array<string, mixed>
     */
    private function checkRedis(): array
    {
        $swarmIps = @gethostbynamel('tasks.redis');
        $resolvedIps = (is_array($swarmIps) && count($swarmIps) > 0)
            ? $swarmIps
            : @gethostbynamel('redis');
        $detected = is_array($resolvedIps) && count($resolvedIps) > 0;

        $result = [
            'detected' => $detected,
            'container_ips' => $detected ? array_values($resolvedIps) : [],
            'status' => $detected ? 'down' : 'not_detected',
            'latency_ms' => null,
            'version' => null,
            'uptime_seconds' => null,
            'connected_clients' => null,
            'used_memory_human' => null,
            'active_peer_keys' => null,
            'error' => null,
        ];

        if (! $detected) {
            $result['error'] = 'Redis service ("redis") not resolved in container DNS.';

            return $result;
        }

        $socket = null;
        try {
            $t0 = microtime(true);
            $socket = @stream_socket_client('tcp://redis:6379', $errno, $errstr, 2);
            if (! $socket) {
                $result['status'] = 'down';
                $result['error'] = $errstr ?: "Connection error ($errno)";

                return $result;
            }
            stream_set_timeout($socket, 2);

            fwrite($socket, "*1\r\n\$4\r\nPING\r\n");
            $pong = trim((string) fgets($socket, 128));
            $result['latency_ms'] = round((microtime(true) - $t0) * 1000, 2);

            if ($pong !== '+PONG') {
                $result['status'] = 'degraded';
                $result['error'] = "Unexpected PING response: {$pong}";

                return $result;
            }

            $infoBody = $this->readRedisBulkResponse($socket, "*1\r\n\$4\r\nINFO\r\n");
            if ($infoBody !== null) {
                if (preg_match('/^redis_version:([^\r\n]+)/m', $infoBody, $m)) {
                    $result['version'] = trim($m[1]);
                }
                if (preg_match('/^uptime_in_seconds:(\d+)/m', $infoBody, $m)) {
                    $result['uptime_seconds'] = (int) $m[1];
                }
                if (preg_match('/^connected_clients:(\d+)/m', $infoBody, $m)) {
                    $result['connected_clients'] = (int) $m[1];
                }
                if (preg_match('/^used_memory_human:([^\r\n]+)/m', $infoBody, $m)) {
                    $result['used_memory_human'] = trim($m[1]);
                }
            }

            fwrite($socket, "*2\r\n\$5\r\nSCARD\r\n\$12\r\npeers:active\r\n");
            $scardLine = trim((string) fgets($socket, 128));
            if (str_starts_with($scardLine, ':')) {
                $result['active_peer_keys'] = (int) substr($scardLine, 1);
            }

            $result['status'] = 'healthy';
        } catch (\Throwable $e) {
            $result['status'] = 'down';
            $result['error'] = $e->getMessage();
        } finally {
            if (is_resource($socket)) {
                fclose($socket);
            }
        }

        return $result;
    }

    /**
     * Send a Redis command expecting a RESP bulk string response and return its body.
     *
     * @param  resource  $socket
     */
    private function readRedisBulkResponse($socket, string $command): ?string
    {
        fwrite($socket, $command);
        $header = fgets($socket, 128);
        if (! is_string($header) || ! str_starts_with($header, '$')) {
            return null;
        }

        $len = (int) substr(trim($header), 1);
        if ($len <= 0) {
            return '';
        }

        $data = '';
        $remaining = $len;
        while ($remaining > 0 && ! feof($socket)) {
            $chunk = fread($socket, $remaining);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }
        // Consume trailing CRLF
        fread($socket, 2);

        return $data;
    }
}
