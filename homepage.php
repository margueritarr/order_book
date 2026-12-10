<?php
    require_once __DIR__ . '/includes/auth_check.php';
      
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Group Order Recording System</title>
        <link rel="stylesheet" href="css/style.css">
    </head>
    
    <body class="homepage">
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>

            <?php include ROOT_PATH . '/includes/navbar.php'; ?>
            
                <div class="pagetitle">   
                    <h2>Dashboard</h2>
                </div> 

                <div class = "filterHeader">
                    
                    <div class = "filterBar">
                        <?php include ROOT_PATH . '/includes/filter_bar.php'; ?>
                    </div>
                    <a href="<?= BASE_URL; ?>/orders/create_order.php" class="createOrderBtn"> Create New Order </a>
                    
                </div>
        </div>
    <main class="mainContent">
            <div>
                <h3>Upcoming Orders</h3>
                <?php include ROOT_PATH . '/includes/active_list_orders.php'; ?>
            </div>
        
    </main>

    <script src="js/script.js"></script>

    </body>
</html>