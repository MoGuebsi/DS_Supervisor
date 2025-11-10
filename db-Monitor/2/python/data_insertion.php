<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db-monitor";

echo "Starting sensor data simulation...\n";
echo "Inserting data into 'sensor_data' table every 5 seconds.\n";
echo "Press Ctrl+C to stop the script.\n\n";

while (true) {
    $conn = new mysqli($servername, $username, $password, $dbname);

    if ($conn->connect_error) {
        echo "Error: Database connection failed: " . $conn->connect_error . "\n";
        sleep(10);
        continue;
    }

    if (!$conn->query("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'")) {
        echo "Warning: Could not set MySQL sql_mode for session: " . $conn->error . "\n";
    }

    $temperature = round(mt_rand(180, 300) / 10, 2);
    $humidity = round(mt_rand(400, 700) / 10, 2);
    $airflow = mt_rand(100, 150);
    $vibration = mt_rand(1, 10);
    $gas = mt_rand(0, 30);
    $powerDrawal = mt_rand(300, 600);
    $servers = ['server1', 'server2', 'server3', 'server4', 'server5'];
    $server_id = $servers[array_rand($servers)];

    $sql = "INSERT INTO sensor_data (server_id, Temperature, Airflow, Vibration, Gas, PowerDrawal, Humidity) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        echo "Error: Could not prepare statement: " . $conn->error . "\n";
    } else {
        $bindSuccess = $stmt->bind_param("sdiiiid", $server_id, $temperature, $airflow, $vibration, $gas, $powerDrawal, $humidity);
        
        if ($bindSuccess === false) {
            echo "Error: Could not bind parameters: " . $stmt->error . "\n";
        } else {
            if ($stmt->execute()) {
                $last_id = $conn->insert_id;
                echo "Inserted for $server_id: Temp=" . $temperature . "°C, Airflow=" . $airflow . ", Vibration=" . $vibration . ", Gas=" . $gas . ", PowerDrawal=" . $powerDrawal . ", Humidity=" . $humidity . "%, Time= (using DEFAULT CURRENT_TIMESTAMP)\n";
                
                // Check for alerts
                $thresholds = [
                    'Temperature' => ['warning' => 24, 'critical' => 26],
                    'Airflow' => ['warning' => 150, 'critical' => 100],
                    'PowerDrawal' => ['warning' => 500, 'critical' => 600],
                    'Humidity' => ['warning' => ['val1' => 40, 'val2' => 60], 'critical' => ['val1' => 35, 'val2' => 65]],
                    'Gas' => ['warning' => 15, 'critical' => 25],
                    'Vibration' => ['warning' => 20, 'critical' => 25],
                ];

                $alerts_to_insert = [];

                if ($temperature >= $thresholds['Temperature']['critical']) {
                    $alerts_to_insert[] = [$last_id, 'Temperature', $temperature, 'critical', $server_id];
                } elseif ($temperature >= $thresholds['Temperature']['warning']) {
                    $alerts_to_insert[] = [$last_id, 'Temperature', $temperature, 'warning', $server_id];
                }

                if ($airflow <= $thresholds['Airflow']['critical']) {
                    $alerts_to_insert[] = [$last_id, 'Airflow', $airflow, 'critical', $server_id];
                } elseif ($airflow <= $thresholds['Airflow']['warning']) {
                    $alerts_to_insert[] = [$last_id, 'Airflow', $airflow, 'warning', $server_id];
                }

                if ($powerDrawal >= $thresholds['PowerDrawal']['critical']) {
                    $alerts_to_insert[] = [$last_id, 'PowerDrawal', $powerDrawal, 'critical', $server_id];
                } elseif ($powerDrawal >= $thresholds['PowerDrawal']['warning']) {
                    $alerts_to_insert[] = [$last_id, 'PowerDrawal', $powerDrawal, 'warning', $server_id];
                }
                
                $hum_warning_val1 = $thresholds['Humidity']['warning']['val1'];
                $hum_warning_val2 = $thresholds['Humidity']['warning']['val2'];
                $hum_critical_val1 = $thresholds['Humidity']['critical']['val1'];
                $hum_critical_val2 = $thresholds['Humidity']['critical']['val2'];

                if ($humidity <= $hum_critical_val1 || $humidity >= $hum_critical_val2) {
                    $alerts_to_insert[] = [$last_id, 'Humidity', $humidity, 'critical', $server_id];
                } elseif ($humidity <= $hum_warning_val1 || $humidity >= $hum_warning_val2) {
                    $alerts_to_insert[] = [$last_id, 'Humidity', $humidity, 'warning', $server_id];
                }

                if ($gas >= $thresholds['Gas']['critical']) {
                    $alerts_to_insert[] = [$last_id, 'Gas', $gas, 'critical', $server_id];
                } elseif ($gas >= $thresholds['Gas']['warning']) {
                    $alerts_to_insert[] = [$last_id, 'Gas', $gas, 'warning', $server_id];
                }

                if ($vibration >= $thresholds['Vibration']['critical']) {
                    $alerts_to_insert[] = [$last_id, 'Vibration', $vibration, 'critical', $server_id];
                } elseif ($vibration >= $thresholds['Vibration']['warning']) {
                    $alerts_to_insert[] = [$last_id, 'Vibration', $vibration, 'warning', $server_id];
                }

                if (!empty($alerts_to_insert)) {
                    $alert_sql = "INSERT INTO alerts (sensor_data_id, sensor_name, value, severity, server_id) VALUES (?, ?, ?, ?, ?)";
                    $alert_stmt = $conn->prepare($alert_sql);
                    foreach ($alerts_to_insert as $alert) {
                        $alert_stmt->bind_param("issss", $alert[0], $alert[1], $alert[2], $alert[3], $alert[4]);
                        $alert_stmt->execute();
                    }
                    $alert_stmt->close();
                }

                // Calculate severity, alert_details, and alerting_sensors for history table
                $severity = 'normal';
                $alertDetails = [];
                $alertingSensors = [];

                // Determine severity and alert details based on thresholds
                if ($temperature >= $thresholds['Temperature']['critical'] || $airflow <= $thresholds['Airflow']['critical'] || $powerDrawal >= $thresholds['PowerDrawal']['critical'] || $humidity <= $thresholds['Humidity']['critical']['val1'] || $humidity >= $thresholds['Humidity']['critical']['val2'] || $gas >= $thresholds['Gas']['critical'] || $vibration >= $thresholds['Vibration']['critical']) {
                    $severity = 'critical';
                } elseif ($temperature >= $thresholds['Temperature']['warning'] || $airflow <= $thresholds['Airflow']['warning'] || $powerDrawal >= $thresholds['PowerDrawal']['warning'] || $humidity <= $thresholds['Humidity']['warning']['val1'] || $humidity >= $thresholds['Humidity']['warning']['val2'] || $gas >= $thresholds['Gas']['warning'] || $vibration >= $thresholds['Vibration']['warning']) {
                    $severity = 'warning';
                }

                // Populate alertDetails and alertingSensors
                if ($temperature >= $thresholds['Temperature']['critical']) {
                    $alertingSensors[] = "Temperature";
                    $alertDetails[] = "Temp: " . $temperature . " (Critical)";
                } elseif ($temperature >= $thresholds['Temperature']['warning']) {
                    $alertingSensors[] = "Temperature";
                    $alertDetails[] = "Temp: " . $temperature . " (Warning)";
                }
                if ($airflow <= $thresholds['Airflow']['critical']) {
                    $alertingSensors[] = "Airflow";
                    $alertDetails[] = "Airflow: " . $airflow . " (Critical)";
                } elseif ($airflow <= $thresholds['Airflow']['warning']) {
                    $alertingSensors[] = "Airflow";
                    $alertDetails[] = "Airflow: " . $airflow . " (Warning)";
                }
                if ($powerDrawal >= $thresholds['PowerDrawal']['critical']) {
                    $alertingSensors[] = "PowerDrawal";
                    $alertDetails[] = "Power: " . $powerDrawal . " (Critical)";
                } elseif ($powerDrawal >= $thresholds['PowerDrawal']['warning']) {
                    $alertingSensors[] = "PowerDrawal";
                    $alertDetails[] = "Power: " . $powerDrawal . " (Warning)";
                }
                if ($humidity <= $thresholds['Humidity']['critical']['val1'] || $humidity >= $thresholds['Humidity']['critical']['val2']) {
                    $alertingSensors[] = "Humidity";
                    $alertDetails[] = "Humidity: " . $humidity . " (Critical)";
                } elseif ($humidity <= $thresholds['Humidity']['warning']['val1'] || $humidity >= $thresholds['Humidity']['warning']['val2']) {
                    $alertingSensors[] = "Humidity";
                    $alertDetails[] = "Humidity: " . $humidity . " (Warning)";
                }
                if ($gas >= $thresholds['Gas']['critical']) {
                    $alertingSensors[] = "Gas";
                    $alertDetails[] = "Gas: " . $gas . " (Critical)";
                } elseif ($gas >= $thresholds['Gas']['warning']) {
                    $alertingSensors[] = "Gas";
                    $alertDetails[] = "Gas: " . $gas . " (Warning)";
                }
                if ($vibration >= $thresholds['Vibration']['critical']) {
                    $alertingSensors[] = "Vibration";
                    $alertDetails[] = "Vibration: " . $vibration . " (Critical)";
                } elseif ($vibration >= $thresholds['Vibration']['warning']) {
                    $alertingSensors[] = "Vibration";
                    $alertDetails[] = "Vibration: " . $vibration . " (Warning)";
                }

                $alert_details_str = implode("; ", $alertDetails);
                $alerting_sensors_str = implode(", ", $alertingSensors);

                // Insert into history table
                $history_sql = "INSERT INTO history (server_id, timestamp, Temperature, Airflow, Vibration, Gas, PowerDrawal, Humidity, severity, alert_details, alerting_sensors) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $history_stmt = $conn->prepare($history_sql);
                if ($history_stmt === false) {
                    echo "Error: Could not prepare history statement: " . $conn->error . "\n";
                } else {
                    $history_bindSuccess = $history_stmt->bind_param("sddddddsss", $server_id, $temperature, $airflow, $vibration, $gas, $powerDrawal, $humidity, $severity, $alert_details_str, $alerting_sensors_str);
                    if ($history_bindSuccess === false) {
                        echo "Error: Could not bind history parameters: " . $history_stmt->error . "\n";
                    } else {
                        if ($history_stmt->execute()) {
                            echo "Inserted into history for $server_id with severity: $severity\n";
                        } else {
                            echo "Error inserting into history: " . $history_stmt->error . "\n";
                        }
                    }
                    $history_stmt->close();
                }

            } else {
                echo "Error inserting data: " . $stmt->error . "\n";
            }
        }
        $stmt->close();
    }

    $conn->close();
    sleep(5);
}
?>
