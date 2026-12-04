<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $group_id = (int)($_GET['group_id'] ?? 0);
    $errors = [];

    // check if user is a member of the group to pull groups that members are in

    $group = null;
    if($group_id > 0) {
        $checkAccess = "SELECT g.* 
                            FROM groups g
                            LEFT JOIN group_members gm ON g.group_id = gm.group_id
                            WHERE g.group_id = ? 
                                AND g.group_status = 'Active' 
                                AND (g.created_by = ? OR gm.user_id = ?)";
        $checkAccessStmt = $conn->prepare($checkAccess);
        $checkAccessStmt->bind_param('iii',$group_id,$user_id,$user_id);
        $checkAccessStmt->execute();
        $group = $checkAccessStmt->get_result()->fetch_assoc();
        
        $isCreator = $group && ((int)$group['created_by'] === $user_id); 
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $group) {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete_group' && $isCreator) {
            $stmt = $conn->prepare("UPDATE groups
                                        SET group_status = 'Deleted'
                                        WHERE group_id = ?");
            $stmt->bind_param("i", $group_id);
            $stmt->execute();

            header("Location: " . BASE_URL . "/groups/list_groups.php");
            exit();
        }
        
        if ($action === 'remove_member' && $isCreator) {
             $remove_user_id = (int)($_POST['remove_user_id'] ?? 0);
             if ($remove_user_id > 0 && ($isCreator || $remove_user_id === $user_id)) {
                $stmt = $conn->prepare("DELETE FROM group_members 
                                        WHERE group_id = ? 
                                        AND user_id = ?");
    
                $stmt->bind_param("ii", $group_id, $remove_user_id);
                $stmt->execute();
             }

        }

        if ($action === 'save_changes' && $isCreator) {
            $new_group_name = $_POST['group_name'] ?? '';
            if (!empty($new_group_name)) {
                $stmt = $conn->prepare("UPDATE groups
                                            SET group_name = ?
                                            WHERE group_id = ?");
                $stmt->bind_param("si", $new_group_name, $group_id);
                $stmt->execute();
            }

            $newMembers = $_POST['new_members'] ?? '';
            list($validPhones, $invalidPhones) = parsePhoneList($newMembers);

            if (!empty($invalidPhones)) { 
                $errors[] = "These phone numbers were not added (invalid): " . implode(', ', $invalidPhones); }

                
                if (!empty($newMembers)) {
                
                foreach ($validPhones as $phone) {

                    $lookupStmt = $conn->prepare("SELECT user_id FROM user WHERE user_phone_number = ?");
                    $lookupStmt->bind_param("s", $phone);
                    $lookupStmt->execute();
                    $userRes = $lookupStmt->get_result();

                    if ($uRow = $userRes->fetch_assoc()) {
                        $member_user_id = $uRow['user_id'];
                    } else {
                        $createStmt = $conn->prepare("INSERT INTO user (user_name, user_phone_number) VALUES ('Pending Username', ?)");
                        $createStmt->bind_param("s", $phone);
                        $createStmt->execute();
                        $member_user_id = $createStmt->insert_id;
                    }

                    $dupStmt = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
                    $dupStmt->bind_param("ii", $group_id, $member_user_id);
                    $dupStmt->execute();
                    if ($dupStmt->get_result()->num_rows === 0) {
                        $insStmt = $conn->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
                        $insStmt->bind_param("ii", $group_id, $member_user_id);
                        $insStmt->execute();
                    }
                }
            }

        if (empty($errors)) {
            header("Location: " . BASE_URL . "/groups/view_group.php?group_id=" . $group_id);
            exit();
        }
            
        }
    }

    $membersResult = null;
    if ($group) {
        $membersSql = "SELECT u.user_id, u.user_name, u.user_phone_number
                        FROM group_members gm
                        JOIN user u ON gm.user_id = u.user_id
                        WHERE gm.group_id = ?
                        ORDER BY u.user_name ASC";

        $memStmt = $conn->prepare($membersSql);
        $memStmt->bind_param("i", $group_id);
        $memStmt->execute();
        $membersResult = $memStmt->get_result();
    }


?>

<!DOCTYPE html>

<html>
    <head>
        <title>Edit group</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body>
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>
            <?php include ROOT_PATH . '/includes/navbar.php'; ?>
            
            <div class="pagetitle"> 
                <h2>Edit group members</h2>
            </div>
        </div>

            <main class="editGroupMainContent">
                <?php foreach ($errors as $e): ?><p class="errorMsg"><?= htmlspecialchars($e); ?></p><?php endforeach; ?>
                <div class="editGroupCard">

                <?php if ($group): ?>
                    <form method="POST" class="editGroupForm">
                        <label><h4>Group Name:</h4></label>
                        <input type="text" name="group_name" value="<?=htmlspecialchars($group['group_name']);?>" required>
                        <br><br>
                        
                        <h4>Add New Member:</h4>
                        <label><h6>Enter phone number:</h6></label>
                        <div class="newOptions">
                            <input type="tel" id="phoneInput" class="groupInput" placeholder="601112345678">
                            <button type="button" id="addPhoneBtn" class="createGroupBtn">Add member</button>
                            <input type="hidden" id="newMembersHidden" name="new_members" value="">
                        </div>

                        <div class="usersToAdd">
                            <h6>Users to add to group:</h6><br>
                            <div id="pendingMembersContainer"></div>
                        </div>

                        <h4>Current Group Members:</h4>
                            <?php if ($membersResult && $membersResult->num_rows > 0): ?>
                                <?php while ($m = $membersResult->fetch_assoc()): ?>
                                    <div class="groupMemberList">
                                        <span><?= htmlspecialchars($m['user_name']); ?> (<?= htmlspecialchars($m['user_phone_number']); ?>)</span>
                                        <button type="submit" name="action" value="remove_member" class="removeBtn" 
                                                onclick="document.getElementById('remove_user_id').value='<?= $m['user_id']; ?>'; return confirm('Remove this member?');">
                                                Remove</button>
                                    </div>                 
                                <?php endwhile; ?>
                                    <input type="hidden" id="remove_user_id" name="remove_user_id" value="">
                            <?php else: ?>
                                <p>No members in this group yet.</p>
                            <?php endif; ?>
                            <br>
                            
                        <?php if ($isCreator): ?>
                        <div class="editGroupActions">            
                            <button type="submit" name="action" value="save_changes" class="createGroupBtn">Save changes</button>
                            <button type="submit" name="action" value="delete_group" class="removeBtn" onclick="return confirm('Delete this group?');">Delete group</button>
                        </div>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <p>Group not found or you do not have permission to edit this group.</p>
                <?php endif; ?>    
                </div>
            </main>
            <script src="../js/script.js"></script>
    </body>
</html>