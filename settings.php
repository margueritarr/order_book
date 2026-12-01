<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: index.php");
        exit();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    $user_id = $_SESSION['user_id'];

    $isSetup = isset($_GET['setup']) && $_GET['setup'] == '1';

    $message = "";
    $errorMsg = "";

    // update user profile
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $new_name = trim($_POST['user_name']);        
        $new_password = $_POST['password'] ?? '';

        $new_phone = normalizePhone($_POST['user_phone_number'] ?? '');

        if ($new_phone === false) {
            $errorMsg = "Please enter a valid Malaysian mobile number (e.g., 601112345678 or 01112345678).";
        } else {
            // check if this phone number is already used
            $dupStmt = $conn->prepare("SELECT user_id FROM user WHERE user_phone_number = ? AND user_id != ?");
            $dupStmt->bind_param("si", $new_phone, $user_id);
            $dupStmt->execute();

             if ($dupStmt->get_result()->num_rows > 0) {
                $errorMsg = "That phone number is already registered to another account.";
            } else {

                if (!empty($new_password)) {
                    // update name, phone, AND password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $updateSql = "UPDATE user SET user_name = ?, user_phone_number = ?, password = ? WHERE user_id = ?";
                    $stmt = $conn->prepare($updateSql);
                    $stmt->bind_param("sssi", $new_name, $new_phone, $hashed_password, $user_id);
                } else {
                    // update ONLY name and phone (keep existing password)
                    $updateSql = "UPDATE user SET user_name = ?, user_phone_number = ? WHERE user_id = ?";
                    $stmt = $conn->prepare($updateSql);
                    $stmt->bind_param("ssi", $new_name, $new_phone, $user_id);
                }

                if ($stmt->execute()) {
                    $_SESSION['user_name'] = $new_name;

                     if ($isSetup) {
                        header("Location: homepage.php");
                        exit();
                    }

                    $message = "Profile updated successfully!";

                } else {
                    $message = "Error updating profile: " . $stmt->error;
                } $stmt->close();

            } $dupStmt->close();
        }  

        
    }

    // pull user table 
    $sql = "SELECT *
            FROM user
            WHERE user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param( "i",$user_id);
    $stmt->execute();
    $result =$stmt->get_result();

    $user = $result->fetch_assoc();

    $showEditForm = $isSetup || !empty($errorMsg);
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Group Order Recording System</title>
        <link rel="stylesheet" href="css/style.css">
    </head>

    <body class="settings">
        <div class="fixedHeaderBar">
            <?php include 'includes/header.php'; ?>

            <?php include 'includes/navbar.php'; ?>
            
            <div class="pagetitle">
                <h2>User Settings</h2>   
            </div> 
        </div>

        <main class=settingsMainContent>
            <div class="settingsCard">
                
                <h3>User Profile</h3>
                <?php if ($isSetup): ?>
                    <h4>
                        Welcome! Please set your name and password below to complete your account.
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
                        <p>Password: ********</p>
                        
                        <button type="button" id="editProfileBtn" class="editProfileBtn">Edit Profile</button>
                    </div>

                    <form id="profileEditMode" method="POST" style="display: <?= $showEditForm ? 'block' : 'none'; ?>;">
                        <label>Name:</label>
                        <input type="text" name="user_name" value="<?= ($user['user_name'] === 'Pending Username') ? '' : htmlspecialchars($user['user_name']); ?>"  placeholder="Enter your name" required>

                        <label>Phone Number:</label>
                        <input type="text" name="user_phone_number" value="<?= htmlspecialchars($user['user_phone_number']); ?>" 
                           pattern="^(601|01)[0-9]{8,9}$" minlength="10" maxlength="12" inputmode="numeric" required>

                        <label>New Password <?= $isSetup ? '' : '(leave blank to keep current)'; ?>:</label>
                        <input type="password" name="password" placeholder="Enter new password" <?= $isSetup ? 'required' : ''; ?>>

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
