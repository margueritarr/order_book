<?php
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit();
    }

    require_once __DIR__ . '/../includes/db.php';

    $order_id = (int)($_GET['order_id'] ?? 0); 
    $user_id = (int)$_SESSION['user_id'];
    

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
    
    header("Location: list_orders.php");
    exit();

?>