    <?php
    session_start();

    if (isset($_POST['theme'])) {
        $theme = htmlspecialchars($_POST['theme']);
        if ($theme === 'light' || $theme === 'dark') {
            $_SESSION['theme'] = $theme;
            echo json_encode(['status' => 'success', 'theme' => $theme]);
        } else {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid theme value.']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'No theme provided.']);
    }
    ?>
    