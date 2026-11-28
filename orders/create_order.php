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

    $groups = $conn->prepare("SELECT DISTINCT g.* 
                                FROM groups
                                LEFT JOIN group_members gm 
                                    ON g.group_id = gm.group_id
                                WHERE group_status = 'Active'
                                    AND (g.created_by = ? OR gm.user_id = ?)
                                ORDER BY g.group_name ASC");
    $groupStmt->bind_param("ii",$user_id,$user_id);
    $groupStmt->execute();
    $groups = $groupStmt->get_result();


    // new order input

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

        // add selected group members
    if(!empty($group_id)){
        $groupMembersSql = " SELECT user_id
                                FROM group_members
                                WHERE group_id = ?";
        $groupStmt = $conn->prepare($groupMembersSql);
        $groupStmt->bind_param("i",$group_id);
        $groupStmt->execute();
        $groupMembers = $groupStmt->get_result();

        while($member = $groupMembers->fetch_assoc()) {
            $insertParticipant = "
                INSERT INTO user_order (
                                    order_id,
                                    order_user)
                                    VALUES (?,?)";
        $participantStmt = $conn->prepare($insertParticipant);
        $participantStmt->bind_param("ii",$order_id,$member['user_id']);
        $participantStmt->execute();
        
        }
    }
    
    // add options to database
        if (!empty($options)) {
            $option_list = explode(",", $options);
            foreach ($option_list as $option) {
                $option = trim($option);
                $optionSql =
                "INSERT INTO order_options
                (order_id, option_name)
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


    //check additional members column
        
    $additionalMembers =$_POST['member'] ?? '';

    if(!empty($additionalMembers)){
        $memberList = explode(',',$additionalMembers);
        foreach($memberList as $phone){
            $phone = trim($phone);
            $userLookupSql = "SELECT user_id
                                FROM user
                                WHERE user_phone_number = ?";
            $lookupStmt = $conn->prepare($userLookupSql);
            $lookupStmt->bind_param("s",$phone);
            $lookupStmt->execute();
            $userResult =$lookupStmt->get_result();

            // if user exists in database user table

            if($userRow =$userResult->fetch_assoc()){
                $user_id =
                $userRow['user_id'];
            }

           // if user DOES NOT exists in database user table
            else{$createUserSql = "INSERT INTO user (
                                                    user_name,
                                                    user_phone_number)
                                    VALUES (
                                            'Pending User',
                                            ?)";
                $createStmt = $conn->prepare($createUserSql);
                $createStmt->bind_param("s",$phone);
                $createStmt->execute();
                $user_id =$createStmt->insert_id;
            }

            //include additional members to participant list for user_order table in database

            $participantSql = "INSERT INTO user_order(
                                                    order_id,
                                                    order_user)

                                            VALUES (?,?)";
            $participantStmt =$conn->prepare($participantSql);
            $participantStmt->bind_param("ii",$order_id,$user_id);
            $participantStmt->execute();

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
                            <h6><?= $_SESSION['user_name']; ?></h6>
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

                            <label>Additional Members:</label>
                            <input type="text" id="member" name="member" placeholder="60xxxxxxxxxx"> 
                            <div>
                                <label>Group</label>
                                    <select name="group_id">
                                        <option value="">
                                        Select Group
                                        </option>
                                        
                                        <?php while($group = $groups->fetch_assoc()) { ?>
                                        
                                        <option value="<?= $group['group_id']; ?>">
                                        <?= $group['group_name']; ?>
                                        </option>

                                    <?php } ?>

                                    </select>
                            </div>
                            <br>                         
                            <h6>New Order Options:</h6>
                            <div class="newOptions">
                                <input type="text" id="optionInput" placeholder="e.g. McChicken">
                                <button type="button" id="addOptionBtn" class="createOrderBtn">Add option</button>

                                <input type="hidden" id="newOptions" name="newOptions" value=""> <!-- JS function -->

                            </div>
                            <br>

                            <div class="orderOptionsList">
                                <h6>Order Options:</h6>
                                    <div id="optionsContainer"></div> <!-- JS function -->
                                </div>
                            </div>
                            
                    
                            <button type="submit" class="createOrderBtn">Create Order</button>

                        </form>
                    </div>
        </main>
        <script src="../js/script.js"></script>
    </body>
</html>