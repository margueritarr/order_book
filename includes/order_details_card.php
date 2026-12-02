<?php
    $order_id = $_GET['order_id'] ?? 0;
    $user_id  = (int)$_SESSION['user_id'];

    $order = getOrderIfAllowed($conn, $order_id, $user_id);

    // check if user is order ticket owner - to determine which buttons  to enable/disable
    $isOwner = ($order && ((int)$order['order_owner'] === $user_id));

    // check if user is order ticket participant - to determine which buttons  to enable/disable
    $isParticipant = ($order && isOrderParticipant($conn, $order_id, $user_id));
?>



    <div class="orderDetailsCard">
        <?php if ($order) : ?>

            <p class="<?= ($order['order_status'] === 'Active') ? 'statusOpen' : 'statusClosed'; ?>">
                                    <?= htmlspecialchars($order['order_status']); ?></p>    

            <h3>Order Name: <?=htmlspecialchars($order['order_title']);?></h3>
            <br>
            <h4><strong>Shop: </strong><?=htmlspecialchars($order['shop_name']);?></h4>
            <h4><strong>Date: </strong><?=htmlspecialchars($order['order_date']);?></h4>
            <h4><strong>Closes: </strong><?=htmlspecialchars($order['order_close']);?></h4>
            <h4><strong>Owner: </strong><?=htmlspecialchars($order['user_name']);?></h4>
            <br>
        
               
        <div>
            <h4>Order Options:</h4>
                <?php include ROOT_PATH . '/includes/order_options.php'; ?>
        </div>
        <br>
        
        <div class="participantOrders">
            <h4>Participants & Submitted Orders:</h4>
                <?php include ROOT_PATH . '/includes/participant_orders.php'; ?>
 
        </div>
        <div class="orderDetailsActions">
            <!-- set up dynamic buttons -->

            <!-- if order ticket is active display edit and delete button -->
            <?php if ($order['order_status'] === 'Active'): ?>
                <?php if ($isParticipant): ?>
                    <!-- edit MY order buttons and duplicate order button for all participants -->
                    <a href="<?= BASE_URL; ?>/orders/edit_my_order.php?order_id=<?= $order['order_id']; ?>" class="createOrderBtn">Edit My Order</a>
                <?php endif; ?>

                <!-- buttons for order ticket owners only -->
                <?php if ($isOwner): ?>
                            <a href="<?= BASE_URL; ?>/orders/edit_order.php?order_id=<?= $order['order_id']; ?>" class="createOrderBtn">Edit Order</a>
                            <!-- use POST for delete_order.php -->
                            <form method="POST" action="<?= BASE_URL; ?>/orders/delete_order.php" style="display:inline"
                                onsubmit="return confirm('Are you sure you want to delete this order?');">
                                <input type="hidden" name="order_id" value="<?= (int)$order['order_id']; ?>">
                                <button type="submit" class="removeBtn">Delete Order</button>
                            </form>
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