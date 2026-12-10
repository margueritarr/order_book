<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $order_id = $_GET['order_id'] ?? 0;
    
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>View order</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="ordersDetails">
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>

            <?php include ROOT_PATH . '/includes/navbar.php'; ?>

            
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
