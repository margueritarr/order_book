<?php
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }

    // receive from index.php
    $step   = $_POST['step'] ?? 'phone';
    $action = $_POST['action'] ?? '';

    // strip phone number input - dashes and space
    $phone = normalizePhone($_POST['phone'] ?? '');

    if ($phone === false) {
        header("Location: " . BASE_URL . "/index.php?error=invalid_format");
        exit();
    }

    // check login details with user table
    $sql = "SELECT user_id, user_name, password 
            FROM user 
            WHERE user_phone_number = ? 
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();


    // check phone number and route to next step
    if ($step === 'phone' ) {
        if ($user && !empty($user['password'])) {
            header("Location: " . BASE_URL . "/index.php?step=login&phone=" . urlencode($phone));
        } else {
            header("Location: " . BASE_URL . "/index.php?step=register&phone=" . urlencode($phone));
        }
        exit();
    }
    
    // check existing user
    if ($step === 'login' && $user && !empty($user['password'])) {
    $password = $_POST['password'] ?? '';

    if (password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['user_name'] = $user['user_name'];

        // if registered user first time login, redirect to settings for username input, otherwise go to homepage
        $destination = ($user['user_name'] === 'Pending Username') ? '/settings.php?setup=1' : '/homepage.php';
        header("Location: " . BASE_URL . $destination);
        exit();
    }
        header("Location: " . BASE_URL . "/index.php?step=login&phone=" . urlencode($phone) . "&error=wrong_password");
        exit();
    }

    //end step = login
    
    // first time login for new users and users that has been added to an order 
    if ($step === 'register') {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        
        if (strlen($password) < 8 || $password !== $confirm) {
            header("Location: " . BASE_URL . "/index.php?step=register&phone=" . urlencode($phone) . "&error=invalid_password");
            exit();
        }

        if ($user && !empty($user['password'])) {
            header("Location: " . BASE_URL . "/index.php?step=login&phone=" . urlencode($phone));
            exit();
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($user) {
            $updUser = $conn -> prepare("UPDATE user SET password =? WHERE user_id = ?");
            $updUser -> bind_param("si", $hash, $user['user_id']);
            $updUser -> execute();

            $userId = (int)$user['user_id'];
            $userName = $user['user_name'];

        } else {
            $userName = 'Pending Username';
            $insUser = $conn->prepare("INSERT INTO user (user_name,user_phone_number,password) VALUES (?, ?, ?)");
            $insUser->bind_param("sss", $userName, $phone, $hash);
            $insUser->execute();
            $userId = $insUser->insert_id;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = $userId;
        $_SESSION['user_name'] = $userName;
        
        // send user to settings to input username
        $destination = ($userName === 'Pending Username') ? '/settings.php?setup=1' : '/homepage.php';
        header("Location: " . BASE_URL . $destination);
        exit();
    }
    
    //end step = register

    header("Location: " . BASE_URL . "/index.php");
    exit();

?>