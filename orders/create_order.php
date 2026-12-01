<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    
    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';
    $user_id  = (int)$_SESSION['user_id'];
    $preselected_group = (int)($_GET['group_id'] ?? 0);

    // retrieve groups involving logged in user as creator or group member
    $groupStmt = $conn->prepare("SELECT DISTINCT g.* 
                                FROM groups g
                                LEFT JOIN group_members gm 
                                    ON g.group_id = gm.group_id
                                WHERE group_status = 'Active'
                                    AND (g.created_by = ? OR gm.user_id = ?)
                                ORDER BY g.group_name ASC");
    $groupStmt->bind_param("ii",$user_id,$user_id);
    $groupStmt->execute();
    $groups = $groupStmt->get_result();


    // insert new order input to database

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {

        $order_title = $_POST['order_title'];
        $order_owner = $_SESSION['user_id'];
        $order_date =$_POST['order_date'];
        $order_close =$_POST['order_close'];
        $shop_name = $_POST['shop_name'];
        $group_id = !empty($_POST['group_id'])? (int)$_POST['group_id']: null;

        $options = $_POST['newOptions'] ?? '';


    // if group is not selected, then use group_id='null'
        if(!empty($group_id)){
            $sql = "INSERT INTO orders
                    (order_title, order_owner, order_date, order_close, shop_name, group_id, order_status)
                    VALUES
                    (?, ?, ?, ?, ?, ?, 'Active')";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sisssi",
                $order_title,
                $order_owner,
                $order_date,
                $order_close,
                $shop_name,
                $group_id
            );
        } else {
            $sql = "INSERT INTO orders
                    (order_title, order_owner, order_date, order_close, shop_name, order_status)
                    VALUES
                    (?, ?, ?, ?, ?, 'Active')";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sisss",
                $order_title,
                $order_owner,
                $order_date,
                $order_close,
                $shop_name,
            );
        }
    
            $stmt->execute();
            $order_id = $stmt->insert_id;


    // establish user_order for all participants - from group and individual/additional members
    function addParticipantToOrder($conn, $order_id, $participant_id) {
        $checkParticipant = $conn->prepare("SELECT 1 
                                                FROM user_order 
                                                WHERE order_id = ? 
                                                    AND order_user = ?");
        $checkParticipant->bind_param("ii", $order_id, $participant_id);
        $checkParticipant->execute();

        if ($checkParticipant->get_result()->num_rows === 0 ) {
            $insertParticipantStmt =  $conn->prepare("INSERT INTO user_order (order_id,order_user)
                                                                            VALUES (?,?)");
            $insertParticipantStmt->bind_param("ii",$order_id, $participant_id);
            $insertParticipantStmt->execute();
        }
        
    }

    // establish user_order for participants - group
    if(!empty($group_id)){
        $groupMembersSql = " SELECT user_id
                                FROM group_members
                                WHERE group_id = ?";
        $groupStmt = $conn->prepare($groupMembersSql);
        $groupStmt->bind_param("i", $group_id);
        $groupStmt->execute();
        $groupMembers = $groupStmt->get_result();

        while($member = $groupMembers->fetch_assoc()) {
            addParticipantToOrder($conn, $order_id, (int)$member['user_id']);
        
        }
    }

      //establish user_order for participants - additional members column
      // first check whether phone numbers in additional members is in database user table
        
    $additionalMembers =$_POST['new_members'] ?? '';

    if(!empty($additionalMembers)){
        $memberList = explode(',',$additionalMembers);
        foreach($memberList as $rawPhone){
            $phone = normalizePhone($rawPhone);
                if ($phone === false) continue; 
            if ($phone === '') continue;

            $userLookupSql = "SELECT user_id
                                FROM user
                                WHERE user_phone_number = ?";
            $lookupStmt = $conn->prepare($userLookupSql);
            $lookupStmt->bind_param("s",$phone);
            $lookupStmt->execute();
            $userResult =$lookupStmt->get_result();

            // if user exists in database user table, then prepare to insert into user_order

            if($userRow =$userResult->fetch_assoc()){
                $member_user_id = $userRow['user_id'];
            }

            // if user DOES NOT exists in database user table, create new user
                else {
                        $createUserSql = "INSERT INTO user (user_name,
                                                            user_phone_number)
                                            VALUES ('Pending Username', ?)";
                        $createStmt = $conn->prepare($createUserSql);
                        $createStmt->bind_param("s", $phone);
                        $createStmt->execute();
                        $member_user_id =$createStmt->insert_id;
                }
            
            // add user to user_order for participant list
            addParticipantToOrder($conn, $order_id, $member_user_id);
        } 
    }
    
    // add options to database
        if (!empty($options)) {
            $option_list = explode(",", $options);
            foreach ($option_list as $option) {
                $option = trim($option);
                if ($option === '') continue;

                $optionSql = "INSERT INTO order_options (order_id, option_name)
                                VALUES (?, ?)";
                $optionStmt = $conn->prepare($optionSql);
                $optionStmt->bind_param(
                    "is",
                    $order_id,
                    $option
                );
                $optionStmt->execute();
            }
        }

        header("Location: order_details.php?order_id=".$order_id);
        exit();

}

