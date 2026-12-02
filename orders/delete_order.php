<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $order_id = (int)($_POST['order_id'] ?? 0); 

    if ($order_id > 0) {
        $sql = "UPDATE orders
            SET order_status = 'Deleted'
            WHERE order_id = ?
             AND order_owner = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: " . BASE_URL . "/orders/list_orders.php");
    exit();

?>