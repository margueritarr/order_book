<?php
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit();
    }

    require_once __DIR__ . '/../includes/db.php';

    $source_order_id = (int)($_GET['order_id'] ?? 0);
    $user_id         = (int)$_SESSION['user_id'];

    $sourceOrder = getOrderIfAllowed($conn, $source_order_id, $user_id);

    // form submission for creating the duplicated order
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sourceOrder) {
        $order_title = trim($_POST['order_title']);
        $shop_name   = trim($_POST['shop_name']);
        $order_date  = $_POST['order_date'];
        $order_close = $_POST['order_close'];
        $group_id    = !empty($sourceOrder['group_id']) ? (int)$sourceOrder['group_id'] : null;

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
        $partStmt = $conn->prepare("SELECT order_user FROM user_order WHERE order_id = ?");
        $partStmt->bind_param("i", $source_order_id);
        $partStmt->execute();
        $partRes = $partStmt->get_result();

        while ($p = $partRes->fetch_assoc()) {
            $insPart = $conn->prepare("INSERT INTO user_order (order_id, order_user) VALUES (?, ?)");
            $insPart->bind_param("ii", $new_order_id, $p['order_user']);
            $insPart->execute();
        }

        header("Location: order_details.php?order_id=" . $new_order_id);
        exit();
    }
?>

<!DOCTYPE html>
<html>
<head>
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

</body>
</html>
