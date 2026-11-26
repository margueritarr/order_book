<?php
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit();
    }

    require_once __DIR__ . '/../includes/db.php';

    $order_id = $_GET['order_id'] ?? 0;

    if ($order_id > 0) {
        $sql = "UPDATE orders
            SET order_status = 'Deleted'
            WHERE order_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: list_orders.php");
    exit();

?>