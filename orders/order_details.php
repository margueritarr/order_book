<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }

    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

    $order_id = $_GET['order_id'] ?? 0;
    
?>

<!DOCTYPE html>
<html>
    <head>
        <title>View order</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="ordersDetails">
        <div class="fixedHeaderBar">
            <?php include '../includes/header.php'; ?>

            <?php include '../includes/navbar.php'; ?>

            
            <div class="pagetitle">     
                <h2>Order Details</h2>
            </div>  
        </div> 

            <main class=ordersDetailsMainContent>
                <div class="ordersDetailsCards">
                    <?php include ROOT_PATH . '/includes/order_details_card.php'; ?>
                </div>

            </main>

    <script src="../js/script.js"></script>

    </body>
</html>
