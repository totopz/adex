<?php

function getPdoConnection(): ?PDO
{
    $dsn      = getenv('DB_DSN') ?: 'pgsql:host=db;dbname=metrics_db';
    $user     = getenv('DB_USER') ?: 'user';
    $password = getenv('DB_PASSWORD') ?: 'password';

    try {
        $pdo = new PDO($dsn, $user, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        error_log("API Database connection failed: " . $e->getMessage());
        return null;
    }
}

function respond(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    $payload = json_encode($data, JSON_PRETTY_PRINT);
    header("Content-Length: " . strlen($payload));
    echo $payload;
    exit;
}

function respondError(int $code, string $message): void
{
    respond(['error' => $message], $code);
}

$requestUri    = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Remove query string from the URI
$path = explode('?', $requestUri)[0];

// Handle preflight requests for CORS
if ($requestMethod === 'OPTIONS') {
    respond(['status' => 'ok']);
}

// GET /devices → list all unique devices
if ($requestMethod === 'GET' && $path === '/devices') {
    $pdo = getPdoConnection() ?: respondError(500, 'Database connection error');
    $stmt = $pdo->query("SELECT DISTINCT device_id FROM metrics ORDER BY device_id;");
    $devices = $stmt->fetchAll(PDO::FETCH_COLUMN);
    respond(['devices' => $devices]);
}

// GET /devices/{deviceId}/metrics → fetch metrics for a device
if ($requestMethod === 'GET' && preg_match('#^/devices/([a-zA-Z0-9_-]+)/metrics$#', $path, $m)) {
    $deviceId = $m[1];
    $from     = $_GET['from'] ?? null;
    $to       = $_GET['to'] ?? null;

    $pdo = getPdoConnection() ?: respondError(500, 'Database connection error');

    $sql    = "SELECT timestamp, data FROM metrics WHERE device_id = ?";
    $params = [$deviceId];

    if ($from) {
        $sql .= " AND timestamp >= ?";
        $params[] = gmdate('c', strtotime($from)); // normalize
    }
    if ($to) {
        $sql .= " AND timestamp <= ?";
        $params[] = gmdate('c', strtotime($to)); // normalize
    }

    $limit  = (int)($_GET['limit'] ?? 100);
    $offset = (int)($_GET['offset'] ?? 0);

    $sql   .= " ORDER BY timestamp ASC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $metrics = array_map(fn($row) => [
        'timestamp' => $row['timestamp'],
        'data'      => json_decode($row['data'], true)
    ], $rows);

    respond([
        'device'  => $deviceId,
        'metrics' => $metrics,
        'limit'   => $limit,
        'offset'  => $offset,
    ]);
}

// Fallback
respondError(404, 'Not Found');
