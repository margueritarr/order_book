<?php
    $order_id = $_GET['order_id'] ?? 0;
    $user_id  = (int)$_SESSION['user_id'];

    $order = getOrderIfAllowed($conn, $order_id, $user_id);

    // check if user is order ticket owner - to determine which buttons  to enable/disable
    $isOwner = ($order && ((int)$order['order_owner'] === $user_id));

     // retrieve participants for current order
    $currentParticipants = null;
    if ($order) {
        $partSql = "SELECT uo.user_order_id, 
                            u.user_name, 
                            u.user_phone_number,
                            COALESCE(g.group_name,'-') AS group_name
                    FROM user_order uo
                    
                    LEFT JOIN orders o 
                        ON uo.order_id = o.order_id

                    LEFT JOIN user u 
                        ON uo.order_user = u.user_id

                    LEFT JOIN group_members gm 
                        ON uo.order_user = gm.user_id AND gm.group_id = o.group_id

                    LEFT JOIN groups g 
                        ON gm.group_id = g.group_id

                    WHERE uo.order_id = ?
                    ORDER BY u.user_name ASC";
        $partStmt = $conn->prepare($partSql);
        $partStmt->bind_param("i", $order_id);
        $partStmt->execute();
        $currentParticipants = $partStmt->get_result();
    }


?>

    <div class="orderDetailsCard">
        <?php if ($order) : ?>

            <p class="statusOpen"><?=htmlspecialchars($order['order_status']);?></p>    

            <h3>Order Name: <?=htmlspecialchars($order['order_title']);?></h3>
            <br>
            <h4><strong>Shop: </strong><?=htmlspecialchars($order['shop_name']);?></h4>
            <h4><strong>Date: </strong><?=htmlspecialchars($order['order_date']);?></h4>
            <h4><strong>Closes: </strong><?=htmlspecialchars($order['order_close']);?></h4>
            <h4><strong>Owner: </strong><?=htmlspecialchars($order['user_name']);?></h4>
            <br>
        
            <h4>Current Participants:</h4>
                <table class="participantOrdersTable">
                        <tr>
                            <th>Name</th>
                            <th>Group</th>
                            <th>Phone Number</th>
                        </tr>
                    
                    <?php if ($currentParticipants && $currentParticipants->num_rows > 0): ?>
                        <?php while ($p = $currentParticipants->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['user_name']); ?></td>
                                <td><?= htmlspecialchars($p['group_name'] ?: '-'); ?></td>  
                                <td><?= htmlspecialchars($p['user_phone_number']); ?></td>
                            </tr> 
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">No participants yet.</td>
                        </tr>
                    <?php endif; ?>
                </table><br>    
        <div>
            <h4>Order Options:</h4>
                <?php include ROOT_PATH . '/includes/order_options.php'; ?>
        </div>
        <br>
        
        <div class="participantOrders">
            <h4>Submitted Orders:</h4>
                <?php include ROOT_PATH . '/includes/participant_orders.php'; ?>
 
        </div>
        <div class="orderDetailsActions">
            <!-- set up dynamic buttons -->

            <!-- if order ticket is active display edit and delete button -->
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
                
                <?php if ($isOwner): ?>
                    <!-- if order ticket is closed, allow reopen by order_owner only, links to edit_order.php -->
                    <a href="<?= BASE_URL; ?>/orders/edit_order.php?order_id=<?= $order['order_id']; ?>" class="createOrderBtn">Reopen Order</a>
                 <?php endif; ?>     
            <?php endif; ?>   
             
            <!-- display summary and duplicate button for all active and closed orders -->
            <a href="<?= BASE_URL; ?>/restaurant_report.php?order_id=<?= $order['order_id']; ?>" class="createOrderBtn">View Summary</a>
            <a href="<?= BASE_URL; ?>/orders/duplicate_order.php?order_id=<?= $order['order_id']; ?>" class="duplicateBtn"> Duplicate Order </a>
                  
        </div>

    <?php  else: ?>
        <p>Order not found.</p>
    <?php endif; ?>

    </div>