# System Metrics Collector & API

This project is a small system designed to collect system metrics from a Linux environment, publish them to an MQTT broker, store them in a time-series database, and expose them via a REST API.

**Note:** The metrics fetched in this current implementation **are not**
the host computer's metrics, but the Docker container's metrics.

## Setup with Docker

The system is configured in the `docker-compose.yml` file, which sets up five services:

1. `mqtt_broker`: An MQTT broker using the official Eclipse Mosquitto image.
2. `db`: A PostgreSQL database to store the time-series data.
3. `collector`: A custom PHP service that will collect the system metrics.
4. `api_listener`: A PHP service that subscribes to MQTT and ingests data into the database.
5. `api_web`: A PHP service that exposes the REST API.

To get started, you will need to have Docker and Docker Compose installed on your system.

## Running the System

Navigate to the root directory and run:
```bash
docker-compose up -d
```
This will build all the required images and start the services in the background.

## REST API Endpoints

The API will be accessible at `http://localhost:8000` with the following endpoints:

* **`GET /devices`**: Lists all registered devices.
* **`GET /devices/{deviceId}/metrics?from=timestamp&to=timestamp`**: Fetches historical metrics for a specific device within a given time range.

## Usage

### To list all registered devices
```curl
curl http://localhost:8000/devices
```

### To fetch metrics for a specific device
```curl
curl "http://localhost:8000/devices/{deviceId}/metrics"
```

## Bonus

I have added a web interface that fetches and displays the collected data from the API.

You can open the following URL in your browser to view it:
[http://localhost/]()