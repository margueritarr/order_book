<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $group_id = $_GET['group_id'] ?? '';
    $group = null;
    $members = [];

    
    
    // check if user is a member of the group to pull groups that members are in
    
    if($group_id > 0) {
        $checkAccess = "SELECT DISTINCT g.*,
                                        u.user_name AS owner_name
                            
                            FROM groups g

                            LEFT JOIN user u
                                ON g.created_by = u.user_id

                            LEFT JOIN group_members gm 
                                ON g.group_id = gm.group_id

                            WHERE g.group_id = ? 
                                AND g.group_status = 'Active' 
                                AND (g.created_by = ? 
                                OR gm.user_id = ?)";

        $checkAccessStmt = $conn->prepare($checkAccess);
        $checkAccessStmt->bind_param('iii',$group_id,$user_id,$user_id);
        $checkAccessStmt->execute();
        $group = $checkAccessStmt->get_result()->fetch_assoc(); 
        
        $isCreator = $group && ((int)$group['created_by'] === $user_id); 
    }

    

    if ($group) {
        $memStmt = $conn->prepare("SELECT u.*
                                    FROM group_members gm
                                    JOIN user u 
                                        ON gm.user_id = u.user_id
                                    WHERE gm.group_id = ?
                                    ORDER BY u.user_name ASC
        ");
        $memStmt->bind_param("i", $group_id);
        $memStmt->execute();
        $result = $memStmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $members[] = $row;
        }
    }

?>

<!DOCTYPE html>

<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>View Group</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="viewGroup">
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>
            <?php include ROOT_PATH . '/includes/navbar.php'; ?>
             
            <div class="pagetitle"> 
                <h2>View Group</h2> 
            </div>    
        </div> 
        
        <main class="viewGroupMainContent"> 
            <div class="viewGroupCard">
            
            <?php if ($group): ?>

            <h4><strong>Group name: </strong><?= htmlspecialchars($group['group_name']);?></h4><br>
            <h4><strong>Owner: </strong><?= htmlspecialchars($group['owner_name']); ?></h4><br>

                <div class="groupMembers">
                    <h4>Members:</h4>
                    <?php if (!empty($members)): ?>

                        <?php foreach($members as $member): ?>
                            <div class="memberCard">
                                <h6> <?= htmlspecialchars($member['user_name']); ?> [ <?= htmlspecialchars($member['user_phone_number']); ?> ]</h6>
                            </div>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <h6>No members in group.</h6>
                    <?php endif; ?>
                </div>
            </div>

            <br>

            <div class="groupActions">   
                <?php if ($isCreator): ?>             
                    <a href="edit_group.php?group_id=<?= $group_id; ?>" class="createGroupBtn"> Edit Group</a>
                <?php endif; ?>

                <!-- redirect to edit_group's delete group action -->
                <?php if ((int)$group['created_by'] === $user_id): ?>
                    <form method="POST" action="<?= BASE_URL; ?>/groups/edit_group.php?group_id=<?= $group_id; ?>"
                        onsubmit="return confirm('Delete this group?');" style="display:inline">
                        <input type="hidden" name="action" value="delete_group">
                        <button type="submit" class="removeBtn">Delete Group</button>
                    </form>
                <?php endif; ?>

                <a href="<?= BASE_URL; ?>/orders/create_order.php?group_id=<?= $group_id; ?>" class="createOrderBtn"> Create New Order </a>
            </div>
            <?php else: ?>
                <h6>Group not found or you do not have access to view it.</h6>
            <?php endif; ?>
        </main>

    </body>
</html>