<?php
    require_once __DIR__ . '/../includes/auth_check.php';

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

            header("Location: " . BASE_URL . "/groups/edit_group.php?group_id=" . $new_group_id);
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

    <?php include ROOT_PATH . '/includes/header.php'; ?>

    <?php include ROOT_PATH . '/includes/navbar.php'; ?>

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