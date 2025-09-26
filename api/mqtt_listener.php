<?php
require __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

class MetricsBroker
{
    private ?PDO $pdo = null;
    private ?MqttClient $mqtt = null;

    private string $dbDsn;
    private string $dbUser;
    private string $dbPassword;

    private string $mqttServer;
    private int $mqttPort;
    private string $mqttClientId;
    private string $mqttTopic;

    private ?PDOStatement $insertStmt = null;

    public function __construct()
    {
        $this->dbDsn      = getenv('DB_DSN') ?: 'pgsql:host=db;dbname=metrics_db';
        $this->dbUser     = getenv('DB_USER') ?: 'user';
        $this->dbPassword = getenv('DB_PASSWORD') ?: 'password';

        $this->mqttServer   = getenv('MQTT_SERVER') ?: 'mqtt_broker';
        $this->mqttPort     = getenv('MQTT_PORT') ?: 1883;
        $this->mqttClientId = 'php-api-listener-' . uniqid();
        $this->mqttTopic    = 'metrics/device/+';
    }

    public function connectDatabase(): void
    {
        while (true) {
            try {
                $this->pdo = new PDO($this->dbDsn, $this->dbUser, $this->dbPassword);
                $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Create the DB table if not exist (in real-world application - use migrations)
                $this->pdo->exec("
                    CREATE TABLE IF NOT EXISTS metrics (
                        id SERIAL PRIMARY KEY,
                        device_id VARCHAR(255) NOT NULL,
                        timestamp TIMESTAMPTZ NOT NULL,
                        data JSONB NOT NULL
                    );
                ");

                // Prepare insert statement here (outside the loop) for performance
                $this->insertStmt = $this->pdo->prepare(
                    "INSERT INTO metrics (device_id, timestamp, data) VALUES (?, ?, ?::jsonb)"
                );

                echo "Connected to database.\n";
                return;
            } catch (PDOException $e) {
                error_log("DB connection failed: " . $e->getMessage());
                sleep(5); // retry after delay
            }
        }
    }

    public function connectMqtt(): void
    {
        // Wrap in loop in order to reconnect if connection dropped
        while (true) {
            try {
                $this->mqtt = new MqttClient($this->mqttServer, $this->mqttPort, $this->mqttClientId);
                $settings = (new ConnectionSettings())->setKeepAliveInterval(60);

                $this->mqtt->connect($settings, true);
                echo "Connected to MQTT broker.\n";

                $this->mqtt->subscribe(
                    $this->mqttTopic,
                    function (string $topic, string $message): void {
                        $this->handleMessage($topic, $message);
                    },
                    1
                );
                $this->mqtt->loop(true);

                return;
            } catch (Exception $e) {
                error_log("MQTT connection failed: " . $e->getMessage());
                sleep(5); // retry after delay
            }
        }
    }

    public function handleMessage(string $topic, string $message): void
    {
        $data = json_decode($message, true);

        if (!$data || !isset($data['timestamp'])) {
            error_log("Invalid message on $topic: $message");
            return;
        }

        // Extract device ID from topic (e.g., metrics/device/linux-host)
        preg_match("#metrics/device/([^/]+)#", $topic, $matches);
        $deviceId = $matches[1] ?? 'unknown';

        try {
            if ($this->pdo === null) {
                $this->connectDatabase(); // reconnect if lost
            }

            $this->insertStmt->execute([
                $deviceId,
                $data['timestamp'],
                json_encode($data)
            ]);

            echo "Saved metrics for $deviceId.\n";
        } catch (PDOException $e) {
            error_log("DB insert failed: " . $e->getMessage());
            $this->connectDatabase(); // try reconnecting if DB went away
        }
    }

    public function run(): void
    {
        $this->connectDatabase();
        $this->connectMqtt();
    }
}

$broker = new MetricsBroker();
$broker->run();
