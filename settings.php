<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    $user_id =
    $_SESSION['user_id'];

    $sql = "

    SELECT *

    FROM user

    WHERE user_id = ?

    ";

    $stmt =
    $conn->prepare($sql);

    $stmt->bind_param(
        "i",
        $user_id
    );

    $stmt->execute();

    $result =
    $stmt->get_result();

    $user =
    $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Group Order Recording System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="settings">

<?php include 'includes/header.php'; ?>

<?php include 'includes/navbar.php'; ?>

<main class=settingsMainContent>
    <div class="pagetitle">
        <h2>User Settings</h2>   
    </div> 
    <div class="settingsCard">
        <h3>User Profile</h3>
        <p>Name: <?= $user['user_name']; ?></p>
        <p>Phone Number: <?= $user['user_phone_number']; ?></p>

        <p>Password: </p>
        
        <button class="editBtn">Edit Profile</button>
    </div>
    

</main>

<script src="js/script.js"></script>

</body>
</html>
