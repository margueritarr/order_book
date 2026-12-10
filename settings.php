<?php
    require_once __DIR__ . '/includes/auth_check.php';

    $isSetup = isset($_GET['setup']) && $_GET['setup'] == '1';
    $message = "";
    $errorMsg = "";

    // update user profile
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $new_name  = trim($_POST['user_name'] ?? '');
        $new_phone = normalizePhone($_POST['user_phone_number'] ?? '');
        $new_email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

        if (empty($new_name)) {
            $errorMsg = "Please enter your name.";
        } elseif (textLength($new_name) > 30) {
            $errorMsg = "Your name can be at most 30 characters.";
        } elseif ($new_phone === false) {
            $errorMsg = "Please enter a valid Malaysian mobile number (e.g., 601112345678 or 01112345678).";
        } elseif (!$new_email) {
            $errorMsg = "Please enter a valid email address.";
        } else {
            // check if this phone number or email is already used
            $dupStmt = $conn->prepare("SELECT user_id FROM user WHERE (user_phone_number = ? OR email = ?) AND user_id != ?");
            $dupStmt->bind_param("ssi", $new_phone, $new_email, $user_id);
            $dupStmt->execute();

             if ($dupStmt->get_result()->num_rows > 0) {
                $errorMsg = "That phone number or email is already registered to another account.";
            } else {
                    // if no existing record, update  name, email and phone
                    $updateSql = "UPDATE user SET user_name = ?, user_phone_number = ?, email = ? WHERE user_id = ?";
                    $stmt = $conn->prepare($updateSql);
                    $stmt->bind_param("sssi", $new_name, $new_phone, $new_email, $user_id);
                    

                    if ($stmt->execute()) {
                        $_SESSION['user_name'] = $new_name;

                        if ($isSetup) {
                            header("Location: " . BASE_URL . "/homepage.php");
                            exit();
                        }

                        $message = "Profile updated successfully!";

                    } else {
                        $message = "Error updating profile: " . $stmt->error;
                    } 
                $stmt->close();

            }
            $dupStmt->close();
        }  
        
    }

    // pull user table 
    $sql = "SELECT user_name, user_phone_number, email 
                    FROM user 
                    WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $showEditForm = $isSetup || !empty($errorMsg);
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Group Order Recording System</title>
        <link rel="stylesheet" href="css/style.css">
    </head>

    <body class="settings">
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>

            <?php include ROOT_PATH . '/includes/navbar.php'; ?>
            
            <div class="pagetitle">
                <h2>User Settings</h2>   
            </div> 
        </div>

        <main class=settingsMainContent>
            <div class="settingsCard">
                
                <h3>User Profile</h3>
                <?php if ($isSetup): ?>
                    <h4>
                        Welcome! Please set your name below to complete your account.
                </h4>
                <?php endif; ?>

                <?php if (!empty($errorMsg)): ?>
                    <p class="errorMsg" style="color: red;"><?= htmlspecialchars($errorMsg); ?></p>
                <?php endif; ?>

                <?php if (!empty($message)): ?>
                    <p style="color: green;"><?= htmlspecialchars($message); ?></p>
                <?php endif; ?>

                    <div id="profileViewMode" style="display: <?= $showEditForm ? 'none' : 'block'; ?>;">
                        <p>Name: <?= htmlspecialchars($user['user_name']); ?></p>
                        <p>Phone Number: <?= htmlspecialchars($user['user_phone_number']); ?></p>
                        <p>Email: <?= htmlspecialchars($user['email'] ?? 'Not set'); ?></p>
                        
                        <button type="button" id="editProfileBtn" class="editProfileBtn">Edit Profile</button>
                    </div>

                    <form id="profileEditMode" method="POST" style="display: <?= $showEditForm ? 'block' : 'none'; ?>;">
                        <label>Name:</label>
                        <input type="text" name="user_name" value="<?= ($user['user_name'] === 'Pending Username') ? '' : htmlspecialchars($user['user_name']); ?>"  placeholder="Enter your name" required>

                        <label>Phone Number:</label>
                        <input type="text" name="user_phone_number" value="<?= htmlspecialchars($user['user_phone_number']); ?>" 
                                pattern="^(601|01)[0-9]{8,9}$" minlength="10" maxlength="12" inputmode="numeric" required>

                        <label>Email (for OTP login):</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? ''); ?>" 
                                    placeholder="you@gmail.com" required>
                        
                        <div style="margin-top: 10px;">
                            <button type="submit" class="createOrderBtn">Save Changes</button>
                        
                            <?php if (!$isSetup): ?>
                            <button type="button" id="cancelEditBtn" class="removeBtn">Cancel</button>
                        <?php endif; ?>
                        </div>
                    </form>
            </div>
        

        </main>

    <script src="js/script.js"></script>

    </body>
</html>
