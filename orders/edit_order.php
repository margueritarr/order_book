<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }

    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

    $order_id = $_GET['order_id'] ?? 0;

    $orderSql = " SELECT * 
                    FROM orders 
                    WHERE order_id = ?";

    $stmt = $conn->prepare($orderSql);
    $stmt->bind_param("i",$order_id);
    $stmt->execute();
    $orderResult = $stmt->get_result();
    $order = $orderResult->fetch_assoc();

    if($_SERVER['REQUEST_METHOD'] == 'POST'){
        $order_date = $_POST['order_date'];
        $order_title = $_POST['order_title'];
        $shop_name = $_POST['shop_name'];
        $order_close = $_POST['order_close'];

        $sql="UPDATE orders
                SET order_date = ?,
                    order_title = ?,
                    shop_name = ?,
                    order_close = ?
                    
                WHERE order_id = ?
            ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $order_date, $order_title, $shop_name, $order_close, $order_id);
        $stmt->execute();
    
    
    $options = $_POST['newOptions'] ?? '';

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

    header("Location: order_details.php?order_id=".$order_id);
        exit();
    }

?>

<!DOCTYPE html>
<html>
    <head>
        <title>Edit order</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body class="editOrder">
        <div class="fixedHeaderBar">
            <?php include '../includes/header.php'; ?>

            <?php include '../includes/navbar.php'; ?>

                
                    <div class="pagetitle">    
                        <h2>Orders</h2>
                    </div>
        </div>
        
        <main class="editOrderMainContent">
            <div class="orderForm">

                <form method="POST">

                    <h6>Owner: <?= $_SESSION['user_name']; ?></h6>
                    <br>

                    <h6>Order Details:</h6>
                    <label>Date:</label>
                    <input type="datetime-local" id="order_date" name="order_date" value="<?= !empty($order['order_date']) ? date('Y-m-d\TH:i', strtotime($order['order_date'])) : ''; ?>">
                    
                    <label>Title:</label>
                    <input type="text" id="order_title" name="order_title" value="<?=$order['order_title'] ?? 'None' ;?>">

                    <label>Shop Name:</label>
                    <input type="text" id="shop_name" name="shop_name" value="<?= $order['shop_name'] ?? 'None' ; ?>">
                    
                    <label>Closing date and time:</label>
                    <input type="datetime-local" id="order_close" name="order_close" value="<?= !empty($order['order_date']) ? date('Y-m-d\TH:i', strtotime($order['order_date'])) : ''; ?>">

                    <div class="participantOrders">
                        <h6>Submitted Orders:</h6>
                            <?php include '../includes/participant_orders.php'; ?>
                    </div>
                    <br>

                    <h6>Current Order Options:</h6>
                    <?php include ROOT_PATH . '/includes/order_options.php'; ?>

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
                        <button type="submit" class="createOrderBtn">Save changes</button>
                    </div>
                    <div class="centerAlignBtn">                    
                        <a href="order_details.php?order_id=<?= $order_id; ?>" class="duplicateBtn">Back to Order Details</a>
                    </div>

                </form>
            </div>

        </main>

    <script src="../js/script.js"></script>

    </body>
</html>
