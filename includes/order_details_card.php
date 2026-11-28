<?php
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

    // check if user is order ticket owner - to determine which buttons  to enable/disable
    $isOwner = ($order && ($order['order_owner'] == $_SESSION['user_id']));

?>

    <div class="orderDetailsCard">
        <?php if ($order) { ?>

            <p class="statusOpen"><?=$order['order_status'];?></p>    
            <h3><?=$order['order_title'];?></h3>
            <br>
            <p><strong>Shop: </strong><?=$order['shop_name'];?></p>
            <p><strong>Date: </strong><?=$order['order_date'];?></p>
            <p><strong>Closes: </strong><?=$order['order_close'];?></p>
            <p><strong>Owner: </strong><?=$order['user_name'];?></p>
            <p><strong>Group: </strong><?=$order['group_name'];?></p>
            <br>
                
        <div>
            <h6>Order Options:</h6>
                <?php include ROOT_PATH . '/includes/order_options.php'; ?>
        </div>
        <br>
        <div>

        </div>
        <br>
        <div class="participantOrders">
            <h6>Submitted Orders:</h6>
                <?php include ROOT_PATH . '/includes/participant_orders.php'; ?>
 
        </div>
        <div class="orderDetailsActions">
            <!-- set up dynamic buttons -->
            
            <!-- display edit and delete button for active orders -->
            <?php if ($order['order_status'] === 'Active'): ?>
                <!-- edit MY order buttons and duplicate order button for all users -->
                <a href="<?= BASE_URL; ?>/orders/edit_my_order.php?order_id=<?= $order['order_id']; ?>" class="createOrderBtn">Edit My Order</a>
                
                <!-- buttons for order ticket owners only -->
                    <?php if ($isOwner): ?>
                    <a href="<?= BASE_URL; ?>/orders/edit_order.php?order_id=<?= $order['order_id']; ?>" class="createOrderBtn">Edit Order</a>
                        <a href="<?= BASE_URL; ?>/orders/delete_order.php?order_id=<?= $order['order_id']; ?>" class="removeBtn" onclick="return confirm('Are you sure you want to delete this order?');">Delete Order</a>
                    <?php endif; ?>
                
                <?php else: ?>
                    <p><strong>This order is closed.</strong> <br> No further items can be added or edited.</p>
            <?php endif; ?>
            
            <!-- display duplicate button for all active and closed orders -->
            <a href="<?= BASE_URL; ?>/orders/duplicate_order.php?order_id=<?= $order['order_id']; ?>" class="duplicateBtn"> Duplicate Order </a>
            
            
        </div>

    <?php } else { ?>
        <p>Order not found.</p>
    <?php } ?>

    </div>