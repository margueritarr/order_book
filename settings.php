<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    $user_id = $_SESSION['user_id'];

    // update user profile
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $new_name = trim($_POST['user_name']);
        $new_phone = trim($_POST['user_phone_number']);
        $new_password = $_POST['password'] ?? '';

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
            $message = "Profile updated successfully!";
        } else {
            $message = "Error updating profile: " . $stmt->error;
        }
        $stmt->close();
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
                <?php if (!empty($message)): ?>
                    <p style="color: green;"><?= htmlspecialchars($message); ?></p>
                <?php endif; ?>

                <div id="profileViewMode">
                    <p>Name: <?= htmlspecialchars($user['user_name']); ?></p>
                    <p>Phone Number: <?= htmlspecialchars($user['user_phone_number']); ?></p>
                    <p>Password: ********</p>
                    
                    <button type="button" id="editProfileBtn" class="editProfileBtn">Edit Profile</button>
                </div>

                <form id="profileEditMode" method="POST" style="display: none;">
                    <label>Name:</label>
                    <input type="text" name="user_name" value="<?= htmlspecialchars($user['user_name']); ?>" required>

                    <label>Phone Number:</label>
                    <input type="text" name="user_phone_number" value="<?= htmlspecialchars($user['user_phone_number']); ?>" required>

                    <label>New Password (leave blank to keep current):</label>
                    <input type="password" name="password" placeholder="Enter new password">

                    <div style="margin-top: 10px;">
                        <button type="submit" class="createOrderBtn">Save Changes</button>
                        <button type="button" id="cancelEditBtn" class="removeBtn">Cancel</button>
                    </div>
                </form>
            </div>
        

        </main>

    <script src="js/script.js"></script>

    </body>
</html>
