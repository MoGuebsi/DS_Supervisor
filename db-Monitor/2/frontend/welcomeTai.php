<?php
session_start();

// Check if the supervisor is logged in. If not, redirect to the login page.
if (!isset($_SESSION['supervisor_name'])) {
    header("Location: index.php");
    exit();
}

// Sanitize and retrieve the supervisor's name from the session
$supervisorName = htmlspecialchars($_SESSION['supervisor_name']);

// Clear any previous login error messages from the session
if (isset($_SESSION['login_error'])) {
    unset($_SESSION['login_error']);
}

// Determine the current theme (light/dark) from session, default to 'dark'
$theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'dark';

// Determine the current language from cookie, default to 'en' (English)
$lang = isset($_COOKIE['lang']) ? $_COOKIE['lang'] : 'en';
// Load translation strings from languages.json
$translations = json_decode(file_get_contents('languages.json'), true);
// Get the current language's translations
$currentLang = $translations[$lang];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>DBMonitor Dashboard</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Montserrat:wght@600;700&display=swap"
        rel="stylesheet"
    />
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/hammer.js/2.0.8/hammer.min.js"></script>
    <link rel="stylesheet" href="./welcomeTai.css" />
</head>
<body>
    <!-- Particle background for visual effect -->
    <div id="particle-background">
        <div id="particles"></div>
    </div>

    <!-- Main navigation bar -->
    <div class="nav">
        <div class="logo">
            <img src="../assets/Nouvameq.png" alt="Your Company Logo" style="height: 35px; width: 100px; margin:35px">
            <h4><span class="purple-text">MONITOR</span></h4>
            <!-- Displays the logged-in supervisor's name -->
            <span id="username" class="username">Hello, <?php echo $supervisorName; ?>!</span>
        </div>
        <div class="nav-buttons">
            <!-- Theme toggle button (light/dark mode) -->
            <button class="theme-toggle" title="<?php echo $currentLang['toggleTheme']; ?>">
                <img id="sun-icon" src="../assets/moon.png" alt="Sun Icon" class="theme-icon">
                <img id="moon-icon" src="../assets/brightness.png" alt="Moon Icon" class="theme-icon">
            </button>
            
            <!-- Language toggle button -->
            <button id="language-toggle" class="language-toggle" title="<?php echo $currentLang['toggleLanguage']; ?>">
                <img src="../assets/world.png" alt="World icon" class="language-icon active-icon">
                <span id="language-text"></span>
            </button>
            <!-- Logout button -->
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="refer.php" id="referLinkButton" class="nav-button"  style="margin-right: 10px;"><?php echo $currentLang['referLink'] ?? 'Refer'; ?></a>
            <?php endif; ?>
            <a href="logout.php" class="nav-button logout-button"><?php echo $currentLang['logout']; ?></a>
        </div>
    </div>

    <!-- Alert notification bar, hidden by default, appears for new alerts -->
    <div class="alert-notification-bar" id="alertNotificationBar">
        <span id="alertNotificationText"></span> <?php echo $currentLang['clickForDetails']; ?>
    </div>


    <section class="hero">
        <h1><?php echo $currentLang['systemPerformance']; ?></h1>
        <p><?php echo $currentLang['realtimeMonitoring']; ?></p>
        <!-- Scroll down indicator -->
        <div class="scroll-down">__________</div>
    </section>

    <!-- Welcome alert message, appears briefly on page load -->
    <div id="welcomeAlert"></div>

    <!-- Main dashboard section containing all monitoring content -->
    <section class="dashboard-section">
        <div class="section-header">
            <!-- Title for the current view (Dashboard, Alerts, History) -->
            <h2 id="currentViewTitle">Dashboard Metrics</h2>
            <p>Live data streams from your monitoring systems</p>
            <!-- Sub-navigation for switching between dashboard views -->
            <div class="sub-nav-container">
                <nav class="sub-nav" id="sub-nav">
                    <a href="#" class="sub-nav-link active" data-view="dashboard">Dashboard</a>
                    <a href="#" class="sub-nav-link" data-view="alerts">Alerts</a>
                    <a href="#" class="sub-nav-link" data-view="maintenance-log">Maintenance Log</a>
                    <a href="#" class="sub-nav-link" data-view="history">History</a>
                    <div class="nav-indicator"></div>
                </nav>
            </div>
        </div>
        
        <!-- Wrapper for dashboard content, including sidebar and main content area -->
        <div class="dashboard-content-wrapper" id="dashboard-content-wrapper">
            <!-- Sidebar menu for server selection -->
            <aside class="sidebar-menu" id="sidebar-menu">
                <!-- Button to toggle sidebar collapse/expand -->
                <button class="sidebar-toggle-btn" id="sidebar-toggle-btn" title="Toggle Sidebar">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucude-chevron-right"><path d="m9 18 6-6-6-6"/></svg>
                </button>
                <h3>Select Server</h3>
                <ul id="server-list">
                    <!-- List of servers, dynamically updated -->
                    <li class="server-item active" data-server-id="server1">
                        <img class="server-icon" src="../assets/server.png" alt=""> <span class="server-name">Server Alpha (Current)</span>
                    </li>
                    <li class="server-item" data-server-id="server2">
                        <img class="server-icon" src="../assets/server.png" alt=""> <span class="server-name">Server Beta</span>
                    </li>
                    <li class="server-item" data-server-id="server3">
                        <img class="server-icon" src="../assets/server.png" alt=""> <span class="server-name">Server Gamma</span>
                    </li>
                    <li class="server-item" data-server-id="server4">
                        <img class="server-icon" src="../assets/server.png" alt=""> <span class="server-name">Server Delta</span>
                    </li>
                    <li class="server-item" data-server-id="server5">
                        <img class="server-icon" src="../assets/server.png" alt=""> <span class="server-name">Server Epsilon</span>
                    </li>
                </ul>
            </aside>

            <!-- Container for Grafana charts (dashboard view) -->
            <div id="dashboard-charts-container" class="grafana-charts">
                <div class="loader-overlay">
                    <div class="loader"></div>
                    <p>Loading dashboard...</p>
                </div>
            </div>

            <!-- Container for Alerts and Predictions (alerts view) -->
            <div id="alerts-and-predictions-container" class="alerts-and-predictions-container">
                <!-- Alerts Frame: displays a list of recent system alerts -->
                <div class="alert-frame">
                    <h3 class="frame-header" data-lang-key="systemAlerts">System Alerts</h3>
                    <div class="frame-content" id="alert-logs-container-new">
                        <div class="loader-overlay" id="alert-logs-loader-overlay-new">
                            <div class="loader"></div>
                            <p data-lang-key="loadingAlertLogs">Loading alert logs...</p>
                        </div>
                    </div>
                </div>
                <!-- Predictions Frame: displays AI-driven predictions -->
                <div class="predictions-frame">
                    <h3 class="frame-header">AI Predictions
                        <button id="refreshPredictionsBtn" style="background: none; border: none; cursor: pointer; float: right; color: var(--primary-accent); font-size: 1em; opacity: 0.7; transition: opacity 0.3s ease;" title="Refresh Predictions">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucude-rotate-cw"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                        </button>
                    </h3>
                    <div class="frame-content" id="predictions-container-new">
                        <div class="loader-overlay" id="predictions-loader-overlay-new">
                            <div class="loader"></div>
                            <p>Loading predictions...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Maintenance Log Container (new view) -->
            <div id="maintenance-log-container" class="alert-log-list" style="display: none;">
                <div class="loader-overlay" id="maintenance-log-loader-overlay">
                    <div class="loader"></div>
                    <p data-lang-key="loadingMaintenanceLogs">Loading maintenance logs...</p>
                </div>
                <p class="no-alerts-message" id="no-maintenance-logs-message" style="display: none;" data-lang-key="noAlertLogsFound">No maintenance logs found.</p>
            </div>

            <!-- Log History Container (history view) -->
            <div id="log-history-container" class="log-history-container" style="display: none;">
                <!-- Filters for log history -->
                <div class="filters" id="logFilters">
                    <div class="filter-row" style="justify-content: flex-end; gap: 10px;">
                        <button id="refreshLogHistoryBtn">Refresh History</button>
                        <button id="toggleLogFilters">Hide Filters</button>
                    </div>
                    <div class="filter-controls">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="logServerFilter">Server:</label>
                                <select id="logServerFilter">
                                    <option value="">All Servers</option>
                                    <option value="server1">Server Alpha</option>
                                    <option value="server2">Server Beta</option>
                                    <option value="server3">Server Gamma</option>
                                    <option value="server4">Server Delta</option>
                                    <option value="server5">Server Epsilon</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="logStartDate">Start Date:</label>
                                <input type="date" id="logStartDate">
                            </div>
                            <div class="filter-group">
                                <label for="logEndDate">End Date:</label>
                                <input type="date" id="logEndDate">
                            </div>
                            <div class="filter-group">
                                <label for="logStatusFilter">Status:</label>
                                <select id="logStatusFilter">
                                    <option value="">All</option>
                                    <option value="normal">Normal</option>
                                    <option value="warning">Warning</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="minTemperature">Min Temp (°C):</label>
                                <input type="number" id="minTemperature" placeholder="e.g., 20">
                            </div>
                            <div class="filter-group">
                                <label for="maxTemperature">Max Temp (°C):</label>
                                <input type="number" id="maxTemperature" placeholder="e.g., 25">
                            </div>
                            <div class="filter-group">
                                <label for="minHumidity">Min Humidity (%):</label>
                                <input type="number" id="minHumidity" placeholder="e.g., 30">
                            </div>
                            <div class="filter-group">
                                <label for="maxHumidity">Max Humidity (%):</label>
                                <input type="number" id="maxHumidity" placeholder="e.g., 70">
                            </div>
                        </div>
                        
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="minAirflow">Min Airflow:</label>
                                <input type="number" id="minAirflow" placeholder="e.g., 100">
                            </div>
                            <div class="filter-group">
                                <label for="maxAirflow">Max Airflow:</label>
                                <input type="number" id="maxAirflow" placeholder="e.g., 200">
                            </div>
                            <div class="filter-group">
                                <label for="minPowerDrawal">Min Power Drawal:</label>
                                <input type="number" id="minPowerDrawal" placeholder="e.g., 400">
                            </div>
                            <div class="filter-group">
                                <label for="maxPowerDrawal">Max Power Drawal:</label>
                                <input type="number" id="maxPowerDrawal" placeholder="e.g., 700">
                            </div>
                        </div>
                        
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="minVibration">Min Vibration:</label>
                                <input type="number" id="minVibration" placeholder="e.g., 10">
                            </div>
                            <div class="filter-group">
                                <label for="maxVibration">Max Vibration:</label>
                                <input type="number" id="maxVibration" placeholder="e.g., 30">
                            </div>
                            <div class="filter-group">
                                <label for="minGas">Min Gas:</label>
                                <input type="number" id="minGas" placeholder="e.g., 5">
                            </div>
                            <div class="filter-group">
                                <label for="maxGas">Max Gas:</label>
                                <input type="number" id="maxGas" placeholder="e.g., 20">
                            </div>
                        </div>
                        
                        <div class="filter-row" style="justify-content: center;">
                            <button id="applyLogFilters">Apply Filters</button>
                        </div>
                    </div>
                </div>
                <div id="logHistoryTableWrapper" style="position: relative; flex-grow: 1;">
                    <div id="logHistoryTableContainer" class="logs-table-wrapper">
                        <div class="loader-overlay" id="logHistoryLoaderOverlay" style="display: none;">
                            <div class="loader"></div>
                            <p>Loading log history...</p>
                        </div>
                        <p class="no-logs-message">No logs to display yet.</p>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <script>
        // PHP variables passed to JavaScript
        const supervisorName = "<?php echo $supervisorName; ?>"; // Supervisor's name for display
        const translations = <?php echo json_encode($translations); ?>; // All translation strings
        let currentLangCode = "<?php echo $lang; ?>"; // Current language code

        let currentServerId = 'server1'; // Default server ID
        let alertTimeout; // Timeout for hiding alert notification bar
        let lastAlertTimestamp = null; // Stores timestamp of the last displayed alert
        let currentPage = 1; // Stores the current page for log history
        let isSidebarCollapsed = false; // State for sidebar collapse
        let sortableInstance;

        // DOM element references
        let body;
        let themeToggle;
        let sunIcon;
        let moonIcon;
        let welcomeAlert;
        let usernameSpan;
        let languageToggle;
        let languageTextSpan;
        let sidebarMenu;
        let dashboardContentWrapper;
        let dashboardChartsContainer;
        let alertNotificationBar;
        let alertNotificationText;
        let subNav;
        let navLinks;
        let navIndicator;
        let alertLogsContainer;
        let maintenanceLogContainer;
        let maintenanceLogLoaderOverlay;
        let noMaintenanceLogsMessage;
        let logHistoryContainer;
        let alertsAndPredictionsContainer;
        let currentViewTitle;
        let alertLogsLoaderOverlay;
        let logHistoryLoaderOverlay;
        let logHistoryTableContainer;
        let logServerFilterSelect;
        let logStartDateInput;
        let logEndDateInput;
        let logStatusFilterSelect;
        let applyLogFiltersBtn;
        let logFiltersDiv;
        let toggleLogFiltersBtn;
        let minTemperatureInput;
        let maxTemperatureInput;
        let minAirflowInput;
        let maxAirflowInput;
        let minVibrationInput;
        let maxVibrationInput;
        let minGasInput;
        let maxGasInput;
        let minPowerDrawalInput;
        let maxPowerDrawalInput;
        let minHumidityInput;
        let maxHumidityInput;
        let serverList;
        let sidebarToggleBtn; // Declare sidebarToggleBtn here
        let refreshPredictionsBtn; // Declare refreshPredictionsBtn here

        /**
         * updateTextContent
         * Updates all dynamic text content on the page based on the current language.
         */
        function updateTextContent() {
            const langData = translations[currentLangCode]; // Get translations for the active language

            // Update various text elements using translation data
            if (welcomeAlert) welcomeAlert.textContent = langData.systemReady.replace('{supervisorName}', supervisorName.toUpperCase());
            if (usernameSpan) usernameSpan.textContent = langData.hello.replace('{supervisorName}', supervisorName);
            if (document.querySelector('.logout-button')) document.querySelector('.logout-button').textContent = langData.logout;
            if (document.querySelector('.theme-toggle')) document.querySelector('.theme-toggle').title = langData.toggleTheme;
            if (languageToggle) languageToggle.title = langData.toggleLanguage;
            if (document.querySelector('.hero h1')) document.querySelector('.hero h1').textContent = langData.systemPerformance;
            if (document.querySelector('.hero p')) document.querySelector('.hero p').textContent = langData.realtimeMonitoring;
            if (document.getElementById('currentViewTitle')) document.getElementById('currentViewTitle').textContent = langData.dashboardTitle;
            if (document.querySelector('.section-header p')) document.querySelector('.section-header p').textContent = langData.dashboardSubtitle;
            if (document.querySelector('.sub-nav-link[data-view="dashboard"]')) document.querySelector('.sub-nav-link[data-view="dashboard"]').textContent = langData.dashboardNavLink;
            if (document.querySelector('.sub-nav-link[data-view="alerts"]')) document.querySelector('.sub-nav-link[data-view="alerts"]').textContent = langData.alertsNavLink;
            if (document.querySelector('.sub-nav-link[data-view="maintenance-log"]')) document.querySelector('.sub-nav-link[data-view="maintenance-log"]').textContent = langData.maintenanceLogNavLink;
            if (document.querySelector('.sub-nav-link[data-view="history"]')) document.querySelector('.sub-nav-link[data-view="history"]').textContent = langData.historyNavLink;
            if (document.querySelector('#sidebar-menu h3')) document.querySelector('#sidebar-menu h3').textContent = langData.selectServer;

            // Update server names in the sidebar
            if (document.querySelector('.server-item[data-server-id="server1"] .server-name')) document.querySelector('.server-item[data-server-id="server1"] .server-name').textContent = langData.serverAlpha;
            if (document.querySelector('.server-item[data-server-id="server2"] .server-name')) document.querySelector('.server-item[data-server-id="server2"] .server-name').textContent = langData.serverBeta;
            if (document.querySelector('.server-item[data-server-id="server3"] .server-name')) document.querySelector('.server-item[data-server-id="server3"] .server-name').textContent = langData.serverGamma;
            if (document.querySelector('.server-item[data-server-id="server4"] .server-name')) document.querySelector('.server-item[data-server-id="server4"] .server-name').textContent = langData.serverDelta;
            if (document.querySelector('.server-item[data-server-id="server5"] .server-name')) document.querySelector('.server-item[data-server-id="server5"] .server-name').textContent = langData.serverEpsilon;

            // Update loader and frame header texts
            if (document.querySelector('#dashboard-charts-container .loader-overlay p')) document.querySelector('#dashboard-charts-container .loader-overlay p').textContent = langData.loadingDashboard;
            if (document.querySelector('.alert-frame .frame-header')) document.querySelector('.alert-frame .frame-header').textContent = langData.systemAlerts;
            if (document.querySelector('#alert-logs-loader-overlay-new p')) document.querySelector('#alert-logs-loader-overlay-new p').textContent = langData.loadingAlertLogs;
            if (document.querySelector('#maintenance-log-loader-overlay p')) document.querySelector('#maintenance-log-loader-overlay p').textContent = langData.loadingMaintenanceLogs;
            if (document.querySelector('#logHistoryLoaderOverlay p')) document.querySelector('#logHistoryLoaderOverlay p').textContent = langData.loadingLogHistory;

            // Update filter labels and buttons for log history
            if (document.getElementById('refreshLogHistoryBtn')) document.getElementById('refreshLogHistoryBtn').textContent = langData.refreshHistory;
            if (document.getElementById('toggleLogFilters')) document.getElementById('toggleLogFilters').textContent = langData.hideFilters;
            if (document.getElementById('logServerFilter option[value=""]')) document.getElementById('logServerFilter').options[0].textContent = langData.allServers;
            if (document.querySelector('label[for="logStartDate"]')) document.querySelector('label[for="logStartDate"]').textContent = langData.startDate;
            if (document.querySelector('label[for="logEndDate"]')) document.querySelector('label[for="logEndDate"]').textContent = langData.endDate;
            if (document.querySelector('label[for="logStatusFilter"]')) document.querySelector('label[for="logStatusFilter"]').textContent = langData.status;
            if (document.getElementById('logStatusFilter')) {
                document.getElementById('logStatusFilter').options[0].textContent = langData.all;
                document.getElementById('logStatusFilter').options[1].textContent = langData.normal;
                document.getElementById('logStatusFilter').options[2].textContent = langData.warning;
                document.getElementById('logStatusFilter').options[3].textContent = langData.critical;
            }
            if (document.querySelector('label[for="minTemperature"]')) document.querySelector('label[for="minTemperature"]').textContent = langData.minTemp;
            if (document.querySelector('label[for="maxTemperature"]')) document.querySelector('label[for="maxTemperature"]').textContent = langData.maxTemp;
            if (document.querySelector('label[for="minHumidity"]')) document.querySelector('label[for="minHumidity"]').textContent = langData.minHumidity;
            if (document.querySelector('label[for="maxHumidity"]')) document.querySelector('label[for="maxHumidity"]').textContent = langData.maxHumidity;
            if (document.querySelector('label[for="minAirflow"]')) document.querySelector('label[for="minAirflow"]').textContent = langData.minAirflow;
            if (document.querySelector('label[for="maxAirflow"]')) document.querySelector('label[for="maxAirflow"]').textContent = langData.maxAirflow;
            if (document.querySelector('label[for="minVibration"]')) document.querySelector('label[for="minVibration"]').textContent = langData.minVibration;
            if (document.querySelector('label[for="maxVibration"]')) document.querySelector('label[for="maxVibration"]').textContent = langData.maxVibration;
            if (document.querySelector('label[for="minGas"]')) document.querySelector('label[for="minGas"]').textContent = langData.minGas;
            if (document.querySelector('label[for="maxGas"]')) document.querySelector('label[for="maxGas"]').textContent = langData.maxGas;
            if (document.querySelector('label[for="minPowerDrawal"]')) document.querySelector('label[for="minPowerDrawal"]').textContent = langData.minPowerDrawal;
            if (document.querySelector('label[for="maxPowerDrawal"]')) document.querySelector('label[for="maxPowerDrawal"]').textContent = langData.maxPowerDrawal;
            if (document.querySelector('label[for="minHumidity"]')) document.querySelector('label[for="minHumidity"]').textContent = langData.minHumidity;
            if (document.querySelector('label[for="maxHumidity"]')) document.querySelector('label[for="maxHumidity"]').textContent = langData.maxHumidity;
            if (document.getElementById('applyLogFilters')) document.getElementById('applyLogFilters').textContent = langData.applyFilters;

            // Update table headers for log history
            const tableHeaders = document.querySelectorAll('.logs-table th');
            if (tableHeaders.length > 0) {
                tableHeaders[0].textContent = langData.timestamp;
                tableHeaders[1].textContent = langData.server;
                tableHeaders[2].textContent = langData.temperature;
                tableHeaders[3].textContent = langData.airflow;
                tableHeaders[4].textContent = langData.vibration;
                tableHeaders[5].textContent = langData.gas;
                tableHeaders[6].textContent = langData.powerDrawal;
                tableHeaders[7].textContent = langData.humidity;
                tableHeaders[8].textContent = langData.severity;
                tableHeaders[9].textContent = langData.alertDetails;
            }
            if (languageTextSpan) languageTextSpan.textContent = currentLangCode.toUpperCase();
            if (document.getElementById('logHistoryTableContainer')?.querySelector('.pagination-controls button:first-child')) {
                document.getElementById('logHistoryTableContainer').querySelector('.pagination-controls button:first-child').textContent = langData.previous;
            }
            if (document.getElementById('logHistoryTableContainer')?.querySelector('.pagination-controls button:last-child')) {
                document.getElementById('logHistoryTableContainer').querySelector('.pagination-controls button:last-child').textContent = langData.next;
            }
        }

        // Navbar scroll effect: adds 'scrolled' class when scrolled down
        const navbar = document.querySelector(".nav");
        window.addEventListener("scroll", () => {
            if (window.scrollY > 50) {
                navbar.classList.add("scrolled");
            } else {
                navbar.classList.remove("scrolled");
            }
        });

        /**
         * initializeSortable
         * Initializes the Sortable.js library for drag-and-drop reordering of dashboard charts.
         */
        function initializeSortable() {
            if (sortableInstance) {
                sortableInstance.destroy(); // Destroy existing instance if any
            }
            const sortableChartsElement = document.getElementById("sortable-charts"); 
            if (sortableChartsElement) {
                sortableInstance = new Sortable(sortableChartsElement, {
                    animation: 300, // Animation speed
                    ghostClass: "sortable-ghost", // Class for the ghost element
                    forceFallback: true, // Force fallback for older browsers
                    onStart: () => {
                        document.body.style.cursor = "grabbing"; // Change cursor on drag start
                    },
                    onEnd: () => {
                        document.body.style.cursor = ""; // Reset cursor on drag end
                    }
                });
            }
        }


        // Event listener for server list clicks: switches active server and reloads relevant data
        // This listener needs to be defined after serverList is assigned in DOMContentLoaded
        function addServerListListener() {
            if (serverList) {
                serverList.addEventListener('click', (event) => {
                    const clickedItem = event.target.closest('.server-item');
                    if (clickedItem && !clickedItem.classList.contains('active')) {
                        const activeItem = document.querySelector('.server-item.active');
                        if (activeItem) {
                            activeItem.classList.remove('active'); // Deactivate previous server
                        }
                        clickedItem.classList.add('active'); // Activate new server
                        currentServerId = clickedItem.dataset.serverId; // Update current server ID
                        
                        // Reload content based on the current active view
                        const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                        if (currentView === 'dashboard') {
                            loadDashboard(currentServerId);
                        } else if (currentView === 'alerts') {
                            loadAlertLogs(currentServerId);
                            updatePredictions(currentServerId);
                        } else if (currentView === 'maintenance-log') {
                            loadMaintenanceLogs(currentServerId);
                        } else if (currentView === 'history') {
                    loadLogHistory(1);
                        }
                    }
                });
            }
        }

        // Event listener for sidebar toggle button: collapses/expands sidebar
        // This listener needs to be defined after sidebarToggleBtn is assigned in DOMContentLoaded
        function addSidebarToggleListener() {
            if (sidebarToggleBtn) {
                sidebarToggleBtn.addEventListener('click', () => {
                    const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                    // Only allow collapse/expand in dashboard or alerts view
                    if (currentView === 'dashboard' || currentView === 'alerts' || currentView === 'maintenance-log') {
                        isSidebarCollapsed = !isSidebarCollapsed; // Toggle state
                        sidebarMenu.classList.toggle('collapsed', isSidebarCollapsed); // Apply collapsed class
                        dashboardContentWrapper.classList.toggle('sidebar-collapsed', isSidebarCollapsed); // Adjust grid layout
                        dashboardContentWrapper.style.gridTemplateColumns = isSidebarCollapsed ? '80px 1fr' : '250px 1fr'; // Set grid columns
                    }
                });
            }
        }


        /**
         * loadDashboard
         * Fetches and displays Grafana dashboard content for the selected server.
         * Includes loading animations and initializes Sortable.js.
         * @param {string} serverId - The ID of the server to load dashboard for.
         */
        async function loadDashboard(serverId) {
            // Show loading overlay
            if (dashboardChartsContainer) {
                dashboardChartsContainer.innerHTML = `
                    <div class="loader-overlay">
                        <div class="loader"></div>
                        <p>Loading dashboard for ${serverId}...</p>
                    </div>
                `;
            }
            const currentTheme = body.classList.contains('light-mode') ? 'light' : 'dark';

            try {
                // Fetch dashboard content from PHP backend
                const response = await fetch(`../php/get_dashboard_content.php?server=${serverId}&theme=${currentTheme}`);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const htmlContent = await response.text();
                if (dashboardChartsContainer) {
                    dashboardChartsContainer.innerHTML = htmlContent; // Insert fetched HTML
                }

                initializeSortable(); // Re-initialize Sortable.js for new content

                // Handle iframe loading: hide loader and show iframe when loaded
                document.querySelectorAll("#dashboard-charts-container .resizable-container iframe").forEach(iframe => {
                    iframe.onload = function() {
                        if (this.previousElementSibling) {
                            this.previousElementSibling.style.display='none'; // Hide loader
                        }
                        this.classList.add('loaded'); // Add 'loaded' class to show iframe
                    };
                });

                // Apply fade-in animation to charts
                document.querySelectorAll("#dashboard-charts-container .grafana-chart, #dashboard-charts-container .ai-panel").forEach((chart, index) => {
                    chart.style.opacity = "0";
                    chart.style.transform = "translateY(20px)";
                    chart.style.animation = `fadeIn 0.5s ease forwards ${index * 0.1}s`;
                });

                updatePredictions(serverId); // Update AI predictions for the new server

            } catch (error) {
                console.error('Error loading dashboard content:', error);
                if (dashboardChartsContainer) {
                    dashboardChartsContainer.innerHTML = `<p style="color: var(--primary-accent); text-align: center; padding: 50px;">Failed to load dashboard for ${serverId}. Please check server configuration and network. Error: ${error.message}</p>`;
                }
            }
        }

        /**
         * updatePredictions
         * Fetches and displays AI-driven predictions for the selected server.
         * @param {string} serverId - The ID of the server to get predictions for.
         */
        async function updatePredictions(serverId = currentServerId) {
            const predictionsContainer = document.getElementById('predictions-container-new');
            const predictionsLoader = document.getElementById('predictions-loader-overlay-new');
            
            if (predictionsLoader) predictionsLoader.style.display = 'flex'; // Show loader

            try {
                // Fetch predictions from PHP backend
                const response = await fetch(`../php/predict.php?server=${serverId}`); 
                if (!response.ok) {
                    throw new Error('Network response was not ok ' + response.statusText);
                }
                const data = await response.json();

                if (data.error) {
                    if (predictionsContainer) predictionsContainer.innerHTML = `<span style="color: var(--primary-accent);">Error: ${htmlspecialchars(data.error)}</span>`;
                    console.error('API Error:', data.error);
                    return;
                }
                const predictions = data.predictions;
                const alerts = data.alerts || [];

                // Display predictions and any associated alerts
                if (predictionsContainer) {
                    predictionsContainer.innerHTML = `
                        <div class="alert-log-item">
                        Predicted Temperature: ${predictions.temperature ? predictions.temperature.toFixed(1) : 'N/A'}°C in 30 min<br>
                        Predicted Humidity: ${predictions.humidity ? predictions.humidity.toFixed(1) : 'N/A'}% in 30 min
                        ${alerts.length > 0 ? '<br><span class="alert">' + alerts.map(alert => htmlspecialchars(alert)).join("<br>") + '</span>' : ''}
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Prediction fetch error:', error);
                if (predictionsContainer) predictionsContainer.innerHTML = `<span style="color: var(--primary-accent);">Error loading predictions. Check console.</span>`;
            } finally {
                if (predictionsLoader) predictionsLoader.style.display = 'none'; // Hide loader
            }
        }

        /**
         * htmlspecialchars
         * Escapes HTML special characters in a string to prevent XSS attacks.
         * @param {string} str - The string to escape.
         * @returns {string} The escaped string.
         */
        function htmlspecialchars(str) {
            let div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        }

        /**
         * applyTheme
         * Applies the selected theme (light or dark) to the body and updates theme icons.
         * @param {boolean} isLightMode - True for light mode, false for dark mode.
         */
        function applyTheme(isLightMode) {
            if (body) {
                if (isLightMode) {
                    body.classList.add('light-mode');
                    if (sunIcon) sunIcon.classList.add('active-icon');
                    if (moonIcon) moonIcon.classList.remove('active-icon');
                    localStorage.setItem('theme', 'light');
                } else {
                    body.classList.remove('light-mode');
                    if (moonIcon) moonIcon.classList.add('active-icon');
                    if (sunIcon) sunIcon.classList.remove('active-icon');
                    localStorage.setItem('theme', 'dark');
                }
            }
        }

        /**
         * updateAlertNotificationBar
         * Fetches the latest alert and displays a notification bar if a new alert is found.
         */

       /**
 * updateAlertNotificationBar
 * Fetches the latest alert and displays a notification bar if a new alert is found.
 */
async function updateAlertNotificationBar() {
    try {
        // Fetch only the latest UNHANDLED alert for the current server
        const response = await fetch(`../php/get_alerts.php?limit=1&is_handled=false`);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();

        if (data.alerts && data.alerts.length > 0) {
            const latestAlert = data.alerts[0];

            // Only update if it's a new alert
            if (latestAlert.timestamp !== lastAlertTimestamp) {
                lastAlertTimestamp = latestAlert.timestamp; // Update last alert timestamp

                // Map server IDs to display names
                const serverNames = {
                    'server1': 'Server Alpha',
                    'server2': 'Server Beta',
                    'server3': 'Server Gamma',
                    'server4': 'Server Delta',
                    'server5': 'Server Epsilon'
                };

                // Get the server name or use the ID if not found in the mapping
                const serverName = serverNames[latestAlert.server_id] || latestAlert.server_id;

                // Populate notification bar with alert details including server name
                if (alertNotificationText) {
                    alertNotificationText.textContent = translations[currentLangCode].alertNotification      
                        .replace('{serverName}', serverName)
                        .replace('{severity}', latestAlert.severity.toUpperCase())
                        .replace('{sensor}', htmlspecialchars(latestAlert.sensor))
                        .replace('{value}', htmlspecialchars(latestAlert.value))
                        .replace('{timestamp}', htmlspecialchars(latestAlert.timestamp));
                }
                if (alertNotificationBar) {
                    alertNotificationBar.classList.remove('warning', 'critical'); // Remove previous severity classes
                    alertNotificationBar.classList.add(latestAlert.severity.toLowerCase()); // Add current severity class
                    alertNotificationBar.style.display = 'block'; // Show notification bar
                }
                if (body) body.classList.add('alert-bar-active'); // Adjust body padding

                // Clear any existing timeout and set a new one to hide the bar
                if (alertTimeout) {
                    clearTimeout(alertTimeout);
                }
                alertTimeout = setTimeout(() => {
                    if (alertNotificationBar) alertNotificationBar.style.display = 'none';
                    if (body) body.classList.remove('alert-bar-active');
                }, 15000); // Hide after 15 seconds
            }
        } else {
            // Hide notification bar if no alerts
            if (alertNotificationBar) alertNotificationBar.style.display = 'none';
            if (body) body.classList.remove('alert-bar-active');
            lastAlertTimestamp = null; // Reset last alert timestamp
        }
    } catch (error) {
        console.error("Error updating alert notification bar:", error);
        if (alertNotificationBar) alertNotificationBar.style.display = 'none';
        if (body) body.classList.remove('alert-bar-active');
    }
}
        async function loadAlertLogs(serverId = currentServerId) {
            if (alertLogsLoaderOverlay) alertLogsLoaderOverlay.style.display = 'flex'; // Show loader
            try {
                // Fetch only UNHANDLED alerts for the current server
                const response = await fetch(`../php/get_alerts.php?server_id=${serverId}&is_handled=false`);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const data = await response.json();
                const alerts = data.alerts || [];

                if (alertLogsContainer) alertLogsContainer.innerHTML = ''; // Clear existing logs

                if (alerts.length === 0) {
                    if (alertLogsContainer) alertLogsContainer.innerHTML = '<p class="no-alerts-message">No alert logs found.</p>';
                } else {
                    // Render each alert log item
                    alerts.forEach(alert => {
                        const alertClass = alert.severity.toLowerCase();
                        const alertDiv = document.createElement('div');
                        alertDiv.className = `alert-log-item ${alertClass}`;
                        alertDiv.innerHTML = `
                            <span class="timestamp">${htmlspecialchars(alert.timestamp)}</span>
                            <span class="details"><strong>Sensor:</strong> ${htmlspecialchars(alert.sensor)}, <strong>Value:</strong> ${htmlspecialchars(alert.value)}</span>
                            <span class="severity ${alertClass}">Severity: ${htmlspecialchars(alert.severity)}</span>
                        `;
                        if (alertLogsContainer) alertLogsContainer.appendChild(alertDiv); // Append to maintain chronological order
                    });
                }
            } catch (error) {
                console.error("Error loading alert logs:", error);
                if (alertLogsContainer) alertLogsContainer.innerHTML = `<p class="no-alerts-message" style="color: var(--critical-color);">Failed to load alert logs.</p>`;
            } finally {
                if (alertLogsLoaderOverlay) alertLogsLoaderOverlay.style.display = 'none'; // Hide loader
            }
        }

        /**
         * loadMaintenanceLogs
         * Fetches and displays ALL alert logs (handled and unhandled) for the selected server,
         * with a "Mark as Handled" button for unhandled alerts.
         * @param {string} serverId - The ID of the server to load maintenance logs for.
         */
        async function loadMaintenanceLogs(serverId = currentServerId) {
            if (maintenanceLogLoaderOverlay) maintenanceLogLoaderOverlay.style.display = 'flex'; // Show loader
            if (noMaintenanceLogsMessage) noMaintenanceLogsMessage.style.display = 'none'; // Hide no logs message initially
            if (maintenanceLogContainer) maintenanceLogContainer.innerHTML = ''; // Clear existing logs

            try {
                // Fetch ALL alerts for the current server
                const response = await fetch(`../php/get_alerts.php?server_id=${serverId}&is_handled=all`);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const data = await response.json();
                const alerts = data.alerts || [];

                if (alerts.length === 0) {
                    if (noMaintenanceLogsMessage) {
                        noMaintenanceLogsMessage.style.display = 'block';
                        if (maintenanceLogContainer) maintenanceLogContainer.appendChild(noMaintenanceLogsMessage);
                    }
                } else {
                    alerts.forEach(alert => {
                        const alertClass = alert.severity.toLowerCase();
                        const isHandled = alert.is_handled === '1' || alert.is_handled === true; // Check boolean or string '1'
                        const handledBy = htmlspecialchars(alert.handled_by || 'N/A');
                        const handledAt = htmlspecialchars(alert.handled_at || 'N/A');

                        const alertDiv = document.createElement('div');
                        alertDiv.className = `alert-log-item ${alertClass}`;
                        alertDiv.innerHTML = `
                            <span class="timestamp">${htmlspecialchars(alert.timestamp)}</span>
                            <span class="details"><strong>Sensor:</b> ${htmlspecialchars(alert.sensor)}, <strong>Value:</strong> ${htmlspecialchars(alert.value)}</span>
                            <span class="severity ${alertClass}">Severity: ${htmlspecialchars(alert.severity)}</span>
                            <span class="status"><strong>Status:</strong> ${isHandled ? 'Handled' : 'Unhandled'}</span>
                            ${isHandled ? `<span class="handled-info"><strong>Handled By:</strong> ${handledBy}, <strong>At:</strong> ${handledAt}</span>` : ''}
                            ${!isHandled ? `<button class="mark-as-handled-btn" data-alert-id="${alert.id}">Mark as Handled</button>` : ''}
                        `;
                        if (maintenanceLogContainer) maintenanceLogContainer.appendChild(alertDiv);
                    });

                    // Add event listeners for "Mark as Handled" buttons
                    if (maintenanceLogContainer) {
                        maintenanceLogContainer.querySelectorAll('.mark-as-handled-btn').forEach(button => {
                            button.addEventListener('click', async (event) => {
                                const alertId = event.target.dataset.alertId;
                                const supervisor = supervisorName; // Use the logged-in supervisor's name

                                try {
                                    const response = await fetch('../php/handle_alert.php', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/x-www-form-urlencoded',
                                        },
                                        body: `alert_id=${alertId}&supervisor_name=${encodeURIComponent(supervisor)}`
                                    });

                                    const result = await response.json();
                                    if (result.success) {
                                        // Use a custom message box instead of alert()
                                        // alert('Alert marked as handled successfully!'); 
                                        console.log('Alert marked as handled successfully!');
                                        loadMaintenanceLogs(currentServerId); // Refresh maintenance log
                                        loadAlertLogs(currentServerId); // Refresh main alerts view
                                        updateAlertNotificationBar(); // Update notification bar
                                    } else {
                                        // Use a custom message box instead of alert()
                                        // alert('Error marking alert as handled: ' + result.message);
                                        console.error('Error marking alert as handled: ' + result.message);
                                    }
                                } catch (error) {
                                    console.error('Error handling alert:', error);
                                    // Use a custom message box instead of alert()
                                    // alert('Network error while marking alert as handled.');
                                    console.error('Network error while marking alert as handled.');
                                }
                            });
                        });
                    }
                }
            } catch (error) {
                console.error("Error loading maintenance logs:", error);
                if (maintenanceLogContainer) maintenanceLogContainer.innerHTML = `<p class="no-alerts-message" style="color: var(--critical-color);">Failed to load maintenance logs.</p>`;
            } finally {
                if (maintenanceLogLoaderOverlay) maintenanceLogLoaderOverlay.style.display = 'none'; // Hide loader
            }
        }

        /**
         * renderPaginationControls
         * Renders pagination buttons for the log history table.
         * @param {number} totalPages - The total number of pages available.
         * @param {number} currentPage - The current active page.
         */
        function renderPaginationControls(totalPages, currentPage) {
            const paginationContainer = logHistoryTableContainer ? logHistoryTableContainer.querySelector('.pagination-controls') : null;
            if (!paginationContainer) return;

            paginationContainer.innerHTML = ''; // Clear existing controls

            if (totalPages <= 1) {
                return; // No pagination needed for 1 or fewer pages
            }

            // Previous button
            const prevButton = document.createElement('button');
            prevButton.textContent = translations[currentLangCode].previous || 'Previous';
            prevButton.disabled = currentPage === 1;
            prevButton.addEventListener('click', () => loadLogHistory(currentPage - 1));
            paginationContainer.appendChild(prevButton);

            // Page numbers
            const maxPageButtons = 5; // Max number of page buttons to display
            let startPage = Math.max(1, currentPage - Math.floor(maxPageButtons / 2));
            let endPage = Math.min(totalPages, startPage + maxPageButtons - 1);

            if (endPage - startPage + 1 < maxPageButtons) {
                startPage = Math.max(1, endPage - maxPageButtons + 1);
            }

            for (let i = startPage; i <= endPage; i++) {
                const pageButton = document.createElement('button');
                pageButton.textContent = i;
                pageButton.classList.toggle('active', i === currentPage);
                pageButton.addEventListener('click', () => loadLogHistory(i));
                paginationContainer.appendChild(pageButton);
            }

            // Next button
            const nextButton = document.createElement('button');
            nextButton.textContent = translations[currentLangCode].next || 'Next';
            nextButton.disabled = currentPage === totalPages;
            nextButton.addEventListener('click', () => loadLogHistory(currentPage + 1));
            paginationContainer.appendChild(nextButton);
        }


        async function loadLogHistory(page = 1) {
            if (logHistoryLoaderOverlay) {
                logHistoryLoaderOverlay.style.display = 'flex'; // Show loader
            }
            try {
                let url = '../php/get_logs.php'; // Endpoint for fetching logs
                const params = new URLSearchParams();

                // Add server filter (either selected from dropdown or current active server)
                const selectedServer = logServerFilterSelect ? logServerFilterSelect.value : currentServerId;
                if (selectedServer) {
                    params.append('server_id', selectedServer);
                }
                
                params.append('page', page); // Use the 'page' parameter directly
                params.append('limit', 20); // Fixed limit of 20 items per page
                params.append('cache_bust', new Date().getTime()); // Cache busting

                // Add date range filters
                if (logStartDateInput && logStartDateInput.value) params.append('start_date', logStartDateInput.value);
                if (logEndDateInput && logEndDateInput.value) params.append('end_date', logEndDateInput.value);
                
                // Add other filter parameters
                if (logStatusFilterSelect && logStatusFilterSelect.value) params.append('status', logStatusFilterSelect.value);
                if (minTemperatureInput && minTemperatureInput.value) params.append('min_temp', minTemperatureInput.value);
                if (maxTemperatureInput && maxTemperatureInput.value) params.append('max_temp', maxTemperatureInput.value);
                if (minAirflowInput && minAirflowInput.value) params.append('min_airflow', minAirflowInput.value);
                if (maxAirflowInput && maxAirflowInput.value) params.append('max_airflow', maxAirflowInput.value);
                if (minVibrationInput && minVibrationInput.value) params.append('min_vibration', minVibrationInput.value);
                if (maxVibrationInput && maxVibrationInput.value) params.append('max_vibration', maxVibrationInput.value);
                if (minGasInput && minGasInput.value) params.append('min_gas', minGasInput.value);
                if (maxGasInput && maxGasInput.value) params.append('max_gas', maxGasInput.value);
                if (minPowerDrawalInput && minPowerDrawalInput.value) params.append('min_powerdrawal', minPowerDrawalInput.value);
                if (maxPowerDrawalInput && maxPowerDrawalInput.value) params.append('max_powerdrawal', maxPowerDrawalInput.value);
                if (minHumidityInput && minHumidityInput.value) params.append('min_humidity', minHumidityInput.value);
                if (maxHumidityInput && maxHumidityInput.value) params.append('max_humidity', maxHumidityInput.value);

                if (params.toString()) {
                    url += '?' + params.toString(); // Append parameters to URL
                }

                const response = await fetch(url);
                const data = await response.json();
                console.log('Data received from get_logs.php:', data);

                if (data.error) throw new Error(data.error);

                const logs = data.logs || [];
                const totalRecords = data.total_records;
                const totalPages = data.total_pages;
                const currentPage = data.current_page;

                let tableRef = logHistoryTableContainer ? logHistoryTableContainer.querySelector('.logs-table') : null;
                let tableBodyRef = tableRef ? tableRef.querySelector('tbody') : null;
                let paginationControlsRef = logHistoryTableContainer ? logHistoryTableContainer.querySelector('.pagination-controls') : null;
                let noLogsMessageRef = logHistoryTableContainer ? logHistoryTableContainer.querySelector('.no-logs-message') : null;

                // Create table structure and pagination controls if they don't exist
                if (!tableRef) {
                    const tableHtml = `
                        <table class="logs-table">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>Server</th>
                                    <th>Temperature (°C)</th>
                                    <th>Airflow</th>
                                    <th>Vibration</th>
                                    <th>Gas</th>
                                    <th>Power Drawal</th>
                                    <th>Humidity</th>
                                    <th>Severity</th>
                                    <th>Alert Details</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>`;
                    logHistoryTableContainer.insertAdjacentHTML('afterbegin', tableHtml);
                    tableRef = logHistoryTableContainer.querySelector('.logs-table');
                    tableBodyRef = tableRef.querySelector('tbody');
                }

                if (!paginationControlsRef) {
                    const paginationHtml = `<div class="pagination-controls"></div>`;
                    logHistoryTableContainer.insertAdjacentHTML('beforeend', paginationHtml);
                    paginationControlsRef = logHistoryTableContainer.querySelector('.pagination-controls');
                }

                if (!noLogsMessageRef) {
                    const noLogsHtml = `<p class="no-logs-message" style="display: none;">No logs found matching your criteria.</p>`;
                    logHistoryTableContainer.insertAdjacentHTML('beforeend', noLogsHtml);
                    noLogsMessageRef = logHistoryTableContainer.querySelector('.no-logs-message');
                }

                // Clear existing logs and hide no logs message
                if (tableBodyRef) tableBodyRef.innerHTML = '';
                if (noLogsMessageRef) noLogsMessageRef.style.display = 'none';

                if (logs.length === 0) {
                    if (noLogsMessageRef) noLogsMessageRef.style.display = 'block';
                    // Render pagination controls even if no logs, but with 0 total pages
                    renderPaginationControls(0, 1);
                } else {
                    logs.forEach(log => {
                        let rowClass = '';
                        if (log.severity === 'warning') rowClass = 'log-warning';
                        else if (log.severity === 'critical') rowClass = 'log-critical';

                        const row = document.createElement('tr');
                        row.className = `${rowClass} log-item-enter`;
                        row.dataset.logId = log.id;

                        const serverName = { // Map server IDs to display names
                            'server1': 'Server Alpha',
                            'server2': 'Server Beta',
                            'server3': 'Server Gamma',
                            'server4': 'Server Delta',
                            'server5': 'Server Epsilon'
                        }[log.server_id] || htmlspecialchars(log.server_id);

                        row.innerHTML = `
                            <td>${htmlspecialchars(log.timestamp)}</td>
                            <td>${serverName}</td>
                            <td>${htmlspecialchars(log.Temperature)}</td>
                            <td>${htmlspecialchars(log.Airflow)}</td>
                            <td>${htmlspecialchars(log.Vibration)}</td>
                            <td>${htmlspecialchars(log.Gas)}</td>
                            <td>${htmlspecialchars(log.PowerDrawal)}</td>
                            <td>${htmlspecialchars(log.Humidity)}</td>
                            <td><span class="severity-${log.severity}">${htmlspecialchars(log.severity.toUpperCase())}</span></td>
                            <td>${htmlspecialchars(log.alert_details || 'N/A')}</td>
                        `;
                        if (tableBodyRef) tableBodyRef.appendChild(row); // Add new row
                        setTimeout(() => row.classList.add('log-item-enter-active'), 10); // Animate in
                    });

                    // Render pagination controls
                    renderPaginationControls(totalPages, currentPage);
                }

            } catch (error) {
                console.error('Failed to load log history:', error);
                if (logHistoryTableContainer) {
                    let errorMsgElement = logHistoryTableContainer.querySelector('.no-logs-message');
                    if (!errorMsgElement) {
                        errorMsgElement = document.createElement('p');
                        errorMsgElement.className = 'no-logs-message';
                        logHistoryTableContainer.appendChild(errorMsgElement);
                    }
                    errorMsgElement.style.display = 'block';
                    errorMsgElement.style.color = 'var(--critical-color)';
                    errorMsgElement.textContent = `Failed to load log history. Error: ${error.message}`;
                }
            } finally {
                if (logHistoryLoaderOverlay) {
                    logHistoryLoaderOverlay.style.display = 'none'; // Hide loader
                }
            }
        }

        /**
         * updateNavIndicator
         * Positions the active navigation indicator under the currently active sub-navigation link.
         * @param {HTMLElement} activeLink - The currently active sub-navigation link element.
         */
        function updateNavIndicator(activeLink) {
            if (navIndicator && activeLink) {
                navIndicator.style.left = `${activeLink.offsetLeft}px`;
                navIndicator.style.width = `${activeLink.offsetWidth}px`;
            }
        }

        /**
         * switchView
         * Changes the displayed dashboard view (Dashboard, Alerts, Maintenance Log, History) and updates UI elements accordingly.
         * @param {string} view - The view to switch to ('dashboard', 'alerts', 'maintenance-log', or 'history').
         */
        function switchView(view) {
            if (navLinks) navLinks.forEach(link => link.classList.remove('active')); // Deactivate all nav links
            const activeLink = document.querySelector(`.sub-nav-link[data-view="${view}"]`);
            if (activeLink) activeLink.classList.add('active'); // Activate the selected link
            updateNavIndicator(activeLink); // Update indicator position

            // Toggle visibility and layout based on the selected view
            if (dashboardChartsContainer) dashboardChartsContainer.style.display = 'none';
            if (alertsAndPredictionsContainer) alertsAndPredictionsContainer.style.display = 'none';
            if (maintenanceLogContainer) maintenanceLogContainer.style.display = 'none';
            if (logHistoryContainer) logHistoryContainer.style.display = 'none';
            if (sidebarMenu) sidebarMenu.style.display = 'none'; // Hide sidebar by default for all views

            if (view === 'dashboard') {
                if (dashboardChartsContainer) dashboardChartsContainer.style.display = 'grid';
                if (currentViewTitle) currentViewTitle.textContent = translations[currentLangCode].dashboardTitle;
                if (sidebarMenu) sidebarMenu.style.display = 'flex'; // Show sidebar for dashboard
                if (dashboardContentWrapper) dashboardContentWrapper.style.gridTemplateColumns = isSidebarCollapsed ? '80px 1fr' : '250px 1fr';
                if (sidebarMenu) sidebarMenu.classList.remove('collapsed'); // Ensure sidebar is not collapsed initially
                if (dashboardContentWrapper) dashboardContentWrapper.classList.remove('sidebar-collapsed');
                loadDashboard(currentServerId); // Load dashboard content
            } else if (view === 'alerts') {
                if (alertsAndPredictionsContainer) alertsAndPredictionsContainer.style.display = 'grid';
                if (currentViewTitle) currentViewTitle.textContent = translations[currentLangCode].systemAlerts;
                if (sidebarMenu) sidebarMenu.style.display = 'flex'; // Show sidebar for alerts
                if (dashboardContentWrapper) dashboardContentWrapper.style.gridTemplateColumns = isSidebarCollapsed ? '80px 1fr' : '250px 1fr';
                loadAlertLogs(currentServerId); // Load alert logs (only unhandled)
                updatePredictions(currentServerId); // Load predictions
            } else if (view === 'maintenance-log') {
                if (maintenanceLogContainer) maintenanceLogContainer.style.display = 'flex';
                if (currentViewTitle) currentViewTitle.textContent = translations[currentLangCode].maintenanceLogNavLink; // Use translation for title
                if (sidebarMenu) sidebarMenu.style.display = 'flex'; // Show sidebar for maintenance log
                if (dashboardContentWrapper) dashboardContentWrapper.style.gridTemplateColumns = isSidebarCollapsed ? '80px 1fr' : '250px 1fr';
                loadMaintenanceLogs(currentServerId); // Load all alerts for maintenance log
            } else if (view === 'history') {
                if (logHistoryContainer) logHistoryContainer.style.display = 'flex';
                if (currentViewTitle) currentViewTitle.textContent = translations[currentLangCode].historyLogs;
                if (dashboardContentWrapper) dashboardContentWrapper.style.gridTemplateColumns = '1fr'; // Full width for history
                loadLogHistory(1); // Load history logs, starting at page 1
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            // Assign DOM elements here
            body = document.body;
            themeToggle = document.querySelector('.theme-toggle');
            sunIcon = document.getElementById('sun-icon');
            moonIcon = document.getElementById('moon-icon');
            welcomeAlert = document.getElementById("welcomeAlert");
            usernameSpan = document.getElementById("username");
            languageToggle = document.getElementById("language-toggle");
            languageTextSpan = document.getElementById("language-text");
            sidebarMenu = document.getElementById('sidebar-menu');
            dashboardContentWrapper = document.getElementById('dashboard-content-wrapper');
            dashboardChartsContainer = document.getElementById('dashboard-charts-container');
            alertNotificationBar = document.getElementById('alertNotificationBar');
            alertNotificationText = document.getElementById('alertNotificationText');
            subNav = document.getElementById('sub-nav');
            navLinks = document.querySelectorAll('.sub-nav-link');
            navIndicator = document.querySelector('.nav-indicator');
            alertLogsContainer = document.getElementById('alert-logs-container-new');
            maintenanceLogContainer = document.getElementById('maintenance-log-container');
            maintenanceLogLoaderOverlay = document.getElementById('maintenance-log-loader-overlay');
            noMaintenanceLogsMessage = document.getElementById('no-maintenance-logs-message');
            logHistoryContainer = document.getElementById('log-history-container');
            alertsAndPredictionsContainer = document.getElementById('alerts-and-predictions-container');
            currentViewTitle = document.getElementById('currentViewTitle');
            alertLogsLoaderOverlay = document.getElementById('alert-logs-loader-overlay-new');
            logHistoryLoaderOverlay = document.getElementById('logHistoryLoaderOverlay');
            logHistoryTableContainer = document.getElementById('logHistoryTableContainer');
            logServerFilterSelect = document.getElementById('logServerFilter');
            logStartDateInput = document.getElementById('logStartDate');
            logEndDateInput = document.getElementById('logEndDate');
            logStatusFilterSelect = document.getElementById('logStatusFilter');
            applyLogFiltersBtn = document.getElementById('applyLogFilters');
            logFiltersDiv = document.getElementById('logFilters');
            toggleLogFiltersBtn = document.getElementById('toggleLogFilters');
            minTemperatureInput = document.getElementById('minTemperature');
            maxTemperatureInput = document.getElementById('maxTemperature');
            minAirflowInput = document.getElementById('minAirflow');
            maxAirflowInput = document.getElementById('maxAirflow');
            minVibrationInput = document.getElementById('minVibration');
            maxVibrationInput = document.getElementById('maxVibration');
            minGasInput = document.getElementById('minGas');
            maxGasInput = document.getElementById('maxGas');
            minPowerDrawalInput = document.getElementById('minPowerDrawal');
            maxPowerDrawalInput = document.getElementById('maxPowerDrawal');
            minHumidityInput = document.getElementById('minHumidity');
            maxHumidityInput = document.getElementById('maxHumidity');
            serverList = document.getElementById('server-list');
            sidebarToggleBtn = document.getElementById('sidebar-toggle-btn'); // Declare sidebarToggleBtn here
            refreshPredictionsBtn = document.getElementById('refreshPredictionsBtn'); // Declare refreshPredictionsBtn here


            // Apply saved theme preference
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'light') {
                applyTheme(true);
            } else {
                applyTheme(false);
            }

            // Ensure sidebar is visible and correctly sized on load
            if (sidebarMenu) sidebarMenu.style.display = 'flex';
            if (dashboardContentWrapper) dashboardContentWrapper.style.gridTemplateColumns = '250px 1fr';
            if (sidebarMenu) sidebarMenu.classList.remove('collapsed'); // Ensure sidebar is not collapsed initially
            if (dashboardContentWrapper) dashboardContentWrapper.classList.remove('sidebar-collapsed');

            loadDashboard(currentServerId); // Load initial dashboard
            updateAlertNotificationBar(); // Check for initial alerts
            updateTextContent(); // Initial text content update
            if (document.querySelector('.sub-nav-link.active')) updateNavIndicator(document.querySelector('.sub-nav-link.active')); // Initialize nav indicator position

            // Display welcome alert on page load
            setTimeout(() => {
                if (welcomeAlert) {
                    welcomeAlert.classList.add("show");
                    setTimeout(() => {
                        welcomeAlert.classList.remove("show");
                    }, 3000);
                }
            }, 1500);

            // Set up interval for periodic data updates
            // Removed setInterval for loadLogHistory as it's now paginated and updates on user interaction.
            // The other setInterval calls for updatePredictions, loadAlertLogs, loadMaintenanceLogs, and updateAlertNotificationBar remain.
            setInterval(() => {
                const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                if (currentView === 'dashboard') {
                    updatePredictions(currentServerId); // Update predictions in dashboard view
                } else if (currentView === 'alerts') {
                    loadAlertLogs(currentServerId); // Update alerts in alerts view
                    updatePredictions(currentServerId); // Update predictions in alerts view
                } else if (currentView === 'maintenance-log') {
                    loadMaintenanceLogs(currentServerId); // Update maintenance logs
                }
                updateAlertNotificationBar(); // Check for new alerts
            }, 5000); // Every 5 seconds

            // Event listener for sub-navigation clicks: switches views
            if (subNav) {
                subNav.addEventListener('click', (e) => {
                    e.preventDefault();
                    const link = e.target.closest('.sub-nav-link');
                    if (link) {
                        switchView(link.dataset.view);
                    }
                });
            }

            // Hammer.js for swipe gestures on the dashboard content wrapper
            if (document.getElementById('dashboard-content-wrapper')) {
                const hammer = new Hammer(document.getElementById('dashboard-content-wrapper'));
                hammer.on('swipeleft swiperight', (ev) => {
                    const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                    const views = ['dashboard', 'alerts', 'maintenance-log', 'history']; // Include maintenance-log
                    const currentIndex = views.indexOf(currentView);
                    let nextIndex;

                    if (ev.type === 'swipeleft') {
                        nextIndex = Math.min(currentIndex + 1, views.length - 1); // Move to next view
                    } else {
                        nextIndex = Math.max(currentIndex - 1, 0); // Move to previous view
                    }

                    if (nextIndex !== currentIndex) {
                        switchView(views[nextIndex]); // Switch view if index changed
                    }
                });
            }

            let wheelTimeout;
            let accumulatedDeltaX = 0;
            const swipeThreshold = 20; // Threshold for horizontal scroll to trigger swipe
            let isSwiping = false; // Flag to prevent multiple swipes from one scroll event

            // Custom wheel event listener for horizontal scrolling to switch views
            if (document.getElementById('dashboard-content-wrapper')) {
                document.getElementById('dashboard-content-wrapper').addEventListener('wheel', (ev) => {
                    // Check if horizontal scroll is dominant and not already swiping
                    if (Math.abs(ev.deltaX) > Math.abs(ev.deltaY) && !isSwiping) {
                        ev.preventDefault(); // Prevent default vertical scroll
                        accumulatedDeltaX += ev.deltaX; // Accumulate horizontal delta

                        clearTimeout(wheelTimeout); // Clear previous timeout
                        wheelTimeout = setTimeout(() => {
                            if (Math.abs(accumulatedDeltaX) > swipeThreshold) {
                                isSwiping = true; // Set swiping flag
                                const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                                const views = ['dashboard', 'alerts', 'maintenance-log', 'history']; // Include maintenance-log
                                const currentIndex = views.indexOf(currentView);
                                let nextIndex;

                                if (accumulatedDeltaX > 0) {
                                    nextIndex = Math.min(currentIndex + 1, views.length - 1); // Swipe right (next view)
                                } else {
                                    nextIndex = Math.max(currentIndex - 1, 0); // Swipe left (previous view)
                                }

                                if (nextIndex !== currentIndex) {
                                    switchView(views[nextIndex]); // Switch view
                                }
                                
                                setTimeout(() => { isSwiping = false; }, 300); // Reset swiping flag after a short delay
                            }
                            accumulatedDeltaX = 0; // Reset accumulated delta
                        }, 15); // Small debounce time
                    }
                }, { passive: false }); // Use passive: false to allow preventDefault
            }

            // Event listener for applying log history filters
            if (applyLogFiltersBtn) {
                applyLogFiltersBtn.addEventListener('click', () => {
                    loadLogHistory(1); // Apply filters and reset to the first page
                });
            }

            // Event listener for toggling log history filters visibility
            if (toggleLogFiltersBtn && document.querySelector('.filter-controls')) {
                const filterControls = document.querySelector('.filter-controls');
                toggleLogFiltersBtn.addEventListener('click', () => {
                    filterControls.classList.toggle('hidden'); // Toggle 'hidden' class
                    toggleLogFiltersBtn.textContent = // Update button text
                        filterControls.classList.contains('hidden') 
                            ? translations[currentLangCode].showFilters 
                            : translations[currentLangCode].hideFilters;
                });
            }

            // Event listener for refreshing log history
            if (document.getElementById('refreshLogHistoryBtn')) {
                const refreshLogHistoryBtn = document.getElementById('refreshLogHistoryBtn');
                refreshLogHistoryBtn.addEventListener('click', () => {
                    // Refresh the current page of logs
                    loadLogHistory(currentPage);
                });
            }

            // Event listener for language toggle button
            if (languageToggle) {
                languageToggle.addEventListener('click', () => {
                    const langCodes = Object.keys(translations);
                    const currentIndex = langCodes.indexOf(currentLangCode);
                    const nextIndex = (currentIndex + 1) % langCodes.length;
                    currentLangCode = langCodes[nextIndex];
                    
                    document.cookie = `lang=${currentLangCode}; path=/; max-age=31536000`;
                    updateTextContent();

                    const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                    if (currentView === 'dashboard') {
                        loadDashboard(currentServerId);
                    } else if (currentView === 'alerts') {
                        loadAlertLogs(currentServerId);
                        updatePredictions(currentServerId);
                    } else if (currentView === 'maintenance-log') {
                        loadMaintenanceLogs(currentServerId);
                    } else if (currentView === 'history') {
                        loadLogHistory();
                    }
                });
            }

            // Event listener for clicking the alert notification bar: switches to alerts view
            if (alertNotificationBar) {
                alertNotificationBar.addEventListener('click', () => {
                    switchView('alerts');
                    document.querySelector(".dashboard-section").scrollIntoView({ 
                        behavior: 'smooth' 
                    });
                });
            }

            // Event listener for theme toggle button
            if (themeToggle) {
                themeToggle.addEventListener('click', async () => {
                    const currentTheme = body.classList.contains('light-mode') ? 'light' : 'dark';
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    applyTheme(newTheme === 'light'); // Apply new theme

                    // Send theme update to the server
                    try {
                        await fetch('../php/update_theme.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `theme=${newTheme}`
                        });
                    } catch (error) {
                        console.error('Error updating theme on server:', error);
                    }

                    const currentView = document.querySelector('.sub-nav-link.active').dataset.view;
                    if (currentView === 'dashboard') {
                        loadDashboard(currentServerId); // Reload dashboard if in dashboard view
                    }
                });
            }

            // Add listeners that depend on elements being assigned     
            addServerListListener();
            addSidebarToggleListener();

            // Event listener for refresh predictions button
            if (refreshPredictionsBtn) {
                refreshPredictionsBtn.addEventListener('click', () => {
                    updatePredictions(currentServerId);
                });
            }
        }); // Closing for DOMContentLoaded

    </script>
</body>
</html>
