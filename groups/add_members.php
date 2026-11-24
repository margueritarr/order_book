<?php

include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $group_id = $_POST['group_id'];
    $user_id = $_POST['user_id'];
    
    $checkSql = "
    SELECT *
    FROM group_members
    WHERE group_id = ?
    AND user_id = ?
    ";

    $checkStmt = $conn->prepare($checkSql);

    $checkStmt->bind_param(
        "ii",
        $group_id,
        $user_id
    );

    $checkStmt->execute();

    $result = $checkStmt->get_result();

    if($result->num_rows > 0){

        echo "User already exists in this group.";

    } else {

    $sql = "
    INSERT INTO group_members
    (group_id, user_id)
    VALUES (?, ?)
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ii",
        $group_id,
        $user_id
    );

    $stmt->execute();

    echo "Member Added";
}

$groups =
$conn->query(
    "SELECT * FROM groups"
);
}

$users =
$conn->query(
    "SELECT * FROM user"
);

?>

<!DOCTYPE html>

<html>
<head>
    <title>Add Members</title>
</head>

<body>

<h1>Add User To Group</h1>

<form method="POST">

<label>Group</label>

<select name="group_id">

<?php while($group = $groups->fetch_assoc()) { ?>

<option value="<?= $group['group_id']; ?>">

<?= $group['group_name']; ?>

</option>

<?php } ?>

</select>

<br><br>

<label>User</label>

<select name="user_id">

<?php while($user = $users->fetch_assoc()) { ?>

<option value="<?= $user['user_id']; ?>">

<?= $user['user_name']; ?>

</option>

<?php } ?>

</select>

<br><br>

<button type="submit">

Add Member

</button>

</form>

</body>
</html>