<?php
header('Content-Type: text/plain; version=0.0.4; charset=utf-8');

$mem = memory_get_usage(true);
$cpu = 0.0;
if (function_exists('getrusage')) {
    $ru = getrusage();
    $cpu = ($ru['ru_utime.tv_sec'] + $ru['ru_stime.tv_sec']) + (($ru['ru_utime.tv_usec'] + $ru['ru_stime.tv_usec']) / 1e6);
}

$dbFile = sys_get_temp_dir() . '/umb_metrics.json';
$data = ['counts' => [], 'dur_sum' => [], 'dur_cnt' => [], 'buckets' => []];
if (file_exists($dbFile)) {
    $fp = fopen($dbFile, 'r');
    if ($fp && flock($fp, LOCK_SH)) {
        $raw = stream_get_contents($fp);
        $decoded = $raw ? json_decode($raw, true) : null;
        if (is_array($decoded)) $data = array_merge($data, $decoded);
        flock($fp, LOCK_UN);
    }
    if ($fp) fclose($fp);
}

echo "# HELP app_http_requests_total Total HTTP requests\n";
echo "# TYPE app_http_requests_total counter\n";
if (empty($data['counts'])) {
    echo "app_http_requests_total{method=\"GET\",route=\"/\",status_code=\"200\"} 0\n";
} else {
    foreach ($data['counts'] as $k => $val) {
        [$m, $r, $sc] = explode('|', $k);
        echo "app_http_requests_total{method=\"{$m}\",route=\"{$r}\",status_code=\"{$sc}\"} {$val}\n";
    }
}

echo "# HELP app_http_request_duration_seconds HTTP request latency in seconds\n";
echo "# TYPE app_http_request_duration_seconds histogram\n";
$buckets = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];
if (empty($data['dur_cnt'])) {
    foreach ($buckets as $b) {
        echo "app_http_request_duration_seconds_bucket{method=\"GET\",route=\"/\",le=\"{$b}\"} 0\n";
    }
    echo "app_http_request_duration_seconds_bucket{method=\"GET\",route=\"/\",le=\"+Inf\"} 0\n";
    echo "app_http_request_duration_seconds_sum{method=\"GET\",route=\"/\"} 0\n";
    echo "app_http_request_duration_seconds_count{method=\"GET\",route=\"/\"} 0\n";
} else {
    foreach ($data['dur_cnt'] as $rKey => $cnt) {
        [$m, $r] = explode('|', $rKey);
        foreach ($buckets as $b) {
            $bVal = $data['buckets']["{$rKey}|{$b}"] ?? 0;
            echo "app_http_request_duration_seconds_bucket{method=\"{$m}\",route=\"{$r}\",le=\"{$b}\"} {$bVal}\n";
        }
        echo "app_http_request_duration_seconds_bucket{method=\"{$m}\",route=\"{$r}\",le=\"+Inf\"} {$cnt}\n";
        $sum = $data['dur_sum'][$rKey] ?? 0.0;
        echo "app_http_request_duration_seconds_sum{method=\"{$m}\",route=\"{$r}\"} {$sum}\n";
        echo "app_http_request_duration_seconds_count{method=\"{$m}\",route=\"{$r}\"} {$cnt}\n";
    }
}

echo "# HELP process_resident_memory_bytes Resident memory size in bytes\n";
echo "# TYPE process_resident_memory_bytes gauge\n";
echo "process_resident_memory_bytes {$mem}\n";

echo "# HELP process_cpu_seconds_total Total user and system CPU time spent in seconds\n";
echo "# TYPE process_cpu_seconds_total counter\n";
echo "process_cpu_seconds_total {$cpu}\n";