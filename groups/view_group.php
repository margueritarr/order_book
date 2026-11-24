<?php

include '../includes/db.php';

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

$result = null;

if($result && $result->num_rows > 0){

    $firstRow = $result->fetch_assoc();

    $group_name = $firstRow['group_name'];

    $members[] = $firstRow;

    while($row = $result->fetch_assoc()){
        $members[] = $row;
    }
}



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
}

?>

<!DOCTYPE html>

<html>
<head>
<title>View Group</title>
</head>

<body>

<h1>Group Members</h1>
<form method="GET">

<label>Select Group</label>

<select name="group_id">

<option value="">
Select Group
</option>

<?php while($group = $groups->fetch_assoc()) { ?>

<option
value="<?= $group['group_id']; ?>"

<?= ($group_id == $group['group_id'])
? 'selected'
: ''; ?>

>

<?= $group['group_name']; ?>

</option>

<?php } ?>

</select>

<button type="submit">
View
</button>

</form>

<br>

<?php if(!empty($group_id) && $result) { ?>

<table>

<tr>

<th>Member</th>

</tr>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>

<td><?= $row['user_name']; ?></td>

</tr>

<?php } ?>

</table>
<?php } ?>

</body>
</html>