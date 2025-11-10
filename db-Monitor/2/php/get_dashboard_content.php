<?php
// get_dashboard_content.php

// Retrieve the server ID and theme from the GET request
$serverId = isset($_GET['server']) ? htmlspecialchars($_GET['server']) : 'server1'; // Default to server1
$theme = isset($_GET['theme']) ? htmlspecialchars($_GET['theme']) : 'dark'; // Default to 'dark' theme

// --- CONFIGURATION START ---
// IMPORTANT: Customize these values with your Grafana instance details and specific dashboard links.

// Your Grafana base URL
// Example: "http://localhost:3000" or "https://your.grafana.domain.com"
$grafanaInstanceUrl = "http://localhost:3000"; 

// Common parameters for all Grafana iframes (e.g., organization ID, time range)
// These typically remain the same across different panels/servers unless you manage them with variables.
// NOTE: 'theme' is excluded here as it's added dynamically by the getGrafanaIframeSrc function.
// Also, '__feature.dashboardSceneSolo' is a new feature flag from Grafana, keep it if using recent versions.
$grafanaCommonParams = "orgId=1&from=now-1h&to=now&timezone=browser&refresh=5s&__feature.dashboardSceneSolo";


$serverDashboards = [
    'server1' => [
        'charts' => [
            ['title' => 'Temperature (°C) - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 1],
            ['title' => 'Temperature Trend - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 2],
            ['title' => 'Humidity (%) - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 6],
            ['title' => 'Airflow (CFM) - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 3],
            ['title' => 'Power Drawal - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 5],
            ['title' => 'Power Draw (W) - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 7],
            ['title' => 'Vibration - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 8],
            ['title' => 'Gas (PPM) - Alpha', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 4],
        ]
    ],
    'server2' => [
        'charts' => [
            // --- SERVER BETA CHARTS (First 3 from Server Alpha for testing) ---
            ['title' => 'Temperature (°C) - Beta', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 1],
            ['title' => 'Temperature Trend - Beta', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 2],
            ['title' => 'Humidity (%) - Beta', 'dashboardUid' => 'f2cc2fc4-f666-49af-95b8-68c8552ebe4a', 'panelId' => 6],
            // You can add more unique charts for Server Beta here
        ]
    ],
    'server3' => [
        'charts' => [
            // --- SERVER GAMMA CHARTS ---
            // Fill this with the actual dashboard UIDs and panel IDs for Server Gamma
            // Example:
            // ['title' => 'Disk IO - Gamma', 'dashboardUid' => 'your-gamma-dashboard-uid', 'panelId' => 20],
            // ['title' => 'Database Connections - Gamma', 'dashboardUid' => 'your-gamma-dashboard-uid', 'panelId' => 21],
        ]
    ],
    'server4' => [
        'charts' => [
            // --- SERVER DELTA CHARTS ---
            // Fill this with charts for Server Delta
        ]
    ],
    'server5' => [
        'charts' => [
            // --- SERVER EPSILON CHARTS ---
            // Fill this with charts for Server Epsilon
        ]
    ],
    // You can add more server configurations here
];
// --- CONFIGURATION END ---

// Get the charts configuration for the requested server
$chartsToDisplay = $serverDashboards[$serverId]['charts'] ?? [];

// Function to generate a Grafana iframe URL
function getGrafanaIframeSrc($instanceUrl, $dashboardUid, $panelId, $serverId, $theme, $commonParams) {
    // Append a template variable for the server ID if your Grafana dashboard uses one
    // e.g., if you have a Grafana variable named 'server' in your dashboard.
    // Make sure your Grafana dashboard has a variable named 'server'
    // and your panels use it in their queries (e.g., WHERE server_name = '$server').
    $serverVar = "&var-server=" . urlencode($serverId);

    // Construct the full URL
    return "{$instanceUrl}/d-solo/{$dashboardUid}/db-dashboard?{$commonParams}&theme={$theme}&panelId={$panelId}{$serverVar}";
}

?>

<div class="grafana-charts" id="sortable-charts">

    <?php if (empty($chartsToDisplay)): ?>
        <p style="color: var(--text-secondary); text-align: center; grid-column: 1 / -1; padding: 50px;">
            No dashboard charts configured for "<?php echo htmlspecialchars($serverId); ?>".
            Please configure them in `get_dashboard_content.php`.
        </p>
    <?php else: ?>
        <?php foreach ($chartsToDisplay as $chart): ?>
            <div class="grafana-chart" data-size="small">
                <h3><?php echo htmlspecialchars($chart['title']); ?></h3>
                <div class="resizable-container">
                    <div class="loader"></div>
                    <iframe
                        src="<?php echo getGrafanaIframeSrc(
                            $grafanaInstanceUrl,
                            $chart['dashboardUid'],
                            $chart['panelId'],
                            $serverId, // Pass server ID for the Grafana variable
                            $theme,
                            $grafanaCommonParams
                        ); ?>"
                        loading="lazy"
                        frameborder="0"
                        onload="this.previousElementSibling.style.display='none';this.classList.add('loaded');"
                    ></iframe>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>