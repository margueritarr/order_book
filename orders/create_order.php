<?php
    require_once __DIR__ . '/../includes/auth_check.php';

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

    $errors = [];

    // insert new order input to database

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {

        $order_title = $_POST['order_title'];
        $order_owner = $_SESSION['user_id'];
        $order_date =$_POST['order_date'];
        $order_close =$_POST['order_close'];
        $shop_name = $_POST['shop_name'];
        $group_id = !empty($_POST['group_id'])? (int)$_POST['group_id']: null;

        $options = $_POST['newOptions'] ?? '';

        // dont allow closing time in the past
        if (strtotime($order_close) <= time()) 
            { $errors['order_close'] = "The closing time must be in the future."; }

        if (strtotime($order_date) <= time()) 
            { $errors['order_date'] = "The order date must be in the future."; }

        if (strtotime($order_close) >= strtotime($order_date)) 
            { $errors['order_period'] = "The order close date must be prior to order date."; }

        $rawNewMembers = $_POST['new_members'] ?? '';

        list($validPhones, $invalidPhones) = parsePhoneList($rawNewMembers);

            if (!empty($invalidPhones)) {
                $errors[] = "These phone numbers are not valid: " . implode(', ', $invalidPhones) . ". Please correct or remove them.";
            }

        //restrict characters for input
        if (textLength($order_title) > 100 || textLength($shop_name) > 100) {
            $errors[] = "The title and shop name can be at most 100 characters.";
        }
        foreach (explode(",", $options) as $opt) {
            if (textLength(trim($opt)) > 100) { $errors[] = "Each option can be at most 100 characters."; break; }
        }
        // restrict users to groups they have access to 
        if ($group_id !== null && !userCanUseGroup($conn, $group_id, $user_id)) {
            $errors[] = "Please choose one of your own groups.";
        }


        if (empty($errors)) {
            // save order before submit
            $conn->begin_transaction();      
            try {   
                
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
                            $shop_name
                        );
                    }

                    $stmt->execute();
                    $order_id = $stmt->insert_id;

                    // establish user_order for participants - group
                    if(!empty($group_id)){
                        addGroupMembersToOrder($conn, $order_id, $group_id);
                    }

                    //establish user_order for participants - additional members column
                    // first check whether phone numbers in additional members is in database user table
                    
                    if(!empty($rawNewMembers)){
                        foreach ($validPhones as $phone) {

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

                $conn->commit();
                header("Location: " . BASE_URL . "/orders/order_details.php?order_id=" . $order_id);
                exit();

            } catch (Throwable $ex) {
                $conn->rollback();
                $errors[] = "The order could not be saved. Please check your entries and try again.";
            }
    }
}
    



?>

<!DOCTYPE html>

<html>
<head>
    <meta charset = "UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Order</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

    <body>

    <?php include ROOT_PATH . '/includes/header.php'; ?>

    <?php include ROOT_PATH . '/includes/navbar.php'; ?>

        <main class="createOrderMainContent">
            <div class="pagetitle"> 
                <h2>Create New Order</h2>
            </div>
                    <div class="orderForm">
                        <?php foreach ($errors as $key => $e): ?>
                            <?php if (is_int($key)): ?>
                                <p class="errorMsg"><?= htmlspecialchars($e); ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <form method="POST">

                            <h6>Owner:</h6>
                            <h6><?= htmlspecialchars($_SESSION['user_name']); ?></h6>
                            <br>

                            <h6>Order Details:</h6>
                            <label>Date:</label>
                            <input type="datetime-local" id="order_date" name="order_date" required>
                            <?php if(!empty($errors['order_date'])):?><p class="errorMsg"><?= htmlspecialchars($errors['order_date']); ?></p><?php endif; ?>
                            

                            <label>Title:</label>
                            <input type="text" id="order_title" name="order_title" required>

                            <label>Shop Name:</label>
                            <input type="text" id="shop_name" name="shop_name" required>
                            
                            <label>Closing date and time:</label>
                            <input type="datetime-local" id="order_close" name="order_close" required>
                            
                            <?php if(!empty($errors['order_close'])):?><p class="errorMsg"><?= htmlspecialchars($errors['order_close']); ?></p><?php endif; ?>
                            <?php if(!empty($errors['order_period'])):?><p class="errorMsg"><?= htmlspecialchars($errors['order_period']); ?></p><?php endif; ?>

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