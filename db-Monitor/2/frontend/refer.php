<?php
session_start();
require_once '../php/db.php';

// Check if the user is logged in. If not, redirect to the login page.
if (!isset($_SESSION['supervisor_id'])) {
    header("Location: index.php");
    exit();
}

// Fetch user role from the database
$supervisor_id = $_SESSION['supervisor_id'];
$stmt = $conn->prepare("SELECT role FROM supervisors WHERE id = ?");
if ($stmt === false) {
    // Handle error, e.g., log it and redirect
    error_log("Error preparing statement to fetch role: " . $conn->error);
    header("Location: welcomeTai.php"); // Redirect to a safe page
    exit();
}
$stmt->bind_param("s", $supervisor_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// If user is not found or not an admin, redirect
if (!$user || $user['role'] !== 'admin') {
    header("Location: welcomeTai.php"); // Redirect to a safe page
    exit();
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Referral Code</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./refer.css"> <!-- Custom styling for refer.php -->
</head>
<body class="<?php echo $theme === 'light' ? 'light-mode' : ''; ?>">
    <!-- Main navigation bar (copied from welcomeTai.php for consistency) -->
    <div class="nav">
        <div class="logo">
            <img src="../assets/Nouvameq.png" alt="Your Company Logo" style="height: 35px; width: 100px; margin:35px">
            <h4><span class="purple-text">MONITOR</span></h4>
            <span id="username" class="username">Hello, <?php echo htmlspecialchars($_SESSION['supervisor_name']); ?>!</span>
        </div>
        <div class="nav-buttons refer-nav-buttons">
            <button class="theme-toggle" title="<?php echo $currentLang['toggleTheme']; ?>">
                <img id="sun-icon" src="../assets/moon.png" alt="Sun Icon" class="theme-icon">
                <img id="moon-icon" src="../assets/brightness.png" alt="Moon Icon" class="theme-icon">
            </button>
            <button id="language-toggle" class="language-toggle" title="<?php echo $currentLang['toggleLanguage']; ?>">
                <img src="../assets/world.png" alt="World icon" class="language-icon active-icon">
                <span id="language-text"></span>
            </button>
            <a href="welcomeTai.php" class="nav-button logout-button"style="margin-right: 10px;">Dashboard</a>
            <a href="logout.php" class="nav-button logout-button"><?php echo $currentLang['logout']; ?></a>
        </div>
    </div>

    <div class="container">
        <h1><?php echo $currentLang['generateReferralCodeHeading'] ?? 'Generate Referral Code'; ?></h1>
        <button id="generateCodeBtn" class="logout-button"><?php echo $currentLang['generateCodeButton'] ?? 'Generate New Code'; ?></button>
        <div id="codeResult" class="code-display" style="display: none;"></div>
        <p id="message" class="message"></p>
    </div>

    <script>
        const generateCodeBtn = document.getElementById('generateCodeBtn');
        const codeResultDiv = document.getElementById('codeResult');
        const messageP = document.getElementById('message');

        generateCodeBtn.addEventListener('click', async () => {
            messageP.textContent = '';
            codeResultDiv.style.display = 'none';
            codeResultDiv.textContent = '';

            try {
                const response = await fetch('../php/generate_referral_code.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });
                const data = await response.json();

                if (data.success) {
                    codeResultDiv.textContent = data.code;
                    codeResultDiv.style.display = 'block';
                    messageP.textContent = data.message;
                    messageP.className = 'message success';
                } else {
                    messageP.textContent = data.message;
                    messageP.className = 'message error';
                }
            } catch (error) {
                console.error('Error generating code:', error);
                messageP.textContent = 'An unexpected error occurred.';
                messageP.className = 'message error';
            }
        });

        // Theme and language toggle functionality (copied from welcomeTai.php)
        const body = document.body;
        const themeToggle = document.querySelector('.theme-toggle');
        const sunIcon = document.getElementById('sun-icon');
        const moonIcon = document.getElementById('moon-icon');
        const languageToggle = document.getElementById("language-toggle");
        const languageTextSpan = document.getElementById("language-text");
        const translations = <?php echo json_encode($translations); ?>;
        let currentLangCode = "<?php echo $lang; ?>";

        function applyTheme(isLightMode) {
            if (isLightMode) {
                body.classList.add('light-mode');
                sunIcon.classList.add('active-icon');
                moonIcon.classList.remove('active-icon');
                localStorage.setItem('theme', 'light');
            } else {
                body.classList.remove('light-mode');
                moonIcon.classList.add('active-icon');
                sunIcon.classList.remove('active-icon');
                localStorage.setItem('theme', 'dark');
            }
        }

        function updateTextContent() {
            const langData = translations[currentLangCode];
            document.querySelector('h1').textContent = langData.generateReferralCodeHeading ?? 'Generate Referral Code';
            document.getElementById('generateCodeBtn').textContent = langData.generateCodeButton ?? 'Generate New Code';
            document.querySelector('.theme-toggle').title = langData.toggleTheme;
            languageToggle.title = langData.toggleLanguage;
            document.querySelector('.logout-button[href="logout.php"]').textContent = langData.logout;
            document.querySelector('.logout-button[href="welcomeTai.php"]').textContent = langData.dashboardNavLink ?? 'Dashboard';
            if (languageTextSpan) languageTextSpan.textContent = currentLangCode.toUpperCase();
        }

        document.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'light') {
                applyTheme(true);
            } else {
                applyTheme(false);
            }
            updateTextContent();

            languageToggle.addEventListener('click', () => {
                const langCodes = Object.keys(translations);
                const currentIndex = langCodes.indexOf(currentLangCode);
                const nextIndex = (currentIndex + 1) % langCodes.length;
                currentLangCode = langCodes[nextIndex];
                document.cookie = `lang=${currentLangCode}; path=/; max-age=31536000`;
                updateTextContent();
            });

            themeToggle.addEventListener('click', async () => {
                const currentTheme = body.classList.contains('light-mode') ? 'light' : 'dark';
                const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                applyTheme(newTheme === 'light');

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
            });
        });
    </script>
</body>
</html>
