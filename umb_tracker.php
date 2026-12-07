<?php
if (!defined('UMB_TRACKER_STARTED')) {
    define('UMB_TRACKER_STARTED', true);
    $GLOBALS['__umb_start'] = microtime(true);

    register_shutdown_function(function () {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($uri === '/metrics' || $uri === '/metrics.php') {
            return; // Do not pollute app traffic metrics with Prometheus scrapes
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $status = (string)(http_response_code() ?: 200);
        $dur = max(0.0, microtime(true) - $GLOBALS['__umb_start']);

        $dbFile = sys_get_temp_dir() . '/umb_metrics.json';
        $fp = fopen($dbFile, 'c+');
        if ($fp && flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $data = $raw ? json_decode($raw, true) : [];
            if (!is_array($data)) $data = [];

            $key = "{$method}|{$uri}|{$status}";
            $data['counts'][$key] = ($data['counts'][$key] ?? 0) + 1;

            $rKey = "{$method}|{$uri}";
            $data['dur_sum'][$rKey] = ($data['dur_sum'][$rKey] ?? 0.0) + $dur;
            $data['dur_cnt'][$rKey] = ($data['dur_cnt'][$rKey] ?? 0) + 1;

            $buckets = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];
            foreach ($buckets as $b) {
                $bKey = "{$rKey}|{$b}";
                if ($dur <= $b) {
                    $data['buckets'][$bKey] = ($data['buckets'][$bKey] ?? 0) + 1;
                } else {
                    $data['buckets'][$bKey] = ($data['buckets'][$bKey] ?? 0);
                }
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        if ($fp) fclose($fp);
    });
}