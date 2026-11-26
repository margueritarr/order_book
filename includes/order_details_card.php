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
                
                    <form method="POST" action="add_item.php">
                        <input type="hidden" name="user_id" value="<?= $_SESSION['user_id']; ?>">
                        <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                        <input type="hidden" id="selected_option_id" name="option_id">

                        <label class="orderInput">Item</label>
                        <input type="text" class="orderInput" name="custom_item" placeholder="Enter item">
                        
                        <label class="orderInput">Quantity</label>
                        <input type="number" class="orderInput" name="quantity" value="1">

                        <button type="submit" class="submitOrderBtn">Submit Order</button>
                    </form> 
        </div>
        <br>
        <div class="participantOrders">
            <h6>Submitted Orders:</h6>
                <?php include ROOT_PATH . '../includes/participant_orders.php'; ?>
 
        </div>
        <div class="orderDetailsActions">
            <?=$userHasOrder ? '<button class="createOrderBtn">Edit My Order</button>' : ''; ?>
            <a href="<?= BASE_URL; ?>/orders/duplicate_order.php?order_id=<?= $order['order_id']; ?>" class="duplicateBtn"> Duplicate Order </a>
            <a href="<?= BASE_URL; ?>/orders/edit_order.php?order_id=<?=$order['order_id'];?>" class="createOrderBtn"> Edit Order </a>
            <a href="<?= BASE_URL; ?>/orders/delete_order.php?order_id=<?=$order['order_id'];?>" class="removeBtn"> Delete Order </a>
            
        </div>
    </div>