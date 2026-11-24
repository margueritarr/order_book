<?php

include '../includes/db.php';

$order_id = $_GET['order_id'] ?? '';

if (!empty($order_id)) {

    $sql =
    "SELECT
        o.shop_name,
        u.user_name,
        COALESCE(
            op.option_name,
            oi.custom_item
        ) AS item_name,
        oi.order_quantity

    FROM orders o

    JOIN user_order uo
        ON o.order_id = uo.order_id

    JOIN user u
        ON uo.order_user = u.user_id

    JOIN order_items oi
        ON uo.user_order_id =
           oi.user_order_id

    LEFT JOIN order_options op
        ON oi.option_id =
           op.option_id

    WHERE o.order_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $result = $stmt->get_result();
}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Order Summary</title>
</head>

<body>

<h1>Order Summary</h1>

<form method="GET">

    <label>Order ID</label>

    <input type="number"
           name="order_id">

    <button type="submit">
        View
    </button>

</form>

<?php if(!empty($order_id)) { ?>

<table>

<tr>
    <th>User</th>
    <th>Item</th>
    <th>Quantity</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?= $row['user_name']; ?></td>
    <td><?= $row['item_name']; ?></td>
    <td><?= $row['order_quantity']; ?></td>
</tr>

<?php } ?>

</table>

<?php } ?>

</body>
</html>