?>

<!DOCTYPE html>

<html>
<head>
    <title>Create Order</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

    <body>

    <?php include '../includes/header.php'; ?>

    <?php include '../includes/navbar.php'; ?>

        <main class="createOrderMainContent">
            <div class="pagetitle"> 
                <h2>Create New Order</h2>
            </div>
                    <div class="orderForm">

                        <form method="POST">

                            <h6>Owner:</h6>
                            <h6><?= htmlspecialchars($_SESSION['user_name']); ?></h6>
                            <br>

                            <h6>Order Details:</h6>
                            <label>Date:</label>
                            <input type="datetime-local" id="order_date" name="order_date" required>
                            
                            <label>Title:</label>
                            <input type="text" id="order_title" name="order_title" required>

                            <label>Shop Name:</label>
                            <input type="text" id="shop_name" name="shop_name" required>
                            
                            <label>Closing date and time:</label>
                            <input type="datetime-local" id="order_close" name="order_close" required>
                            
                            <div>
                            <label>Group</label>
                                <select name="group_id">
                                    <option value="">Select Group</option>
                                        <?php while($group = $groups->fetch_assoc()) { ?>
                                            <option value="<?= $group['group_id']; ?>" <?= ($group['group_id'] == $preselected_group) ? 'selected' : ''; ?>>
                                                            <?= htmlspecialchars($group['group_name']); ?></option>
                                        <?php } ?>
                                </select>
                            </div>

                            <label>Additional Members:</label>
                            <div class="newOptions">
                                <input type="tel" id="phoneInput" class="groupInput" placeholder="60xxxxxxxxxx">
                                <button type="button" id="addPhoneBtn" class="createGroupBtn">Add member</button>
                                <input type="hidden" id="newMembersHidden" name="new_members" value=""> <!-- JS function for new members to appear in container below before submission-->
                            </div>
                            
                            <div class="usersToAdd">
                                <h6>Users to add to order:</h6>
                                <div id="pendingMembersContainer"></div> <!-- JS function -->
                            </div>
                            <br>

                            <br>                         
                            <h6>New Order Options:</h6>
                            <div class="newOptions">
                                <input type="text" id="optionInput" placeholder="e.g. McChicken">
                                <button type="button" id="addOptionBtn" class="createOrderBtn">Add option</button>
                                <input type="hidden" id="newOptions" name="newOptions" value=""> <!-- JS function for new options to appear in container below before submission -->

                            </div>
                            <br>

                            <div class="orderOptionsList">
                                <h6>Order Options:</h6>
                                    <div id="optionsContainer"></div> <!-- JS function -->
                            </div>
                            
                    
                            <button type="submit" class="createOrderBtn">Create Order</button>

                        </form>
                    </div>
        </main>
        <script src="../js/script.js"></script>
    </body>
</html>