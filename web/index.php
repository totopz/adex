<?php
date_default_timezone_set('Europe/Sofia');

$deviceId = $_GET['deviceId'] ?? null;
$to = $_GET['to'] ?? (new \DateTime('+10 minutes'))->format('Y-m-d\TH:i');
$from = $_GET['from'] ?? (new \DateTime('-10 minutes'))->format('Y-m-d\TH:i');

$baseUrl = "http://api_web:80";
$devices = [];
$metrics = [];

// Fetch devices
$devicesJson = @file_get_contents("$baseUrl/devices");
if ($devicesJson) {
    $devices = json_decode($devicesJson, true);
}

if ($deviceId) {
    $fromLocal = new \DateTime($from);
    $toLocal = new \DateTime($to);

    $metricsUrl = "$baseUrl/devices/$deviceId/metrics";
    $metricsUrl .= "?from=" . urlencode($fromLocal->format('c')) . "&to=" . urlencode($toLocal->format('c'));
    $metricsJson = @file_get_contents($metricsUrl);
    if ($metricsJson) {
        $metrics = json_decode($metricsJson, true);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Metrics Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen py-4">
<div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl mx-4">
    <h1 class="text-3xl font-bold text-center mb-6 text-gray-800">System Metrics Dashboard</h1>

    <form method="GET" class="space-y-4 mb-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="deviceId" class="block text-sm font-medium text-gray-700">Select Device</label>
                <select id="deviceId" name="deviceId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 bg-white border">
                    <option value="">-- Select a device --</option>
                    <?php foreach ($devices['devices'] as $device): ?>
                        <option value="<?= htmlspecialchars($device) ?>" <?= ($device == $deviceId) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($device) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="from" class="block text-sm font-medium text-gray-700">From</label>
                <input type="datetime-local" id="from" name="from" value="<?= htmlspecialchars($from) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border">
            </div>
            <div>
                <label for="to" class="block text-sm font-medium text-gray-700">To</label>
                <input type="datetime-local" id="to" name="to" value="<?= htmlspecialchars($to) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border">
            </div>
        </div>
        <div class="flex justify-center">
            <button type="submit" class="w-full md:w-auto px-6 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors duration-200">
                Fetch Metrics
            </button>
        </div>
    </form>

    <?php if ($deviceId && empty($metrics)): ?>
        <p class="text-center text-gray-500">No metrics found for the selected device and time range.</p>
    <?php elseif (!empty($metrics)): ?>
        <div class="overflow-x-auto rounded-lg shadow-md">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CPU</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Memory</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Disk</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Load (1m)</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Load (5m)</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Load (15m)</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($metrics['metrics'] as $m): ?>
                    <?php $metricData = $m['data']; ?>
                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            <?= (new \DateTime($metricData['timestamp']))->format('H:i:s / d.m.Y') ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars(round($metricData['cpu']['usage_percent'], 2)) ?>%</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($metricData['memory']['used_mb']) ?> / <?= htmlspecialchars($metricData['memory']['total_mb']) ?> MB</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($metricData['disk']['used_gb']) ?> / <?= htmlspecialchars($metricData['disk']['total_gb']) ?> GB</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($metricData['load_averages']['1min']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($metricData['load_averages']['5min']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($metricData['load_averages']['15min']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
