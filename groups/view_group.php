<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    
    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

$groups = $conn->query(
    "SELECT * FROM groups"
);

$group_id =
$_GET['group_id'] ?? '';

$sql = "

SELECT
    g.group_name,
    u.user_name

FROM groups g

JOIN group_members gm
ON g.group_id = gm.group_id

JOIN user u
ON gm.user_id = u.user_id

WHERE g.group_id = ?

";

$group_name = '';

$members = [];

if(!empty($group_id)){

    $stmt =
    $conn->prepare($sql);

    $stmt->bind_param(
        "i",
        $group_id
    );

    $stmt->execute();

    $result =
    $stmt->get_result();

    while($row = $result->fetch_assoc()){

        $group_name =
            $row['group_name'];

        $members[] =
            $row['user_name'];

    }

}

?>

<!DOCTYPE html>

<html>
<head>
    <title>View Group</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="viewGroup">

<?php include '../includes/header.php'; ?>

<?php include '../includes/navbar.php'; ?>

<main class="mainContent">
    <h2>View Group</h2>    
    <div class="viewGroupCard">
    <h4><?= $group_name; ?>:</h4>

        <div class="groupMembers">

            <?php foreach($members as $member){ ?>

            <div class="memberCard">
                <?= $member; ?>
            </div>

            <?php } ?>

        </div>
    </div>

    <br>

    <div class="groupActions">

        <a href="../orders/create_order.php" class="createOrderBtn"> Create New Order </a>

        <a href="edit_group.php?group_id=<?= $group_id; ?>" class="createGroupBtn"> Edit Group</a>

    </div>

</main>




</body>
</html>