<?php
    $user_id = $_SESSION['user_id'];
    
    //for filter bar
    $ownerFilter = $ownerFilter ?? ($_GET['owner'] ?? 'all');
    // classify all, mine and others filter
    $ownerWhere = "(o.order_owner = ? OR EXISTS (SELECT 1 FROM user_order uo_chk WHERE uo_chk.order_id = o.order_id AND uo_chk.order_user = ?))";
    if ($ownerFilter === 'mine') {
        $ownerWhere = "o.order_owner = ? AND ? IS NOT NULL";
    } elseif ($ownerFilter === 'others') {
        $ownerWhere = "o.order_owner != ? AND EXISTS (SELECT 1 FROM user_order uo_chk WHERE uo_chk.order_id = o.order_id AND uo_chk.order_user = ?)";
    }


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

            uo_me.participation_status,

            GROUP_CONCAT(DISTINCT u2.user_name ORDER BY u2.user_name ASC SEPARATOR', ') AS participant_name    
    
    FROM orders o
    
    LEFT JOIN groups g
        ON o.group_id = g.group_id
        
    LEFT JOIN user u
        ON o.order_owner = u.user_id
    
    LEFT JOIN user_order uo_me
        ON o.order_id = uo_me.order_id AND uo_me.order_user = ?

    LEFT JOIN user_order uo
        ON o.order_id = uo.order_id

    LEFT JOIN user u2
        ON uo.order_user = u2.user_id
    
    WHERE $ownerWhere
      
    AND o.order_status = 'Closed'
    
    GROUP BY o.order_id,
                o.order_title,
                o.order_owner,
                o.order_date,
                o.order_close,
                o.shop_name,
                o.order_status,
                g.group_name,
                u.user_name,
                uo_me.participation_status

    ORDER BY o.order_date DESC";

    $stmt = $conn->prepare($closedOrdersSql);

    $stmt->bind_param("iii",$user_id, $user_id, $user_id);

    $stmt->execute();

    $closedOrders = $stmt->get_result();
?>

    <div class="pastOrdersCards">
        <?php if ($closedOrders && $closedOrders->num_rows > 0): ?>
            <?php while($order = $closedOrders->fetch_assoc()): ?>
                <div class="pastOrderCard">
                    <p class="statusClosed"><?=htmlspecialchars($order['order_status'] ?? 'NA');?></p>  
                    
                    <?php if (($order['participation_status'] ?? '') === 'Opted Out'): ?>
                        <p class="statusOptedOut">Opted Out</p>
                    <?php endif; ?>

                    <h5><strong><?=htmlspecialchars($order['order_title'] ?? 'None');?></strong></h5>
                    <p><strong>Shop Name: </strong><?=htmlspecialchars($order['shop_name'] ?? 'None');?></p>
                    <p><strong>Date: </strong><?=htmlspecialchars($order['order_date'] ?? 'None');?></p>
                    <p><strong>Closes: </strong><?=htmlspecialchars($order['order_close'] ?? 'None');?></p>
                    <p><strong>Owners: </strong><?=htmlspecialchars($order['owner_name'] ?? 'None');?></p>
                    <p><strong>Members: </strong><?=htmlspecialchars($order['participant_name'] ?? 'None');?></p>
                    
                    <a href="<?= BASE_URL; ?>/orders/order_details.php?order_id=<?=$order['order_id'];?>" class="viewBtn"> View Order </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <h6>No past orders found.</h6>
        <?php endif; ?>
    </div>