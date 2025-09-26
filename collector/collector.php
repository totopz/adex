<?php

require __DIR__ . '/vendor/autoload.php';

use \PhpMqtt\Client\MqttClient;
use \PhpMqtt\Client\ConnectionSettings;

date_default_timezone_set('Europe/Sofia');

$server   = getenv('MQTT_SERVER') ?: 'mqtt_broker';
$port     = getenv('MQTT_PORT') ?: 1883;
$clientId = 'php-collector-' . uniqid();
$topic    = 'metrics/device/' . (getenv('MQTT_TOPIC') ?: 'linux-host');

function getCpuUsage(): float {
    $cpuUsage = 0;
    try {
        $topOutput = shell_exec("top -b -n 1 | grep 'CPU:'");
        if ($topOutput) {
            preg_match("/([0-9.]+)%\s+idle/", $topOutput, $matches);
            if (isset($matches[1])) {
                $idlePercentage = (float) $matches[1];
                $cpuUsage = 100 - $idlePercentage;
            }
        }
    } catch (Throwable $e) {
        error_log("Failed to get CPU usage: " . $e->getMessage());
    }

    return round($cpuUsage, 2);
}

function getMemoryUsage(): array {
    $memoryTotal = 0;
    $memoryUsed = 0;
    try {
        $freeOutput = shell_exec("free -m");
        if ($freeOutput) {
            $lines = explode("\n", trim($freeOutput));
            if (count($lines) > 1) {
                $memLine = preg_split("/\s+/", $lines[1]);
                if (count($memLine) > 3) {
                    $memoryTotal = (int) $memLine[1];
                    $memoryUsed = (int) $memLine[2];
                }
            }
        }
    } catch (Throwable $e) {
        error_log("Failed to get Memory usage: " . $e->getMessage());
    }

    return [
        "total_mb" => $memoryTotal,
        "used_mb" => $memoryUsed,
    ];
}

function getDiskUsage(): array {
    $diskTotal = 0;
    $diskUsed = 0;

    try {
        $dfOutput = shell_exec("df -h /");
        if ($dfOutput) {
            $lines = explode("\n", trim($dfOutput));
            if (count($lines) > 1) {
                $diskLine = preg_split("/\s+/", $lines[1]);
                if (count($diskLine) > 2) {
                    // Normalize values to MB for simplicity (assuming TB, GB, MB)
                    $totalRaw = $diskLine[1];
                    $usedRaw = $diskLine[2];
                    $totalUnit = substr($totalRaw, -1);
                    $usedUnit = substr($usedRaw, -1);
                    $totalVal = (float) substr($totalRaw, 0, -1);
                    $usedVal = (float) substr($usedRaw, 0, -1);

                    if ($totalUnit === 'T') $diskTotal = $totalVal * 1024;
                    else if ($totalUnit === 'G') $diskTotal = $totalVal;
                    else if ($totalUnit === 'M') $diskTotal = $totalVal / 1024;

                    if ($usedUnit === 'T') $diskUsed = $usedVal * 1024;
                    else if ($usedUnit === 'G') $diskUsed = $usedVal;
                    else if ($usedUnit === 'M') $diskUsed = $usedVal / 1024;
                }
            }
        }
    } catch (Throwable $e) {
        error_log("Failed to get Disk usage: " . $e->getMessage());
    }

    return [
        "total_gb" => round($diskTotal, 2),
        "used_gb" => round($diskUsed, 2),
    ];
}

function getLoadAverages(): array {
    $loadAverages = [
        '1min' => 0.0,
        '5min' => 0.0,
        '15min' => 0.0,
    ];

    try {
        $uptimeOutput = shell_exec("uptime");
        if ($uptimeOutput) {
            preg_match("/load average: ([\d.]+), ([\d.]+), ([\d.]+)/", $uptimeOutput, $matches);
            if (isset($matches[3])) {
                $loadAverages = [
                    '1min' => (float) $matches[1],
                    '5min' => (float) $matches[2],
                    '15min' => (float) $matches[3],
                ];
            }
        }
    } catch (Throwable $e) {
        error_log("Failed to get Load Averages: " . $e->getMessage());
    }

    return $loadAverages;
}

function getSystemMetrics(): array {
    return [
        'timestamp' => date('c'),
        'cpu' => [
            'usage_percent' => getCpuUsage(),
        ],
        'memory' => getMemoryUsage(),
        'disk' => getDiskUsage(),
        'load_averages' => getLoadAverages(),
    ];
}

try {
    $mqtt = new MqttClient($server, $port, $clientId);
    $connectionSettings = (new ConnectionSettings())->setKeepAliveInterval(60);

    $mqtt->connect($connectionSettings, true);
    echo "Successfully connected to MQTT broker.\n";

    while (true) {
        $metrics = getSystemMetrics();
        $payload = json_encode($metrics);

        $mqtt->publish($topic, $payload, 0);
        echo "Published metrics to topic '$topic': " . $payload . "\n";

        sleep(10);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
} finally {
    if (isset($mqtt) && $mqtt->isConnected()) {
        $mqtt->disconnect();
    }
}
