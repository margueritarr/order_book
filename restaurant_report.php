<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: index.php");
        exit();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    $order_id = (int)($_GET['order_id'] ?? 0);
    $user_id  = (int)$_SESSION['user_id'];

    // retrieve order
    $order = getOrderIfAllowed($conn, $order_id, $user_id); 

    //summarise order retrieved
    

    $summaryItems = [];
    $grandTotal = 0;

    if ($order) {
        $summarySql = "
            SELECT 
                COALESCE(oo.option_name, oi.custom_item) AS item_name,
                SUM(oi.order_quantity) AS total_quantity
            FROM order_items oi
            JOIN user_order uo 
                ON oi.user_order_id = uo.user_order_id
            LEFT JOIN order_options oo 
                ON oi.option_id = oo.option_id
            WHERE uo.order_id = ?
              AND uo.participation_status != 'Opted Out'
            GROUP BY COALESCE(oo.option_name, oi.custom_item)
            ORDER BY item_name ASC";

        $sumStmt = $conn->prepare($summarySql);
        $sumStmt->bind_param("i", $order_id);
        $sumStmt->execute();
        $sumResult = $sumStmt->get_result();

        while ($row = $sumResult->fetch_assoc()) {
            if (!empty($row['item_name'])) {
                $summaryItems[] = $row;
                $grandTotal += (int)$row['total_quantity'];
            }
        }
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Order Summary</title>
        <link rel="stylesheet" href="css/style.css">
    </head>

    <body class="restaurantReport">

    <?php include 'includes/header.php'; ?>

    <?php include 'includes/navbar.php'; ?>

        <main class="reportMainContent">
            <div class="reportBox">
                <h2>Restaurant Report</h2>

                <?php if ($order): ?>
                    <div class="reportCard" id="reportHeaderData"
                         data-shop="<?= htmlspecialchars($order['shop_name']); ?>"
                         data-title="<?= htmlspecialchars($order['order_title']); ?>"
                         data-date="<?= htmlspecialchars($order['order_date']); ?>"
                         data-owner="<?= htmlspecialchars($order['owner_name']); ?>"
                         data-group="<?= htmlspecialchars($order['group_name'] ?? '-'); ?>">
                        <h3><?= htmlspecialchars($order['shop_name']); ?> - <?= htmlspecialchars($order['order_title']); ?></h3><br>
                        <p><strong>Date:</strong> <?= htmlspecialchars($order['order_date']); ?></p>
                        <p><strong>Order Owner:</strong> <?= htmlspecialchars($order['owner_name']); ?></p>
                        <p><strong>Group:</strong> <?= htmlspecialchars($order['group_name'] ?? '-'); ?></p>
                        <p class="<?= ($order['order_status'] === 'Active') ? 'statusOpen' : 'statusClosed'; ?>">
                            <?= htmlspecialchars($order['order_status']); ?>
                        </p>
                    </div>

                    <div class="reportCard">
                        <h3>Order Summary</h3>
                        <table class="reportTable" id="reportSummaryTable">
                            <tr>
                                <th>Item</th>
                                <th>Quantity</th>
                            </tr>
                            <?php if (!empty($summaryItems)): ?>
                                <?php foreach ($summaryItems as $item): ?>
                                    <tr class="summaryRow">
                                        <td class="itemName"><?= htmlspecialchars($item['item_name']); ?></td>
                                        <td class="itemQty"><?= (int)$item['total_quantity']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr>
                                    <th>Total Items</th>
                                    <th id="grandTotalQty"><?= $grandTotal; ?></th>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2">No items ordered yet.</td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>

                    <div class="reportActions">
                        <button type="button" id="copyReportBtn" class="createOrderBtn">Copy Summary for WhatsApp / Docs</button>
                        <a href="<?= BASE_URL; ?>/orders/order_details.php?order_id=<?= $order_id; ?>" class="duplicateBtn">Back to Order Details</a>
                    </div>
                    <p id="copyFeedback" style="color: green; margin-top: 8px; display: none;">Copied to clipboard!</p>
                <?php else: ?>
                    <p>Order not found.</p>
                <?php endif; ?>
            </div>
        </main>

    <script src="js/script.js"></script>

    </body>
</html>