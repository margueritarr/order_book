 <?php
        $participantsSql = "
            SELECT 
                u.user_name AS participant_name,
                COALESCE(g.group_name,'-') AS group_name,
                COALESCE(oo.option_name, oi.custom_item,'No order submitted yet') AS item_name,
                COALESCE(oi.order_quantity, 0) AS order_quantity

            FROM user_order uo
            
            LEFT JOIN orders o 
                ON uo.order_id = o.order_id

            LEFT JOIN user u 
                ON uo.order_user = u.user_id

            LEFT JOIN groups g 
                ON o.group_id = g.group_id

            LEFT JOIN group_members gm 
                ON uo.order_user = gm.user_id
                        
            LEFT JOIN order_items oi 
            ON uo.user_order_id = oi.user_order_id
        
            LEFT JOIN order_options oo 
            ON oi.option_id = oo.option_id
            
            WHERE uo.order_id = ?
            
            ORDER BY u.user_name ASC";

        $pStmt = $conn->prepare($participantsSql);
        $pStmt->bind_param("i", $order_id);
        $pStmt->execute();
        $participantsResult = $pStmt->get_result();

        $userHasOrder = false;
 ?>
 
 
 
 
    <table class="participantOrdersTable">
            <tr>
                <th>Name</th>
                <th>Group</th>
                <th>Item</th>
                <th>Quantity</th>
            </tr>
                <?php if ($participantsResult && $participantsResult->num_rows > 0) { ?>
                    <?php while ($row = $participantsResult->fetch_assoc()) { ?>
                        <?php if(($row['participant_name']==($_SESSION['user_name'] ?? '')) && $row['order_quantity'] > 0){ $userHasOrder = true;} ?>
                        <tr>
                            <td><?= $row['participant_name'] ?? 'None'; ?></td>
                            <td><?= $row['group_name'] ?? 'None';?></td>
                            <td><?= $row['item_name'] ?? 'None'; ?></td>
                            <td><?= $row['order_quantity'] ?? 0; ?></td>
                        </tr>
                        <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="4">No orders submitted yet.</td>
                            </tr>
                        <?php } ?>
        </table>
