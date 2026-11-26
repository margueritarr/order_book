<?php

    session_start();

    require_once __DIR__ . '/../includes/db.php';

    $order_id =$_POST['order_id'] ?? 0;
    $user_id =$_POST['user_id'] ?? 0;
    $option_id   = !empty($_POST['option_id']) ? (int)$_POST['option_id'] : null;
    $custom_item = !empty(trim($_POST['custom_item'])) ? trim($_POST['custom_item']) : null;
    $quantity    = max(1, (int)($_POST['quantity'] ?? 1));  

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $userOrderSql =
    "SELECT user_order_id
     FROM user_order
     WHERE order_id= ?
     AND order_user= ?";

    $stmt = $conn->prepare($userOrderSql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();

    $userOrderResult = $stmt->get_result();

    if ($row = $userOrderResult->fetch_assoc()) {
        $user_order_id = $row['user_order_id'];
    } else {

        $insertUserOrder =
        "INSERT INTO user_order
        (order_id, order_user)
        VALUES (?, ?)";

        $stmt = $conn->prepare($insertUserOrder);
        $stmt->bind_param(
            "ii",
            $order_id,
            $user_id
        );

        $stmt->execute();

        $user_order_id = $stmt->insert_id;
    }


    $itemSql =
    "INSERT INTO order_items (
        user_order_id,
        option_id,
        custom_item,
        order_quantity
    )
    VALUES
    (?, ?, ?, ?)";

    $stmt = $conn->prepare($itemSql);

    $stmt->bind_param(
        "iisi",
        $user_order_id,
        $option_id,
        $custom_item,
        $quantity
    );

    $stmt->execute();

    header("Location: order_details.php?order_id=".$order_id);
    exit();
}

?>

<!DOCTYPE html>

<html>
    <head>
        <title>Add Item</title>
    </head>

    <body>

        <h1>Add Item</h1>

            <form method="POST">

                <label>Order ID</label>
                <input type="number" name="order_id" required>

                <label>User ID</label>
                <input type="number" name="user_id" required>

                <label>Option ID</label>
                <input type="number" name="option_id">

                <label>Custom Item</label>
                <input type="text" name="custom_item">

                <label>Quantity</label>
                <input type="number" name="quantity" required>

                <button type="submit"> Add Item </button>

            </form>

    </body>
</html>