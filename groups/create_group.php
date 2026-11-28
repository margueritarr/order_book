<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    
    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

    $user_id = (int)$_SESSION['user_id'];

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {

        $group_name = $_POST['group_name'];
        
        if (!empty($group_name)) {
            $sql = "INSERT INTO groups (group_name, created_by, group_status)
                VALUES (?, ?,'Active')";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $group_name, $user_id);
            $stmt->execute();

            $new_group_id = $stmt->insert_id;

            echo "Group created successfully.";

            header("Location: edit_group.php?group_id=" . $new_group_id);
            exit();
        }
        
    }

?>

<!DOCTYPE html>

<html>
<head>
    <title>Create new group</title>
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