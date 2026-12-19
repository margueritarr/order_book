<?php
    require_once __DIR__ . '/../includes/auth_check.php';

    $source_order_id = (int)($_GET['order_id'] ?? 0);

    $sourceOrder = getOrderIfAllowed($conn, $source_order_id, $user_id);

    $errors = [];

    // form submission for creating the duplicated order
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sourceOrder) {
        $order_title = trim($_POST['order_title']);
        $shop_name   = trim($_POST['shop_name']);
        $order_date  = $_POST['order_date'];
        $order_close = $_POST['order_close'];
        $group_id    = !empty($sourceOrder['group_id']) ? (int)$sourceOrder['group_id'] : null;

        // dont allow closing time in the past
        if (strtotime($order_close) <= time()) 
            { $errors['order_close'] = "The closing time must be in the future."; }

        if (strtotime($order_date) <= time()) 
            { $errors['order_date'] = "The order date must be in the future."; }

        if (strtotime($order_close) >= strtotime($order_date)) 
            { $errors['order_period'] = "The order close date must be prior to order date."; }
        
        // order title - restrict characters
        if (textLength($order_title) > 100 || textLength($shop_name) > 100) {
            $errors[] = "The title and shop name can be at most 100 characters.";
        }

        if (empty($errors)) {
            // insert new order with logged-in user as order_owner
            if (!empty($group_id)) {
                $insOrder = $conn->prepare("INSERT INTO orders (order_title, order_owner, order_date, order_close, shop_name, group_id, order_status)
                                            VALUES (?, ?, ?, ?, ?, ?, 'Active')");
                $insOrder->bind_param("sisssi", $order_title, $user_id, $order_date, $order_close, $shop_name, $group_id);
            } else {
                $insOrder = $conn->prepare("INSERT INTO orders (order_title, order_owner, order_date, order_close, shop_name, order_status)
                                            VALUES (?, ?, ?, ?, ?, 'Active')");
                $insOrder->bind_param("sisss", $order_title, $user_id, $order_date, $order_close, $shop_name);
            }
            $insOrder->execute();
            $new_order_id = $insOrder->insert_id;

            // copy all options from the original order
            $optStmt = $conn->prepare("SELECT option_name FROM order_options WHERE order_id = ?");
            $optStmt->bind_param("i", $source_order_id);
            $optStmt->execute();
            $optionsRes = $optStmt->get_result();

            while ($opt = $optionsRes->fetch_assoc()) {
                $insOpt = $conn->prepare("INSERT INTO order_options (order_id, option_name) VALUES (?, ?)");
                $insOpt->bind_param("is", $new_order_id, $opt['option_name']);
                $insOpt->execute();
            }

            // copy all participants (user_order) from the original order
            $partStmt = $conn->prepare("SELECT order_user, added_via_group_id FROM user_order WHERE order_id = ?");
            $partStmt->bind_param("i", $source_order_id);
            $partStmt->execute();
            $partRes = $partStmt->get_result();

            while ($p = $partRes->fetch_assoc()) {
                $viaGroup = ($p['added_via_group_id'] !== null) ? (int)$p['added_via_group_id'] : null;
                addParticipantToOrder($conn, $new_order_id, (int)$p['order_user'], $viaGroup);
            }

            header("Location: " . BASE_URL . "/orders/order_details.php?order_id=" . $new_order_id);
            exit();
        }
    }
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset = "UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Duplicate Order</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <?php include ROOT_PATH . '/includes/header.php'; ?>
    <?php include ROOT_PATH . '/includes/navbar.php'; ?>

    <main class="createOrderMainContent">
        <div class="pagetitle">
            <h2>Duplicate Order</h2>
        </div>

        <div class="orderForm">
            <?php foreach ($errors as $e): ?><p class="errorMsg"><?= htmlspecialchars($e); ?></p><?php endforeach; ?>
            <?php if ($sourceOrder): ?>
                <form method="POST">
                    <h6>New Owner: <?= htmlspecialchars($_SESSION['user_name']); ?></h6>
                    <p><small>All preset options and participants from the original order will be copied automatically.</small></p>
                    <br>

                    <label>Date:</label>
                    <input type="datetime-local" name="order_date" value="<?= date('Y-m-d\TH:i'); ?>" required>

                    <label>Title:</label>
                    <input type="text" name="order_title" value="<?= htmlspecialchars($sourceOrder['order_title'] . ' (Copy)'); ?>" required>

                    <label>Shop Name:</label>
                    <input type="text" name="shop_name" value="<?= htmlspecialchars($sourceOrder['shop_name']); ?>" required>

                    <label>Closing Date and Time:</label>
                    <input type="datetime-local" name="order_close" required>
                    <br>

                    <div class="centerAlignBtn">
                        <button type="submit" class="createOrderBtn">Create Duplicate Order</button>
                    </div>
                    <div class="centerAlignBtn">
                        <a href="order_details.php?order_id=<?= $source_order_id; ?>" class="duplicateBtn">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <p>Original order not found.</p>
            <?php endif; ?>
        </div>
    </main>
    <script src="../js/script.js"></script>
</body>
</html>
