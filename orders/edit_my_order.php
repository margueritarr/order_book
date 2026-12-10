<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $order_id = (int)($_GET['order_id'] ?? 0);
    $error_message = "";

    $order = getOrderIfAllowed($conn, $order_id, $user_id);

    // add, update, or delete Item
    if ($_SERVER['REQUEST_METHOD'] === 'POST'  && $order && $order['order_status'] === 'Active') {
        $action        = $_POST['action'] ?? '';
        $order_item_id = (int)($_POST['order_item_id'] ?? 0);
        $custom_raw  = trim($_POST['custom_item'] ?? '');
        $custom_item = ($custom_raw !== '') ? $custom_raw : null;

        if ($action === 'add') {
            $option_id   = !empty($_POST['option_id']) ? (int)$_POST['option_id'] : null;
            $quantity    = min(99, max(1, (int)($_POST['quantity'] ?? 1)));

            // only allow one order submission - option selection or custom item
            if (!empty($option_id) && !empty($custom_item)) {
                $error_message = "Please choose either a preset option OR enter a custom item, not both.";
            } elseif (empty($option_id) && empty($custom_item)) {
                $error_message = "Please select a preset option or enter a custom item.";
            } elseif (!empty($option_id) && !optionBelongsToOrder($conn, $option_id, $order_id)) {
                $error_message = "That option does not belong to this order.";
            } elseif (!empty($custom_item) && textLength($custom_item) > 100) {
                $error_message = "The custom item can be at most 100 characters.";
            }

            if (empty($error_message)) {
                // check whether user has a user_order record for this order
                $uoSql = "SELECT user_order_id FROM user_order WHERE order_id = ? AND order_user = ?";
                $uoStmt = $conn->prepare($uoSql);
                $uoStmt->bind_param("ii", $order_id, $user_id);
                $uoStmt->execute();
                $uoResult = $uoStmt->get_result();

                if ($uoRow = $uoResult->fetch_assoc()) {
                    $user_order_id = $uoRow['user_order_id'];

                    // reset participation to active if adding a user that opted out
                    $resetStmt = $conn->prepare("UPDATE user_order 
                                                    SET participation_status = 'Active' 
                                                    WHERE user_order_id = ?");
                    $resetStmt->bind_param("i", $user_order_id);
                    $resetStmt->execute();

                } elseif  ((int)$order['order_owner'] === $user_id) {
                    $insUoSql = "INSERT INTO user_order (order_id, order_user, participation_status) VALUES (?, ?, 'Active')";
                    $insUoStmt = $conn->prepare($insUoSql);
                    $insUoStmt->bind_param("ii", $order_id, $user_id);
                    $insUoStmt->execute();
                    $user_order_id = $insUoStmt->insert_id;
                } else {
                        header("Location: " . BASE_URL . "/orders/list_orders.php");
                        exit();
                }

                // insert new item
                if (!empty($option_id) || !empty($custom_item)) {
                    $insItemSql = "INSERT INTO order_items (user_order_id, option_id, custom_item, order_quantity) VALUES (?, ?, ?, ?)";
                    $insItemStmt = $conn->prepare($insItemSql);
                    $insItemStmt->bind_param("iisi", $user_order_id, $option_id, $custom_item, $quantity);
                    $insItemStmt->execute();

                header("Location: " . BASE_URL . "/orders/edit_my_order.php?order_id=" . $order_id);
                exit();
                }
            }
            

        } elseif ($action === 'update' && $order_item_id > 0) {
            $option_id   = !empty($_POST['option_id']) ? (int)$_POST['option_id'] : null;
            $custom_item = !empty(trim($_POST['custom_item'] ?? '')) ? trim($_POST['custom_item'] ?? '') : null;
            $quantity    = min(99, max(1, (int)($_POST['quantity'] ?? 1)));

            if (!empty($option_id) && !empty($custom_item)) {
                $error_message = "Please choose either a preset option OR enter a custom item, not both.";
            } elseif (empty($option_id) && empty($custom_item)) {
                $error_message = "Please select a preset option or enter a custom item.";
            } elseif (!empty($option_id) && !optionBelongsToOrder($conn, $option_id, $order_id)) {
                $error_message = "That option does not belong to this order.";
            } elseif (!empty($custom_item) && textLength($custom_item) > 100) {
                $error_message = "The custom item can be at most 100 characters.";
            }
            
            if (empty($error_message)) {
                $updSql = "UPDATE order_items oi
                            JOIN user_order uo 
                                ON oi.user_order_id = uo.user_order_id
                            SET oi.option_id = ?, oi.custom_item = ?, oi.order_quantity = ?
                            WHERE oi.order_item_id = ? 
                                AND uo.order_user = ?
                                AND uo.order_id = ?";
                $updStmt = $conn->prepare($updSql);
                $updStmt->bind_param("isiiii", $option_id, $custom_item, $quantity, $order_item_id, $user_id, $order_id);
                $updStmt->execute();

                header("Location: " . BASE_URL . "/orders/edit_my_order.php?order_id=" . $order_id);
                exit();
            }
        
        } elseif ($action === 'delete' && $order_item_id > 0) {
            // Delete the specific item (verified against user_id and order_id)
            $delItemSql = "DELETE oi FROM order_items oi
                           JOIN user_order uo ON oi.user_order_id = uo.user_order_id
                           WHERE oi.order_item_id = ? AND uo.order_user = ? AND uo.order_id = ?";
            $delItemStmt = $conn->prepare($delItemSql);
            $delItemStmt->bind_param("iii", $order_item_id, $user_id, $order_id);
            $delItemStmt->execute();

            header("Location: " . BASE_URL . "/orders/edit_my_order.php?order_id=" . $order_id);
            exit();

        } elseif ($action === 'opt_out') {
            // if user opts out, delete items this user submitted for this order
            $delItemsSql = "DELETE oi FROM order_items oi
                            JOIN user_order uo ON oi.user_order_id = uo.user_order_id
                            WHERE uo.order_id = ? AND uo.order_user = ?";
            $delItemsStmt = $conn->prepare($delItemsSql);
            $delItemsStmt->bind_param("ii", $order_id, $user_id);
            $delItemsStmt->execute();

            //update user_order status to 'Opted Out' or insert as 'Opted Out' if they weren't in user_order yet
            $checkUo = $conn->prepare("SELECT user_order_id FROM user_order WHERE order_id = ? AND order_user = ?");
            $checkUo->bind_param("ii", $order_id, $user_id);
            $checkUo->execute();

            if ($checkUo->get_result()->num_rows > 0) {
                $optOutStmt = $conn->prepare("UPDATE user_order 
                                                SET participation_status = 'Opted Out' 
                                                WHERE order_id = ? 
                                                AND order_user = ?");
                $optOutStmt->bind_param("ii", $order_id, $user_id);
                $optOutStmt->execute();
            } else {
                $insOptOut = $conn->prepare("INSERT INTO user_order (order_id, order_user, participation_status) 
                                            VALUES (?, ?, 'Opted Out')");
                $insOptOut->bind_param("ii", $order_id, $user_id);
                $insOptOut->execute();
            }

            // redirect to order_details
            header("Location: " . BASE_URL . "/orders/order_details.php?order_id=" . $order_id);
            exit();
        }
    }
    
    // retrieve preset options and user's submitted items only if $order is authorized
    $presetOptions = [];
    $myItemsResult = null;

    // if user has authorised access to order
     if ($order) {
        // retrieve preset options by owner
        $optionsSql = "SELECT option_id, option_name FROM order_options WHERE order_id = ?";
        $optStmt = $conn->prepare($optionsSql);
        $optStmt->bind_param("i", $order_id);
        $optStmt->execute();
        $optionsResult = $optStmt->get_result();
        $presetOptions = [];
        while ($opt = $optionsResult->fetch_assoc()) {
            $presetOptions[] = $opt;
        }

        // retrieve user's submitted orders for amendment/update
        $myItemsSql = "SELECT oi.order_item_id, oi.option_id, oi.custom_item, oi.order_quantity
                    FROM order_items oi
                    JOIN user_order uo ON oi.user_order_id = uo.user_order_id
                    WHERE uo.order_id = ? AND uo.order_user = ?";
        $myStmt = $conn->prepare($myItemsSql);
        $myStmt->bind_param("ii", $order_id, $user_id);
        $myStmt->execute();
        $myItemsResult = $myStmt->get_result();
     }
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset = "UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Order</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="editOrder">

    <div class="fixedHeaderBar">
        <?php include ROOT_PATH . '/includes/header.php'; ?>
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>

            <div class="pagetitle">
                <h2>My Order</h2>
            </div>
    </div>

    <main class="editOrderMainContent">
        <div class="orderForm">
            <?php if (!empty($error_message)): ?>
                <h6 class="errorMsg"><?= htmlspecialchars($error_message); ?></h6>
            <?php endif; ?>
            <?php if ($order): ?>
                <h3><?= htmlspecialchars($order['order_title']); ?> (<?= htmlspecialchars($order['shop_name']); ?>)</h3>
                <br>

                <!-- if user has existing user_order, display user_order for amendment/update otherwise does not appear -->
                <?php if ($myItemsResult && $myItemsResult->num_rows > 0): ?>
                    <h6>Your Current Orders:</h6>
                    <?php while ($item = $myItemsResult->fetch_assoc()): ?>
                        <form method="POST" class="editMyOrderForm">
                            <input type="hidden" name="order_item_id" value="<?= $item['order_item_id']; ?>">

                            <?php if (!empty($presetOptions)): ?>
                                <label>Selected Option:</label>
                                <select name="option_id" class="option_id">
                                    <option value="">-- No option selected --</option>
                                    <?php foreach ($presetOptions as $opt): ?>
                                        <option value="<?= $opt['option_id']; ?>" <?= ($item['option_id'] == $opt['option_id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($opt['option_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>

                            <label>Custom Item:</label>
                            <input type="text" name="custom_item" value="<?= htmlspecialchars($item['custom_item'] ?? ''); ?>" placeholder="Enter custom item">

                            <label>Quantity:</label>
                            <input type="number" name="quantity" value="<?= (int)$item['order_quantity']; ?>" min="1" required>

                            <div class="centerAlignBtn">
                                <button type="submit" name="action" value="update" class="createOrderBtn">Update Item</button>
                                <button type="submit" name="action" value="delete" class="removeBtn" onclick="return confirm('Remove this item?');">Remove Item</button>
                            </div>
                        </form>
                    <?php endwhile; ?>
                <?php endif; ?>

                <?php if ($order['order_status'] === 'Active'): ?>
                <!-- add new order or add additional order on top of existing order  -->
                <h6>Add New Item to Order:</h6>
                <form method="POST" class="editMyOrderForm">
                    <?php if (!empty($presetOptions)): ?>
                        <label>Select Option:</label>
                        <select name="option_id" class="option_id">
                            <option value="">-- No option selected --</option>
                            <?php foreach ($presetOptions as $opt): ?>
                                <option value="<?= $opt['option_id']; ?>">
                                    <?= htmlspecialchars($opt['option_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                
                    <label>Or Custom Item:</label>
                    <input type="text" name="custom_item" placeholder="Enter item name">

                    <label>Quantity:</label>
                    <input type="number" name="quantity" value="1" min="1" required>

                    <div class="centerAlignBtn">
                        <button type="submit" name="action" value="add" class="createOrderBtn">Add Item</button>
                        <button type="submit" name="action" value="opt_out" class="createOrderBtn">Opt Out of Order</button>
                    </div>
                </form>
                <?php else: ?>
                    <h6>This order is closed.</h6>
                <?php endif; ?>
                <div class="centerAlignBtn">                    
                    <a href="order_details.php?order_id=<?= $order_id; ?>" class="duplicateBtn">Back to Order Details</a>
                </div>

            <?php else: ?>
                <h6>Order not found.</h6>
            <?php endif; ?>
        </div>
    </main>
    <script src="../js/script.js"></script>
</body>
</html>