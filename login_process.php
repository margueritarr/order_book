<?php
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    // include OTP process PHP mailer
    require_once __DIR__ . '/includes/otp_process.php';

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
    $sql = "SELECT user_id, user_name, email, otp_code, otp_expires 
            FROM user 
            WHERE user_phone_number = ? 
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();


    // if phone submitted or resend OTP sumitted
    if ($step === 'phone' || ($step === 'otp' && $action === 'resend')) {
        if (!$user || empty($user['email'])) {
            header("Location: " . BASE_URL . "/index.php?step=email&phone=" . urlencode($phone));
            exit();
        }
    //send OTP    
        if (issueAndSendOtp($conn, $user['user_id'], $user['email'])) {
            $resentParam = ($action === 'resend') ? '&resent=1' : '';
            header("Location: " . BASE_URL . "/index.php?step=otp&phone=" . urlencode($phone) . $resentParam);
        } else {
            header("Location: " . BASE_URL . "/index.php?error=mail_failed");
        }
        exit();
    }


    // first time login for new users and users that has been added to an order 
    if ($step === 'email') {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        
        // prevent overwrite user's existing email
        if ($user && !empty($user['email'])) {   
            header("Location: " . BASE_URL . "/index.php?error=invalid_email");
            exit();
        }

        if (!$email) {
            header("Location: " . BASE_URL . "/index.php?step=email&phone=" . urlencode($phone) . "&error=invalid_email");
            exit();
        }

        // check if email has been used with other phone numbers, if yes, show error
        $dupStmt = $conn->prepare("SELECT user_id FROM user WHERE email = ? AND user_phone_number != ? LIMIT 1");
        $dupStmt->bind_param("ss", $email, $phone);
        $dupStmt->execute();
        if ($dupStmt->get_result()->num_rows > 0) {
            header("Location: " . BASE_URL . "/index.php?step=email&phone=" . urlencode($phone) . "&error=invalid_email");
            exit();
        }

        // if no existing user found, insert new user
        if (!$user) {
            $createStmt = $conn->prepare("INSERT INTO user (user_name, user_phone_number, email) VALUES ('Pending Username', ?, ?)");
            $createStmt->bind_param("ss", $phone, $email);
            $createStmt->execute();
            $targetUserId = $createStmt->insert_id;
        } else {
        // if user found, retrieve existing user id
            $targetUserId = (int)$user['user_id'];
        }

        // send OTP and save email
        if (issueAndSendOtp($conn, $targetUserId, $email)) {
            header("Location: " . BASE_URL . "/index.php?step=otp&phone=" . urlencode($phone));
        } else {
            header("Location: " . BASE_URL . "/index.php?step=email&phone=" . urlencode($phone) . "&error=mail_failed");
        }
        exit();
    }
    
    // check OTP - link to otp_process
    if ($step === 'otp' && $user) {
        $typedOtp = trim($_POST['otp'] ?? '');

        if (verifyUserOtp($conn, $user, $typedOtp)) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['user_name'] = $user['user_name'];

            $destination = ($user['user_name'] === 'Pending Username') ? '/settings.php?setup=1' : '/homepage.php';
            header("Location: " . BASE_URL . $destination);
            exit();
        }

        header("Location: " . BASE_URL . "/index.php?step=otp&phone=" . urlencode($phone) . "&error=invalid_otp");
        exit();
    }

    header("Location: " . BASE_URL . "/index.php");
    exit();

?>