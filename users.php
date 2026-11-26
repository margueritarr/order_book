<?php

// include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

$sql = "SELECT * FROM user";
$result = $conn->query($sql);

?>

<!DOCTYPE html>

<html>
<head>
    <title>Users</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<h1>Registered Users</h1>

<table>

<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Phone Number</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?= $row['user_id']; ?></td>
    <td><?= $row['user_name']; ?></td>
    <td><?= $row['user_phone_number']; ?></td>
</tr>

<?php } ?>

</table>

</body>
</html>