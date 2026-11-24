<?php

include '../includes/db.php';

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
    <title>Create Group</title>
</head>

<body>

<h1>Create Group</h1>

<form method="POST">

    <label>Group Name</label>

    <input type="text"
           name="group_name"
           required>

    <button type="submit">
        Create Group
    </button>

</form>

</body>
</html>