<?php
require_once '../php/db.php';

$loginError = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($conn->connect_error) {
        $loginError = "Database connection failed: " . $conn->connect_error;
    } else {
        $inputID = $conn->real_escape_string($_POST['ID']);
        $inputPassword = $conn->real_escape_string($_POST['password']);

        if (strlen($inputID) !== 10 || !ctype_digit($inputID)) {
            $loginError = 'ID must be exactly 10 digits.';
        } elseif (empty($inputPassword)) {
            $loginError = 'Password is required.';
        } else {
            $sql = "SELECT id, password, name, role FROM supervisors WHERE id = ?";
            $stmt = $conn->prepare($sql);

            if ($stmt === false) {
                $loginError = "Error preparing statement: " . $conn->error;
            } else {
                $stmt->bind_param("s", $inputID);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $supervisor = $result->fetch_assoc();
                    if (password_verify($inputPassword, $supervisor['password'])) {
                        $_SESSION['supervisor_id'] = $supervisor['id'];
                        $_SESSION['supervisor_name'] = $supervisor['name'];
                        $_SESSION['user_role'] = $supervisor['role']; // Store user role
                        $_SESSION['loggedin'] = true;

                        header("Location: welcomeTai.php");
                        exit();
                    } else {
                        $loginError = 'Invalid ID or password.';
                    }
                } else {
                    $loginError = 'Invalid ID or password.';
                }
                $stmt->close();
            }
        }
    }
    $conn->close();
}
if (!empty($loginError)) {
    $_SESSION['login_error'] = $loginError;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DBMonitor Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./index.css">
</head>
<body>
    <nav class="navbar" id="navbar">
        <div class="navbar-container">
            <a href="#" class="navbar-brand">
                <div class="navbar-logo">
                    <img src="../assets/Nouvameq.png" alt="Your Company Logo" style="height: 35px; width: 100px;">
                </div>
                DBMonitor <span class="navbar-tagline">Engineering</span>
            </a>
            <ul class="navbar-links" id="navLinks">
                <li><a href="#" class="nav-link" data-translate="home-link">Home</a></li>
                <li><a href="#features-section" class="nav-link" data-translate="features-link">Features</a></li>
                <li><a href="#loginOverlay" class="nav-link" id="signInLink" data-translate="signin-link">Sign In</a></li>
            </ul>
            
            <button id="themeToggle" class="theme-toggle" aria-label="Toggle theme">
                <img src="../assets/brightness.png" alt="Light mode icon" class="theme-icon" id="sun-icon">
                <img src="../assets/moon.png" alt="Dark mode icon" class="theme-icon" id="moon-icon">
            </button>
            <button id="translationToggle" class="translation-toggle" aria-label="Toggle language">
                    <img src="../assets/world.png" alt="World icon" class="translation-icon active-icon">
            </button>
            <a href="signup.php" class="navbar-button" data-translate="get-started-button">Get Started</a>
        </div>
    </nav>

    <div class="cursor-light" id="cursorLight"></div>

    <div class="particles" id="particles"></div>
    
    <div class="cursor-particles-container" id="cursorParticlesContainer"></div>

    <div class="dashboard-preview" id="dashboardPreview">
        <h2 data-translate="hero-heading">Real-Time System Monitoring</h2>
        <p data-translate="hero-paragraph">Access critical infrastructure metrics with secure supervisor authentication for unparalleled oversight.</p>
        <div class="swipe-indicator" id="swipeIndicator">↓</div>
    </div>

    <div class="features-section" id="features-section">
        <h2 data-translate="features-heading">Key Features</h2>
        <div class="features-grid">
            <div class="feature-card">
                <span class="feature-icon"><img src="../assets/data-gathering.png" alt="" style ="height : 70px; width:70px"; ></span>
                <h3 data-translate="feature1-heading">Real-Time Data Collection</h3>
                <p data-translate="feature1-paragraph">Collect sensor data via SNMP in real-time for immediate insights into your infrastructure.</p>
            </div>
            <div class="feature-card">
                <img src="../assets/alerts.png" alt="" style ="height : 70px; width:70px";>
                <h3 data-translate="feature2-heading">Automated Threshold Alerts</h3>
                <p data-translate="feature2-paragraph">Receive instant email notifications when predefined thresholds are breached, ensuring timely response.</p>
            </div>
            <div class="feature-card">
                <img src="../assets/secure.png" alt="" style ="height : 70px; width:70px";>
                <h3 data-translate="feature3-heading">Secure Data Storage</h3>
                <p data-translate="feature3-paragraph">All sensor data is securely logged into an SQLite database for historical analysis and reporting.</p>
            </div>
            <div class="feature-card">
                <img src="../assets/live_dash.png" alt="" style ="height : 70px; width:70px";>
                <h3 data-translate="feature4-heading">Live Web Dashboard</h3>
                <p data-translate="feature4-paragraph">Visualize your critical infrastructure metrics through an intuitive, live web-based monitoring interface.</p>
            </div>
            <div class="feature-card">
                <img src="../assets/cyber-security.png" alt="" style ="height : 70px; width:70px";>
                <h3 data-translate="feature5-heading">Robust Security</h3>
                <p data-translate="feature5-paragraph">Utilizes SNMPv3 for secure authentication and encryption, safeguarding your monitoring system.</p>
            </div>
            <div class="feature-card">
                <img src="../assets/maintenance.png" alt="" style ="height : 70px; width:70px; margin-bottom : 5px";>
                <h3 data-translate="feature6-heading">Predictive Maintenance Ready</h3>
                <p data-translate="feature6-paragraph">Designed with future integration of AI for advanced time-series based failure prediction.</p>
            </div>
        </div>
    </div>

    <div class="login-overlay" id="loginOverlay">
        <div class="login-card">
            <h1 data-translate="login-heading">Supervisor Login</h1>
            <?php
            if (isset($_SESSION['login_error'])) {
                echo '<p class="login-error-message">' . htmlspecialchars($_SESSION['login_error']) . '</p>';
                unset($_SESSION['login_error']);
            }
            ?>
            <form id="loginForm" method="post" action="index.php">
                <div class="form-group">
                    <label for="ID" data-translate="id-label">ID</label>
                    <input type="number" id="ID" name="ID" required maxlength="10">
                </div>
                <div class="form-group">
                    <label for="password" data-translate="password-label">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <input type="submit" value="Sign In" data-translate="signin-button">
                </div>
            </form>
        </div>
    </div>

    <script src="./index.js"></script>
    <?php if (!empty($loginError)): ?>
    <script>
        window.onload = function() {
            showLogin();
            const loginCard = document.querySelector('.login-card');
            if (loginCard) {
                loginCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            // Display the PHP error message using the custom displayMessage function
            const phpErrorMessage = "<?php echo htmlspecialchars($loginError); ?>";
            if (phpErrorMessage) {
                // Check if the PHP error matches a known translation key
                let translatedError = phpErrorMessage;
                if (phpErrorMessage === 'ID must be exactly 10 digits.') {
                    translatedError = translations[currentLanguage]['id-validation-error'];
                } else if (phpErrorMessage === 'Password is required.') {
                    translatedError = translations[currentLanguage]['password-required-error'];
                } else if (phpErrorMessage === 'Invalid ID or password.') {
                    translatedError = translations[currentLanguage]['invalid-credentials-error'];
                }
                displayMessage(translatedError, 'error');
            }
        };
    </script>
    <?php endif; ?>
</body>
</html>
