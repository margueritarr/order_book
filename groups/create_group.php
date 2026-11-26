<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    
    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $group_name = $_POST['group_name'];

    $sql = "INSERT INTO groups (group_name, created_by)
            VALUES (?, 1)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $group_name);
    $stmt->execute();

    echo "Group created successfully.";
}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Group Order Recording System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

    <body>

    <?php include '../includes/header.php'; ?>

    <?php include '../includes/navbar.php'; ?>

        <main class="createGroupMainContent">
            <h2>Create Group</h2>

            <form method="POST">

                <label> <h4>Group Name</h4></label>
                <input type="text" class="groupInput" name="group_name" required>
                <button type="submit" class="createGroupBtn">Create New Group</button>
                

            </form>
        </main>
    </body>
</html>