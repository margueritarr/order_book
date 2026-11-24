<?php

include '../includes/db.php';

$sql = "SELECT * FROM groups";
$result = $conn->query($sql);

?>

<!DOCTYPE html>

<html>
<head>
    <title>Groups</title>
</head>

<body>

<h1>Groups</h1>

<table>

<tr>
    <th>ID</th>
    <th>Name</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?= $row['group_id']; ?></td>
    <td><?= $row['group_name']; ?></td>
</tr>

<?php } ?>

</table>

</body>
</html>