<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: index.php");
        exit();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

?>

<!DOCTYPE html>
<html>
    <head>
        <title>Group Order Recording System</title>
        <link rel="stylesheet" href="css/style.css">
    </head>

    <body class="restaurantReport">

    <?php include 'includes/header.php'; ?>

    <?php include 'includes/navbar.php'; ?>

        <main class="reportMainContent">
            <div class="reportBox">
            <h2>Restaurant Report</h2>

                <div class="reportCard">
                    <h3>McDonald's</h3><br>
                    <p><strong>Date:</strong> 12 Oct 2026</p>
                    <p><strong>Order Owner:</strong> Muthu</p>
                    <p><strong>Group:</strong> Finance Team</p>
                    <p class="statusClosed">Closed</p>
                </div>

                <div class="reportCard">
                    <h3>Order Summary</h3>
                    <table class="reportTable">
                        <tr>
                            <th>Item</th>
                            <th>Quantity</th>
                        </tr>
                        <tr>
                            <td>McChicken Set</td>
                            <td>5</td>
                        </tr>
                        <tr>
                            <td>McSpicy Set</td>
                            <td>3</td>
                        </tr>
                        <tr>
                            <td>Nuggets Set</td>
                            <td>2</td>
                        </tr>
                    </table>
                </div>

            <div class="reportActions">
                <button class="createOrderBtn">Duplicate Order</button>
                <button class="createOrderBtn">Export</button>
                <button class="createOrderBtn">Print</button>

            </div>
            

        </main>

    <script src="js/script.js"></script>

    </body>
</html>