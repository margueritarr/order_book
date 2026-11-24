<?php

include '../includes/db.php';

$groups = $conn->query(
    "SELECT * FROM groups"
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $shop_name = $_POST['shop_name'];
    $options = $_POST['options'];
    $group_id = $_POST['group_id'];

    $order_owner = 1;

    $sql = "INSERT INTO orders
            (order_owner, order_date, shop_name, group_id)
            VALUES
            (?, NOW(), ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "isi",
        $order_owner,
        $shop_name,
        $group_id
    );

    $stmt->execute();

    $order_id = $stmt->insert_id;

    if (!empty($options)) {

        $option_list = explode(",", $options);

        foreach ($option_list as $option) {

            $option = trim($option);

            $sql =
            "INSERT INTO order_options
            (order_id, option_name)
            VALUES (?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "is",
                $order_id,
                $option
            );

            $stmt->execute();
        }
    }

    echo "Order Created. ID: ".$order_id;
}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Create Order</title>
</head>

<body>

<h1>Create Order</h1>

<form method="POST">

    <label>Shop Name</label>

    <input type="text"
           name="shop_name"
           required>

    <label>Options (comma separated)</label>

    <input type="text"
           name="options">

    <label>Group</label>

    <select name="group_id">

    <option value="">
    Select Group
    </option>

    <?php while($group = $groups->fetch_assoc()) { ?>

    <option value="<?= $group['group_id']; ?>">

    <?= $group['group_name']; ?>

    </option>

    <?php } ?>

    </select>

    <button type="submit">
        Create Order
    </button>

</form>

</body>
</html>