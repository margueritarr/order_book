<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }

    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

?>

<!DOCTYPE html>
<html>
    <head>
        <title>Orders</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="listOrders">
        <div class="fixedHeaderBar">
            <?php include '../includes/header.php'; ?>

            <?php include '../includes/navbar.php'; ?>

                
                    <div class="pagetitle">    
                        <h2>Orders</h2>
                    </div>
                    <div class = "filterHeader">
                        
                        <div class = "filterBar">
                            <button class = "filterBtn">All</button>    
                            <button class = "filterBtn">Owned by me</button>
                            <button class = "filterBtn">Owned by others</button>
                        </div>
                        <a href="/order_book/orders/create_order.php" class="createOrderBtn"> Create New Order </a>
                        
                    </div>
        </div>
        
        <main class="mainContent">
            <div>
                <h3>Upcoming Orders</h3>
                <?php include ROOT_PATH . '../includes/active_list_orders.php'; ?>
            </div>

            <div>
                <h3>Past Orders</h3>
                <?php include ROOT_PATH . '../includes/closed_list_orders.php'; ?>
            </div>

        </main>

    <script src="js/script.js"></script>

    </body>
</html>
