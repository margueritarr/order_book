<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $order_id = $_GET['order_id'] ?? 0;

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

    // verify that logged-in user is order_owner and fetch the order for amendment
    $orderStmt = $conn->prepare("SELECT * FROM orders 
                                    WHERE order_id = ? 
                                    AND order_owner = ?
                                    AND order_status IN ('Active', 'Closed')");
    $orderStmt->bind_param("ii", $order_id, $user_id);
    $orderStmt->execute();
    $order = $orderStmt->get_result()->fetch_assoc();

    $errors = [];
    
    if($_SERVER['REQUEST_METHOD'] == 'POST' && $order) {
        $action = $_POST['action'] ?? 'save_changes';

        // delete order participant and their order
        if ($action === 'remove_participant') {
            $remove_uo_id = (int)($_POST['remove_user_order_id'] ?? 0);
            if ($remove_uo_id > 0) {
                $delItems = $conn->prepare("DELETE oi FROM order_items oi
                            JOIN user_order uo ON oi.user_order_id = uo.user_order_id
                            WHERE uo.user_order_id = ? AND uo.order_id = ?");
$delItems->bind_param("ii", $remove_uo_id, $order_id);
                $delItems->execute();

                $delUo = $conn->prepare("DELETE FROM user_order 
                                        WHERE user_order_id = ? 
                                        AND order_id = ?");
                $delUo->bind_param("ii", $remove_uo_id, $order_id);
                $delUo->execute();
            }
        }

        if ($action === 'save_changes') {
            $order_date   = $_POST['order_date'];
            $order_title  = trim($_POST['order_title']);
            $shop_name    = trim($_POST['shop_name']);
            $order_close  = $_POST['order_close'];
            $new_group_id = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;

            // dont allow closing time in the past
            if (strtotime($order_close) <= time()) 
                { $errors['order_close'] = "The closing time must be in the future."; }

            if (strtotime($order_date) <= time()) 
                { $errors['order_date'] = "The order date must be in the future."; }

            if (strtotime($order_close) >= strtotime($order_date)) 
                { $errors['order_period'] = "The order close date must be prior to order date."; }

            //restrict characters
            if (textLength($order_title) > 100 || textLength($shop_name) > 100) {
                $errors[] = "The title and shop name can be at most 100 characters.";
            }

            // the group must be one the owner created or belongs to
            if ($new_group_id !== null && !userCanUseGroup($conn, $new_group_id, $user_id)) {
                $errors[] = "Please choose one of your own groups.";
            }

            $newMembers = $_POST['new_members'] ?? '';
            list($validPhones, $invalidPhones) = parsePhoneList($newMembers);
            if (!empty($invalidPhones)) {
                $errors[] = "These phone numbers are not valid: " . implode(', ', $invalidPhones) . ". Please correct or remove them.";
            }

            $option_list = [];
            foreach (explode(",", $_POST['newOptions'] ?? '') as $opt) {
                $opt = trim($opt);
                if ($opt === '') continue;
                if (textLength($opt) > 100) { $errors[] = "Each option can be at most 100 characters."; break; }
                $option_list[] = $opt;
            }

            // save only when every check passed
            if (empty($errors)) {
                $conn->begin_transaction();
                try {
                    $updStmt = $conn->prepare("UPDATE orders
                                                SET order_date = ?, order_title = ?, shop_name = ?, order_close = ?, group_id = ?, order_status = 'Active'
                                                WHERE order_id = ?");
                    $updStmt->bind_param("ssssii", $order_date, $order_title, $shop_name, $order_close, $new_group_id, $order_id);
                    $updStmt->execute();

                    foreach ($validPhones as $phone) {
                        $lookupStmt = $conn->prepare("SELECT user_id FROM user WHERE user_phone_number = ?");
                        $lookupStmt->bind_param("s", $phone);
                        $lookupStmt->execute();
                        if ($uRow = $lookupStmt->get_result()->fetch_assoc()) {
                            $member_user_id = (int)$uRow['user_id'];
                        } else {
                            $createStmt = $conn->prepare("INSERT INTO user (user_name, user_phone_number) VALUES ('Pending Username', ?)");
                            $createStmt->bind_param("s", $phone);
                            $createStmt->execute();
                            $member_user_id = $createStmt->insert_id;
                        }
                        addParticipantToOrder($conn, $order_id, $member_user_id);
                    }

                    
                    // does not re-add people the owner has removed when group selected
                    if ($new_group_id !== null && $new_group_id !== (int)($order['group_id'] ?? 0)) {
                        addGroupMembersToOrder($conn, $order_id, $new_group_id);
                    }

                    foreach ($option_list as $opt) {
                        $optionStmt = $conn->prepare("INSERT INTO order_options (order_id, option_name) VALUES (?, ?)");
                        $optionStmt->bind_param("is", $order_id, $opt);
                        $optionStmt->execute();
                    }

                    $conn->commit();
                } catch (Throwable $ex) {
                    $conn->rollback();
                    $errors[] = "The changes could not be saved. Please check your entries and try again.";
                }

                if (empty($errors)) {
                    header("Location: " . BASE_URL . "/orders/order_details.php?order_id=" . $order_id);
                    exit();
                }
            }
        }
        
        if ($action === 'remove_option') {
            $remove_opt_id = (int)($_POST['remove_option_id'] ?? 0);
            if ($remove_opt_id > 0) {
                // change existing selections of this option to custom_item so their order isn't lost
                $copyItem = $conn->prepare("UPDATE order_items oi
                                            JOIN order_options oo ON oi.option_id = oo.option_id
                                            SET oi.custom_item = oo.option_name, oi.option_id = NULL
                                            WHERE oi.option_id = ? AND oo.order_id = ?");
                $copyItem->bind_param("ii", $remove_opt_id, $order_id);
                $copyItem->execute();

                // delete the preset option
                $delOpt = $conn->prepare("DELETE FROM order_options WHERE option_id = ? AND order_id = ?");
                $delOpt->bind_param("ii", $remove_opt_id, $order_id);
                $delOpt->execute();
            }

            header("Location: " . BASE_URL . "/orders/edit_order.php?order_id=" . $order_id);
            exit();
        }

    
    
    }


    // retrieve participants for current order
    $currentParticipants = null;
    if ($order) {
        $partSql = "SELECT uo.user_order_id, u.user_name, u.user_phone_number
                    FROM user_order uo
                    JOIN user u ON uo.order_user = u.user_id
                    WHERE uo.order_id = ?
                    ORDER BY u.user_name ASC";
        $partStmt = $conn->prepare($partSql);
        $partStmt->bind_param("i", $order_id);
        $partStmt->execute();
        $currentParticipants = $partStmt->get_result();
    }

    $currentOptions = null;
    if ($order) {
        $optStmt = $conn->prepare("SELECT option_id, option_name FROM order_options WHERE order_id = ? ORDER BY option_id ASC");
        $optStmt->bind_param("i", $order_id);
        $optStmt->execute();
        $currentOptions = $optStmt->get_result();
    }

?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Edit order</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="editOrder">
        <div class="fixedHeaderBar">
            <?php include ROOT_PATH . '/includes/header.php'; ?>

            <?php include ROOT_PATH . '/includes/navbar.php'; ?>

                
                    <div class="pagetitle">    
                        <h2>Orders</h2>
                    </div>
        </div>
        
        <main class="editOrderMainContent">
            <div class="orderForm">
                <?php if ($order): ?>
                    <?php foreach ($errors as $e): ?>
                        <p class="errorMsg"><?= htmlspecialchars($e); ?></p>
                    <?php endforeach; ?>
                <form method="POST">

                    <h6>Owner: <?= htmlspecialchars($_SESSION['user_name']); ?></h6>
                    <br>

                    <h6>Order Details:</h6>
                    <label>Date:</label>
                    <input type="datetime-local" id="order_date" name="order_date" value="<?= !empty($order['order_date']) ? date('Y-m-d\TH:i', strtotime($order['order_date'])) : ''; ?>">
                    
                    <label>Title:</label>
                    <input type="text" id="order_title" name="order_title" value="<?=htmlspecialchars($order['order_title'] ?? 'None');?>">

                    <label>Shop Name:</label>
                    <input type="text" id="shop_name" name="shop_name" value="<?= htmlspecialchars($order['shop_name'] ?? 'None'); ?>">
                    
                    <label>Closing date and time:</label>
                    <input type="datetime-local" id="order_close" name="order_close" value="<?= !empty($order['order_close']) ? date('Y-m-d\TH:i', strtotime($order['order_close'])) : ''; ?>">
                    <br>
                    <br>

                    <div class="participantOrders">
                        <h6>Submitted Orders:</h6>
                            <?php include ROOT_PATH . '/includes/participant_orders.php'; ?>
                            
                    </div>
                    <br>
                    
                    <h6>Current Participants:</h6>
                     <table class="participantOrdersTable">
                        <tr>
                            <th>Name</th>
                            <th>Phone Number</th>
                            <th>Remove</th>
                        </tr>

                        <?php if ($currentParticipants && $currentParticipants->num_rows > 0): ?>
                        
                            <?php while ($p = $currentParticipants->fetch_assoc()): ?>
                                
                                <tr>
                                    <td><?= htmlspecialchars($p['user_name']); ?></td>
                                    <td><?= htmlspecialchars($p['user_phone_number']); ?></td>
                                    <td><button type="submit" name="action" value="remove_participant" class="removeBtn"
                                            onclick="document.getElementById('remove_user_order_id').value='<?= $p['user_order_id']; ?>'; 
                                            return confirm('Remove this participant and their items from the order?');">
                                        Remove
                                        </button>                                            
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                         
                    <?php else: ?>
                        <tr>
                        <td colspan="3">No participants in this order yet.</td>
                        </tr>
                    <?php endif; ?>
                    </table>
                    <input type="hidden" id="remove_user_order_id" name="remove_user_order_id" value="">
                    <br>

                    <div>
                        <label>Group</label>
                            <select name="group_id">
                                <option value="">Select Group</option>
                                    <?php while($group = $groups->fetch_assoc()) { ?>
                                        <option value="<?= $group['group_id']; ?>" <?= ($group['group_id'] == ($order['group_id'] ?? 0)) ? 'selected' : ''; ?>>
                                                        <?= htmlspecialchars($group['group_name']); ?></option>
                                    <?php } ?>
                            </select>
                    </div>

                    <h6>Add New Members:</h6>
                    <label>Enter phone number:</label>
                    <div class="newOptions">
                        <input type="tel" id="phoneInput" class="groupInput" placeholder="601112345678">
                        <button type="button" id="addPhoneBtn" class="createGroupBtn">Add member</button>
                        <input type="hidden" id="newMembersHidden" name="new_members" value="">
                    </div>
                    <div class="usersToAdd">
                        <h6>Users to add to order:</h6>
                        <div id="pendingMembersContainer"></div>
                    </div>
                    <br>

                    

                    <h6>Current Order Options:</h6>
                        <div class="currentOrderOptions">
                        <?php if ($currentOptions && $currentOptions->num_rows > 0): ?>
                            <?php while ($opt = $currentOptions->fetch_assoc()): ?>
                                <div class="editOrderOptions">
                                    <div class="optionBox"><?= htmlspecialchars($opt['option_name']); ?></div>
                                    <button type="submit" name="action" value="remove_option" class="removeBtn"
                                            onclick="document.getElementById('remove_option_id').value='<?= $opt['option_id']; ?>'; return confirm('Remove this option?');">
                                        Remove
                                    </button>
                                </div>
                            <?php endwhile; ?>
                            <input type="hidden" id="remove_option_id" name="remove_option_id" value="">
                        <?php else: ?>
                            <p>No options added yet.</p>
                        <?php endif; ?>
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
                               
                                    <div id="optionsContainer"></div> <!-- JS function -->
                            </div>
                    <div class="centerAlignBtn">  
                        <button type="submit" name="action" value="save_changes" class="createOrderBtn">Save changes</button>
                    </div>
                    <div class="centerAlignBtn">                    
                        <a href="order_details.php?order_id=<?= $order_id; ?>" class="duplicateBtn">Back to Order Details</a>
                    </div>

                </form>
            <?php endif; ?>
            </div>

        </main>

    <script src="../js/script.js"></script>

    </body>
</html>
