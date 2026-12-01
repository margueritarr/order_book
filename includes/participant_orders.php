 <?php
        $participantsSql = "
            SELECT 
                u.user_name AS participant_name,
                uo.participation_status,
                COALESCE(g.group_name,'-') AS group_name,
                CASE
                    WHEN uo.participation_status = 'Opted Out' THEN 'Opted Out'
                    ELSE COALESCE(oo.option_name, oi.custom_item, 'No order submitted yet')
                END AS item_name,
                COALESCE(oi.order_quantity, 0) AS order_quantity

            FROM user_order uo
            
            LEFT JOIN orders o 
                ON uo.order_id = o.order_id

            LEFT JOIN user u 
                ON uo.order_user = u.user_id

            LEFT JOIN group_members gm 
            ON uo.order_user = gm.user_id AND gm.group_id = o.group_id

            LEFT JOIN groups g 
            ON gm.group_id = g.group_id
                        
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
 ?>
 
 
 
 
    <table class="participantOrdersTable">
        <tr>
            <th>Name</th>
            <th>Group</th>
            <th>Item</th>
            <th>Quantity</th>
        </tr>
        <?php if ($participantsResult && $participantsResult->num_rows > 0): ?>
            <?php while ($row = $participantsResult->fetch_assoc()): ?>
                
                <tr>
                    <td><?= htmlspecialchars($row['participant_name'] ?? 'None'); ?></td>
                    <td><?= htmlspecialchars($row['group_name'] ?? '-'); ?></td>
                    <td>
                        <?php if (($row['participation_status'] ?? '') === 'Opted Out'): ?>
                            <span class="optedOutRemark">Opted Out</span>
                        <?php else: ?>
                            <?= htmlspecialchars($row['item_name'] ?? 'None'); ?>
                        <?php endif; ?>
                    </td>
                    <td><?= (($row['participation_status'] ?? '') === 'Opted Out') ? '-' : (int)$row['order_quantity']; ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4">No orders submitted yet.</td>
            </tr>
        <?php endif; ?>
    </table>