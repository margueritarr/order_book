<?php
    $user_id = $_SESSION['user_id'];

    $closedOrdersSql = "
    SELECT o.order_id,
            o.order_title,
            o.order_owner,
            o.order_date,
            o.order_close,
            o.shop_name,
            o.order_status,
            
            g.group_name,
            
            u.user_name AS owner_name,

            GROUP_CONCAT(u2.user_name SEPARATOR', ') AS participant_name    
    
    FROM orders o
    
    LEFT JOIN groups g
        ON o.group_id = g.group_id
        
    LEFT JOIN user u
        ON o.order_owner = u.user_id

    LEFT JOIN user_order uo
        ON o.order_id = uo.order_id

    LEFT JOIN user u2
        ON uo.order_user = u2.user_id
    
    WHERE (
            o.order_owner = ?
            OR
            uo.order_user = ?
            )
    
    AND o.order_status = 'Closed'
    
    GROUP BY o.order_id,
                o.order_title,
                o.order_owner,
                o.order_date,
                o.order_close,
                o.shop_name,
                o.order_status,
                g.group_name,
                u.user_name

    ORDER BY o.order_date DESC";

    $stmt = $conn->prepare($closedOrdersSql);

    $stmt->bind_param("ii",$user_id,$user_id);

    $stmt->execute();

    $closedOrders = $stmt->get_result();
?>

    <div class="pastOrdersCards">
        <?php if ($closedOrders && $closedOrders->num_rows > 0) {?>
        <?php while($order = $closedOrders->fetch_assoc()) { ?>
            <div class="pastOrderCard">
                <p class="statusClosed"><?=$order['order_status'] ?? 'NA';?></p>    
                <h5><?=$order['order_title'] ?? 'None';?></h5>
                <p><strong>Shop Name: </strong><?=$order['shop_name'] ?? 'None';?></p>
                <p><strong>Date: </strong><?=$order['order_date'] ?? 'None';?></p>
                <p><strong>Closes: </strong><?=$order['order_close'] ?? 'None';?></p>
                <p><strong>Owners: </strong><?=$order['owner_name'] ?? 'None';?></p>
                <p><strong>Groups: </strong><?=$order['group_name'] ?? 'None';?></p>
                <p><strong>Members: </strong><?=$order['participant_name'] ?? 'None';?></p>
                
                <a href="<?= BASE_URL; ?>/orders/order_details.php?order_id= <?=$order['order_id'];?>" class="viewBtn"> View Order </a>
            </div>
        <?php } ?>
        <?php } ?>
    </div>