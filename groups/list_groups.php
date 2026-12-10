<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $sql = " SELECT
                    g.group_id,
                    g.group_name,
                    owner.user_name AS owner_name,
                    u.user_name AS member_name

                FROM groups g

                LEFT JOIN user owner
                    ON g.created_by = owner.user_id

                LEFT JOIN group_members gm
                    ON g.group_id = gm.group_id

                LEFT JOIN user u
                    ON gm.user_id = u.user_id

                WHERE g.group_status = 'Active'
                        AND (g.created_by = ?
                            OR g.group_id IN (SELECT group_id FROM group_members WHERE user_id = ?))

                ORDER BY
                    g.group_id,
                    u.user_name";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
    

    
        $groups = [];
        while($row = $result->fetch_assoc()) {
            $groupId = $row['group_id'];
            if(!isset($groups[$groupId])){
                $groups[$groupId] = [ 'group_name' =>$row['group_name'],
                                        'owner_name' => $row['owner_name'] ?? 'Unknown',
                                        'members' => [] ];
            }

            if(!empty($row['member_name'])){
                $groups[$groupId]['members'][] = $row['member_name'];
            }
        }

?>

<!DOCTYPE html>

<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Groups</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="listGroups">
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>

            <?php include ROOT_PATH . '/includes/navbar.php'; ?>
            
            <div class="pagetitle">   
                <h2>Groups</h2>
            </div>    

            <div class = "groupsHeader">    
                <a href="<?= BASE_URL; ?>/groups/create_group.php" class="createGroupBtn"> Create New Group </a>
            </div>
        </div>  

        <main class="mainContent">
            <div class="groupsCards">
                <?php if($groups): 
                    foreach($groups as $groupId => $group):?>

                    <div class="groupCard">

                        <h4><?= htmlspecialchars($group['group_name']); ?></h4><br>
                        <h4><strong>Owner: </strong><?= htmlspecialchars($group['owner_name']); ?></h4><br>

                        <div class="groupPreviewMembers">

                            <h6>Members:</h6>
                           
                            <?php $memberPreview =array_slice($group['members'], 0, 5);
                                if (!empty($memberPreview)) :
                                    foreach($memberPreview as $member):?> 
                                        <p><?= htmlspecialchars($member); ?><br></p>
                                    <?php endforeach;  ?>

                                <?php if(count($group['members']) > 5):?><p> + 
                                            <?= count($group['members']) - 5; ?> members</p>
                                <?php endif; ?>

                            <?php else: ?>
                                <br><h6><br>No members in group.</h6>
                            <?php endif; ?>
                        </div>

                        <div class="groupActions">
                            <a href="view_group.php?group_id=<?= $groupId; ?>" class="viewBtn">View</a>
                        </div>

                    </div>

                <?php endforeach; ?>
            <?php else: ?>
                    <h6>No groups found.</h6>
            <?php endif; ?>  


            </div>
            
        </main>

    </body>
</html>