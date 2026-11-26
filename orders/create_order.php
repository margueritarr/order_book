<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    
    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

$groups = $conn->query(
    "SELECT * FROM groups"
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $shop_name = $_POST['shop_name'];
    $options = $_POST['options'];
    $group_id = $_POST['group_id'];

    $order_owner = 1;

    $sql = "INSERT INTO orders
            (order_owner, order_date, shop_name, group_id)
            VALUES
            (?, NOW(), ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "isi",
        $order_owner,
        $shop_name,
        $group_id
    );

    $stmt->execute();

    $order_id = $stmt->insert_id;

    if (!empty($options)) {

        $option_list = explode(",", $options);

        foreach ($option_list as $option) {

            $option = trim($option);

            $sql =
            "INSERT INTO order_options
            (order_id, option_name)
            VALUES (?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "is",
                $order_id,
                $option
            );

            $stmt->execute();
        }
    }

    echo "Order Created. ID: ".$order_id;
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
                            <input type="date" id="order_date" name="order_date" required>
                            
                            <label>Title:</label>
                            <input type="text" id="order_title" name="order_title" required>

                            <label>Shop Name:</label>
                            <input type="text" id="shop_name" name="shop_name" required>
                            
                            <label>Closing date and time:</label>
                            <input type="datetime-local" id="order_close" name="order_close" required>

                            <label>Members:</label>
                            <input type="text" id="member" name="member" required> 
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
                            <h6>New Options:</h6>
                            <div class="newOptions">
                                <input type="text" id="newOptions" name="newOptions">
                                <button type="button" class="createOrderBtn">Add option</button>

                            </div>
                            <br>

                            <div class="orderOptionsList">
                                <h6>Order Options:</h6>
                                <div class="orderOptions">
                                    <span>Mcchicken</span>
                                    <button type="button" class="removeBtn">Remove</button>
                                </div>
                            </div>
                            
                    
                            <button type="submit" class="createOrderBtn">Create Order</button>

                        </form>
                    </div>
        </main>
    </body>
</html>