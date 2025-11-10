<?php
require_once '../php/db.php';

$registrationError = '';
$registrationSuccess = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($conn->connect_error) {
        $registrationError = "Database connection failed: " . $conn->connect_error . ". Please check your database credentials and server status.";
    } else {
        $inputID = $conn->real_escape_string($_POST['ID']);
        $inputName = $conn->real_escape_string($_POST['name']);
        $inputPassword = $_POST['password'];
        $inputConfirmPassword = $_POST['confirm_password'];

        if (strlen($inputID) !== 10 || !ctype_digit($inputID)) {
            $registrationError = 'ID must be exactly 10 digits.';
        } elseif (empty($inputName) || strlen($inputName) < 3) {
            $registrationError = 'Name is required and must be at least 3 characters long.';
        } elseif (empty($inputPassword) || !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()\-_=+{};:,<.>]).{6,}$/', $inputPassword)) {
            $registrationError = 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.';
        } elseif ($inputPassword !== $inputConfirmPassword) {
            $registrationError = 'Passwords do not match.';
        } else {
            $hashedPassword = password_hash($inputPassword, PASSWORD_DEFAULT);

            $checkSql = "SELECT id FROM supervisors WHERE id = ?";
            $checkStmt = $conn->prepare($checkSql);

            if ($checkStmt === false) {
                $registrationError = "Error preparing ID check statement: " . $conn->error;
            } else {
                $checkStmt->bind_param("s", $inputID);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();

                if ($checkResult->num_rows > 0) {
                    $registrationError = 'This ID is already registered.';
                } else {
                    $referralCode = !empty($_POST['referral_code']) ? $conn->real_escape_string($_POST['referral_code']) : null;
                    $referralCodeId = null;

                    if ($referralCode) {
                        // Check if referral code is valid and unused
                        $checkReferralSql = "SELECT id FROM referral_codes WHERE code = ? AND is_used = FALSE";
                        $checkReferralStmt = $conn->prepare($checkReferralSql);
                        if ($checkReferralStmt === false) {
                            $registrationError = "Error preparing referral code check statement: " . $conn->error;
                        } else {
                            $checkReferralStmt->bind_param("s", $referralCode);
                            $checkReferralStmt->execute();
                            $checkReferralResult = $checkReferralStmt->get_result();

                            if ($checkReferralResult->num_rows === 1) {
                                $referralCodeData = $checkReferralResult->fetch_assoc();
                                $referralCodeId = $referralCodeData['id'];
                            } else {
                                $registrationError = 'Invalid or already used referral code.';
                            }
                            $checkReferralStmt->close();
                        }
                    }

                    if (empty($registrationError)) { // Only proceed if no referral code error
                        $insertSql = "INSERT INTO supervisors (id, name, password, role, referral_code_used) VALUES (?, ?, ?, ?, ?)";
                        $insertStmt = $conn->prepare($insertSql);

                        if ($insertStmt === false) {
                            $registrationError = "Error preparing insert statement: " . $conn->error;
                        } else {
                            $defaultRole = 'staff'; // Default role for new registrations
                            $insertStmt->bind_param("sssss", $inputID, $inputName, $hashedPassword, $defaultRole, $referralCode);

                            if ($insertStmt->execute()) {
                                $_SESSION['supervisor_id'] = $inputID; // Store ID in session
                                $_SESSION['supervisor_name'] = $inputName;
                                $_SESSION['user_role'] = $defaultRole; // Store default role
                                $_SESSION['loggedin'] = true; // Mark as logged in
                                $_SESSION['registration_success'] = true;
                                $_SESSION['registered_name'] = $inputName;

                                // Mark referral code as used if it was provided and valid
                                if ($referralCode && $referralCodeId) {
                                    $updateReferralSql = "UPDATE referral_codes SET is_used = TRUE, used_by_supervisor_id = ?, used_at = NOW() WHERE id = ?";
                                    $updateReferralStmt = $conn->prepare($updateReferralSql);
                                    if ($updateReferralStmt === false) {
                                        error_log("Error preparing referral code update statement: " . $conn->error);
                                    } else {
                                        $updateReferralStmt->bind_param("si", $inputID, $referralCodeId);
                                        if (!$updateReferralStmt->execute()) {
                                            error_log("Error updating referral code status: " . $updateReferralStmt->error);
                                        }
                                        $updateReferralStmt->close();
                                    }
                                }

                                header("Location: welcomeTai.php");
                                exit();
                            } else {
                                $registrationError = "Error during registration: " . $insertStmt->error . ". Please check your database table schema (id, name, password, role, referral_code_used columns) and permissions.";
                            }
                            $insertStmt->close();
                        }
                    }
                }
                $checkStmt->close();
            }
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DBMonitor Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./signup.css">
</head>
<body>
    <nav class="navbar" id="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <div class="navbar-logo">
                    <img src="../assets/Nouvameq.png" alt="Your Company Logo" style="height: 35px; width: 100px;">
                </div>
                DBMonitor <span class="navbar-tagline">Engineering</span>
            </a>
            <ul class="navbar-links" id="navLinks">
                <li><a href="index.php" class="nav-link" data-translate="home-link">Home</a></li>
                <li><a href="#" class="nav-link" data-translate="features-link">Features</a></li>
                <li><a href="index.php" class="nav-link" data-translate="signin-link">Sign In</a></li>
            </ul>
            <button id="translationToggle" class="translation-toggle" aria-label="Toggle language">
                <img src="../assets/world.png" alt="World icon" class="translation-icon active-icon">EN
            </button>
            <button id="themeToggle" class="theme-toggle" aria-label="Toggle theme">
                <img src="../assets/brightness.png" alt="Light mode icon" class="theme-icon" id="sun-icon">
                <img src="../assets/moon.png" alt="Dark mode icon" class="theme-icon" id="moon-icon">
            </button>
            <a href="signin.php" class="navbar-button" data-translate="get-started-button">Get Started</a>
        </div>
    </nav>

    <div class="cursor-light" id="cursorLight"></div>
    <div class="particles" id="particles"></div>
    <div class="cursor-particles-container" id="cursorParticlesContainer"></div>

    <div class="main-content-area">
        <div class="form-card">
            <h1 data-translate="register-heading">Register as Supervisor</h1>
            <?php
            if (!empty($registrationError)) {
                echo '<p class="message-box error">' . htmlspecialchars($registrationError) . '</p>';
            } elseif (!empty($registrationSuccess)) {
                echo '<p class="message-box success">' . htmlspecialchars($registrationSuccess) . '</p>';
            }
            ?>
            <form id="registrationForm" method="post" action="signup.php">
                <div class="form-group">
                    <label for="ID" data-translate="id-label">ID</label>
                    <input type="number" id="ID" name="ID" required maxlength="10">
                </div>
                <div class="form-group">
                    <label for="name" data-translate="name-label">Full Name</label>
                    <input type="text" id="name" name="name" required minlength="3">
                </div>
                <div class="form-group">
                    <label for="password" data-translate="password-label">Password</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password" data-translate="confirm-password-label">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="form-group">
                    <label for="referral_code" data-translate="referral-code-label">Referral Code </label>
                    <input type="text" id="referral_code" name="referral_code" maxlength="10" required>
                </div>
                <a href="index.php" data-translate="already-have-account">Already have an account?</a>
                <div class="form-group">
                    <input type="submit" value="Register" data-translate="register-button">
                </div>
            </form>
        </div>
    </div>

    <script src="./signup.js"></script>
</body>
</html>
