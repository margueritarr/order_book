<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();        
    }

    require_once __DIR__ . '/includes/db.php';

    if (isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/homepage.php");
        exit();
    }

    $step   = $_GET['step'] ?? 'phone';
        if (!in_array($step, ['phone', 'email', 'otp'], true)) { $step = 'phone'; } // restrict step to allowed values only, otherwise return to phone
    $phone  = htmlspecialchars($_GET['phone'] ?? '');
    $error  = $_GET['error'] ?? '';
    $resent = isset($_GET['resent']);
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Group Order Recording System</title>
        <link rel="stylesheet" href="css/style.css">
    </head>

    <body class="index">

        <div class = "mainTitle">
            <h1>Group Order Recording System</h1>
        </div>

        <!-- login page, functions written in login_process.php -->

        <?php if ($resent): ?>
            <p style="color: green; font-weight: bold;">A new 6-digit OTP has been sent to your email.</p>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <p class="errorMsg">
                    <?php
                        if ($error === 'invalid_format') {
                            echo "Please enter a valid Malaysian phone number (e.g., 601112345678).";
                        } elseif ($error === 'invalid_email') {
                            echo "Please enter a valid email address or use an email not linked to another account.";
                        } elseif ($error === 'invalid_otp') {
                            echo "Invalid or expired OTP code. Please try again.";
                        } elseif ($error === 'mail_failed') {
                            echo "Unable to send OTP email. Please check your internet or SMTP settings.";
                        } else {
                            echo "Something went wrong. Please try again.";
                        }
                    ?>
                </p>
            <?php endif; ?>

            <div class="loginForm">
                <form id="loginForm" action="login_process.php" method="POST">
                    <input type="hidden" id="loginStep" name="step" value="<?= htmlspecialchars($step); ?>">

                    <?php if ($step === 'phone'): ?>
                        <h2>Enter your phone number:</h2>
                            <input type="tel" id="loginPhoneNo" name="phone" placeholder="60xxxxxxxxxx"
                                pattern="^(601|01)[0-9]{8,9}$" minlength="10" maxlength="12" inputmode="numeric" autofocus required>
                        <br>
                        <button type="submit" id="loginBtn">Continue</button>

                    <?php elseif ($step === 'email'): ?>
                        <h2>First-time login — enter your email:</h2>
                            <input type="hidden" name="phone" value="<?= $phone; ?>">
                            <input type="email" id="loginEmail" name="email" placeholder="you@gmail.com" autofocus required>
                        <br>
                            <button type="submit" id="loginBtn">Send OTP</button>
                        <br><br>
                        <a href="index.php" id="backBtn">Use a different phone number</a>

                    <?php elseif ($step === 'otp'): ?>
                        <h2>Enter the 6-digit OTP sent to your email:</h2>
                            <input type="hidden" name="phone" value="<?= $phone; ?>">
                            <input type="text" id="loginOtp" name="otp" placeholder="123456"
                                pattern="^[0-9]{6}$" maxlength="6" inputmode="numeric" autocomplete="one-time-code" autofocus required>
                        <br>
                            <button type="submit" id="loginBtn">Verify OTP</button>
                        <br><br>
                            <button type="submit" name="action" value="resend" formnovalidate class="duplicateBtn">Resend OTP</button>
                            <a href="index.php" id="backBtn">Start over</a>
                    <?php endif; ?>
                </form>
            </div>

        <script src="js/script.js"></script>

    </body>
</html>