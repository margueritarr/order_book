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

    $orderSql= "
    SELECT o.*,
            g.group_name,
            u.user_name
            
    FROM orders o
    
    LEFT JOIN groups g
        ON o.group_id = g.group_id
        
    LEFT JOIN user u
        ON o.order_owner = u.user_id
        
    WHERE o.order_id = ?";

    $stmt=$conn->prepare($orderSql);

    $stmt->bind_param("i",$order_id);

    $stmt->execute();

    $orderSqlResult = $stmt->get_result();

    $order = $orderSqlResult->fetch_assoc();

    $participantsSql = "
            SELECT 
                u.user_name AS participant_name,
                COALESCE(oo.option_name, oi.custom_item) AS item_name,
                oi.order_quantity
            FROM user_order uo
            LEFT JOIN user u 
                ON uo.order_user = u.user_id
            LEFT JOIN order_items oi 
                ON uo.user_order_id = oi.user_order_id
            LEFT JOIN order_options oo 
                ON oi.option_id = oo.option_id
            WHERE uo.order_id = ?
            ORDER BY u.user_name ASC
            ";

        $pStmt = $conn->prepare($participantsSql);
        $pStmt->bind_param("i", $order_id);
        $pStmt->execute();
        $participantsResult = $pStmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Group Order Recording System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

    <body class="ordersDetails">

    <?php include '../includes/header.php'; ?>

    <?php include '../includes/navbar.php'; ?>

        <main class=ordersDetailsMainContent>
            <div class="pagetitle">     
                <h2>Order Details</h2>
            </div>  
            <div class="ordersDetailsCards">
                
                <div class="orderDetailsCard">
                    <?php if ($order) { ?>

                        <p class="statusOpen"><?=$order['order_status'];?></p>    
                        <h3><?=$order['order_title'];?></h3>
                        <br>
                        <p><strong>Date: </strong><?=$order['shop_name'];?></p>
                        <p><strong>Date: </strong><?=$order['order_date'];?></p>
                        <p><strong>Closes: </strong><?=$order['order_close'];?></p>
                        <p><strong>Owner: </strong><?=$order['user_name'];?></p>
                        <p><strong>Group: </strong><?=$order['group_name'];?></p>
                        <br>
                    <?php } else { ?>
                        <p>Order not found.</p>
                    <?php } ?>
                    
                    <div>
                        <h6>Order Options:</h6>
                            <?php include ROOT_PATH . '../includes/order_options.php'; ?>
                    </div>
                    <br>
                    <div>
                    <h6>My Order:</h6>
                        <label class="orderInput">Item</label>

                        <input type="text" class="orderInput" placeholder="Enter item">
                        <label class="orderInput">Quantity</label>

                        <input type="number" class="orderInput" value="1">

                        <button class="createOrderBtn">Submit Order</button> 
                    </div>
                    <br>
                    <div class="participantOrders">
                        <h6>Submitted Orders:</h6>
                            <table class="participantOrdersTable">
                                    <tr>
                                        <th>Name</th>
                                        <th>Item</th>
                                        <th>Quantity</th>
                                    </tr>
                                        <?php if ($participantsResult && $participantsResult->num_rows > 0) { ?>
                                            <?php while ($row = $participantsResult->fetch_assoc()) { ?>
                                                <tr>
                                                    <td><?= $row['participant_name'] ?? 'None'; ?></td>
                                                    <td><?= $row['item_name'] ?? 'None'; ?></td>
                                                    <td><?= $row['order_quantity'] ?? 0; ?></td>
                                                </tr>
                                                <?php } ?>
                                                <?php } else { ?>
                                                    <tr>
                                                        <td colspan="3">No orders submitted yet.</td>
                                                    </tr>
                                                <?php } ?>
                                </table>
                        
                    </div>
                    <div class="orderDetailsActions">
                        <button class="duplicateBtn">Duplicate Order</button>
                        <button class="removeBtn">Delete Order</button>
                    </div>
                </div>
            
            </div>

        </main>

    <script src="js/script.js"></script>

    </body>
</html>
