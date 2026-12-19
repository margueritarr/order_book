<?php
    require_once __DIR__ . '/includes/auth_check.php';

    $isSetup = isset($_GET['setup']) && $_GET['setup'] == '1';
    $message = "";
    $errorMsg = "";

    // update user profile
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $action = $_POST['action'] ?? 'update_profile';
        if ($action === 'update_profile') {

            $new_name  = trim($_POST['user_name'] ?? '');
            $new_phone = normalizePhone($_POST['user_phone_number'] ?? '');

            if (empty($new_name)) {
                $errorMsg = "Please enter your name.";
            } elseif (textLength($new_name) > 30) {
                $errorMsg = "Your name can be at most 30 characters.";
            } elseif ($new_phone === false) {
                $errorMsg = "Please enter a valid Malaysian mobile number (e.g., 601112345678 or 01112345678).";
            } else {
                // check if this phone number is already used
                $dupStmt = $conn->prepare("SELECT user_id FROM user WHERE (user_phone_number = ?) AND user_id != ?");
                $dupStmt->bind_param("si", $new_phone, $user_id);
                $dupStmt->execute();

                if ($dupStmt->get_result()->num_rows > 0) {
                    $errorMsg = "That phone number is already registered to another account.";
                } else {
                        // if no existing record, update  name and phone
                        $updateSql = "UPDATE user SET user_name = ?, user_phone_number = ? WHERE user_id = ?";
                        $stmt = $conn->prepare($updateSql);
                        $stmt->bind_param("ssi", $new_name, $new_phone, $user_id);
                        

                        if ($stmt->execute()) {
                            $_SESSION['user_name'] = $new_name;

                            if ($isSetup) {
                                header("Location: " . BASE_URL . "/homepage.php");
                                exit();
                            }

                            $message = "Profile updated successfully!";

                        } else {
                            $errorMsg = "Error updating profile: " . $stmt->error;
                        } 
                    $stmt->close();

                }
                $dupStmt->close();
            }
        }
        
        if ($action === 'change_password') {
            $current_pw = $_POST['current_password'] ?? '';
            $new_pw     = $_POST['new_password'] ?? '';
            $confirm_pw = $_POST['confirm_password'] ?? '';


            $pwStmt = $conn->prepare("SELECT password FROM user WHERE user_id = ? LIMIT 1");
            $pwStmt->bind_param("i", $user_id);
            $pwStmt->execute();
            $pwRow = $pwStmt->get_result()->fetch_assoc();
            $pwStmt->close();

            if (!$pwRow || empty($pwRow['password']) || !password_verify($current_pw, $pwRow['password'])) {
                $errorMsg = "Current password is incorrect.";
            } elseif (strlen($new_pw) < 8) {
                $errorMsg = "New password must be at least 8 characters.";
            } elseif ($new_pw !== $confirm_pw) {
                $errorMsg = "New password and confirmation do not match.";
            } else {
                $newHash = password_hash($new_pw, PASSWORD_DEFAULT);
                $updPw = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
                $updPw->bind_param("si", $newHash, $user_id);

                if ($updPw->execute()) {
                    $message = "Password changed successfully!";
                } else {
                    $errorMsg = "Error updating password.";
                }
                $updPw->close();
            }
        }
        
    }

    // pull user table 
    $sql = "SELECT user_name, user_phone_number
                    FROM user 
                    WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $postAction = $_POST['action'] ?? '';
    $showPasswordChange = !empty($errorMsg) && $postAction === 'change_password';
    $showEditForm = $isSetup || $showPasswordChange || (!empty($errorMsg) && $postAction === 'update_profile');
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
                        
                        <button type="button" id="editProfileBtn" class="editProfileBtn">Edit Profile</button>
                    </div>
                    
                    <div id="profileEditMode" style="display: <?= $showEditForm ? 'block' : 'none'; ?>;">
                        <form method ="POST">
                            <input type="hidden" name="action" value="update_profile">
                            <label>Name:</label>
                            <input type="text" name="user_name" value="<?= ($user['user_name'] === 'Pending Username') ? '' : htmlspecialchars($user['user_name']); ?>"  placeholder="Enter your name" required>

                            <label>Phone Number:</label>
                            <input type="text" name="user_phone_number" value="<?= htmlspecialchars($user['user_phone_number']); ?>" 
                                    pattern="^(601|01)[0-9]{8,9}$" minlength="10" maxlength="12" inputmode="numeric" required>

                            <div style="margin-top: 10px;">
                                <button type="submit" class="createOrderBtn">Save Changes</button>
                            
                            <?php if (!$isSetup): ?>
                                <button type="button" id="cancelEditBtn" class="removeBtn">Cancel</button>
                            <?php endif; ?>
                            </div>
                        </form>
                    
                            <?php if (!$isSetup): ?>
                            <hr style="margin: 20px 0;">
                                <div id="passwordViewMode" style="display: <?= $showPasswordChange ? 'none' : 'block'; ?>;">                    
                                    <button type="button" id="changePasswordBtn" class="editProfileBtn">Change Password</button>
                                </div>

                                
                                    
                                    <form id="passwordChangeMode" method="POST" style="display: <?= $showPasswordChange ? 'block' : 'none'; ?>;">
                                        <div class="passwordCard" >
                                            <input type="hidden" name="action" value="change_password">
                                            
                                            <h3>Change Password</h3>

                                            <label>Current Password:</label>
                                            <input type="password" name="current_password" required>

                                            <label>New Password (min 8 chars):</label>
                                            <input type="password" id="regPassword" name="new_password" minlength="8" required>

                                            <label>Confirm New Password:</label>
                                            <input type="password" id="confirmPassword" name="confirm_password" minlength="8" required>

                                            <div style="margin-top: 10px;">
                                                <button type="submit" class="createOrderBtn">Update Password</button>
                                                <button type="button" id="cancelPasswordBtn" class="removeBtn">Cancel</button>
                                            </div>
                                        </div>
                                    </form>
                            <?php endif; ?>
                                
                    </div>
            </div>
        </main>

    <script src="js/script.js"></script>

    </body>
</html>
