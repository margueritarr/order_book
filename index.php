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
        if (!in_array($step, ['phone', 'login', 'register'], true)) { $step = 'phone'; } // restrict step to allowed values only, otherwise return to phone
    $phone  = htmlspecialchars($_GET['phone'] ?? '');
    $error  = $_GET['error'] ?? '';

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

            <?php if (!empty($error)): ?>
                <p class="errorMsg">
                    <?php
                        if ($error === 'invalid_format') {
                            echo "Please enter a valid Malaysian phone number (e.g., 601112345678).";
                        } elseif ($error === 'wrong_password') {
                            echo "Incorrect password. Please try again.";
                        } elseif ($error === 'invalid_name') {
                            echo "Please enter a name (maximum 30 characters).";
                        } elseif ($error === 'invalid_password') {
                            echo "Password must be at least 8 characters and match confirmation.";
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

                    <?php elseif ($step === 'login'): ?>
                        <h2>Enter your password:</h2>
                        <h3>Phone number: <strong><?= $phone; ?></strong></h3>
                            <input type="hidden" name="phone" value="<?= $phone; ?>">
                            <input type="password" id="loginPassword" name="password" placeholder="Enter password" autofocus required>
                        <br>
                            <button type="submit" id="loginBtn">Log In</button>
                        <br><br>
                        <a href="index.php" id="backBtn">Use a different phone number</a>

                    <?php elseif ($step === 'register'): ?>
                        <h2>Set up your new account:</h2>
                        <h3>Phone number: <strong><?= $phone; ?></strong></h3>
                            <input type="hidden" name="phone" value="<?= $phone; ?>">
                           
                            <input type="password" id="regPassword" name="password" placeholder="Create password (min 8 chars)" minlength="8" autofocus required>
                            <br>
                            <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm password" minlength="8" required>
                            <br>
                            <button type="submit" id="loginBtn">Create Account</button>
                            <br><br>
                            <a href="index.php" id="backBtn">Use a different phone number</a>
                    <?php endif; ?>
                </form>
            </div>

        <script src="js/script.js"></script>

    </body>
</html>