<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }

    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

$sql = "

SELECT
    g.group_id,
    g.group_name,
    u.user_name

FROM groups g

LEFT JOIN group_members gm
    ON g.group_id = gm.group_id

LEFT JOIN user u
    ON gm.user_id = u.user_id

ORDER BY
    g.group_id,
    u.user_name

";

$result = $conn->query($sql);

?>

<!DOCTYPE html>

<html>
    <head>
        <title>Groups</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="listGroups">
        <div class="fixedHeaderBar">
            <?php include '../includes/header.php'; ?>

            <?php include '../includes/navbar.php'; ?>
            
            <div class="pagetitle">   
                <h2>Groups</h2>
            </div>    

            <div class = "groupsHeader">    
                <a href="../groups/create_group.php" class="createGroupBtn"> Create New Group </a>
            </div>
        </div>  

        <main class="mainContent">
            <div class="groupsCards">

                <?php

                    $groups = [];
                    while($row = $result->fetch_assoc()) {
                        $groupId = $row['group_id'];
                        if(!isset($groups[$groupId])){
                            $groups[$groupId] = [ 'group_name' =>$row['group_name'],'members' => [] ];
                        }

                        if(!empty($row['user_name'])){
                            $groups[$groupId]['members'][] = $row['user_name'];
                        }
                    }

                    foreach($groups as $groupId => $group){
                ?>

                <div class="groupCard">

                    <h4><?= $group['group_name']; ?></h4>

                    <div class="groupPreviewMembers">

                        <h6>Members:</h6>

                        <?php

                            $memberPreview =
                                array_slice(
                                    $group['members'],
                                    0,
                                    5
                                );

                            foreach($memberPreview as $member){

                        ?>

                            <p><?= $member; ?></p>

                        <?php

                        }

                        ?>

                        <?php

                            if(
                                count($group['members']) > 5
                            ){

                        ?>

                            <p>+<?= count($group['members']) - 5; ?>members</p>

                        <?php

                        }

                        ?>

                    </div>

                    <div class="groupActions">
                        <a href="view_group.php?group_id=<?= $groupId; ?>" class="viewBtn">View</a>
                        <a href="edit_group.php?group_id=<?= $groupId; ?>" class="viewBtn">Edit</a>
                    </div>

                </div>

                <?php

                }

                ?>

            </div>
            

        </main>



    </body>
</html>