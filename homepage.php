<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: index.php");
        exit();
    }

    include 'includes/db.php';

?>

<!DOCTYPE html>
<html>
<head>
    <title>Group Order Recording System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="homepage">

<header>
    <h3>Group Order Recording System</h3> 
    <p class="welcomeMsg">
        Welcome, 
        <?= $_SESSION['user_name'];?>!

    <a href="logout.php" class = "logoutBtn">
        Logout
    </a>
    </p>   
    
</header>


<div class="navbar">
<ul>
    <li><a href="homepage.php" title="Dashboard">Home</a></li>
    <li><a href ="orders/list_orders.php" title="Manage order tickets">Orders</a></li>
    <li><a href="groups/list_groups.php" title="Manage order groups">Groups</a></li>
    <li><a href="settings.php" title="User settings">Settings</a></li>
</ul>
</div>

<main class=mainContent>
    
        <h2>Orders</h2>

    <div class = "homepageHeader">
        
        <div class = "filterBar">
            <button class = "filterBtn">All</button>    
            <button class = "filterBtn">Owned by me</button>
            <button class = "filterBtn">Owned by others</button>
        </div>
        <a href="orders/create_order.php" class="homepageCreateOrderBtn"> Create Order </a>
        
    </div>

    <div>
        <h3>Upcoming Orders</h3>
    </div>

    <div class="homepageOrdersCards">
        
        <div class="homepageOrderCard">
            <h4>McDonald's</h4>

            <p><strong>Date:</strong> 12 Oct 2026</p>
            <p><strong>Closes:</strong> 11:00 AM</p>
            <p><strong>Owner:</strong> Muthu</p>
            <p><strong>Group:</strong> Finance Team</p>
            <p class="statusOpen">
                Open
            </p>
            <button class="viewBtn">
                View Order
            </button>
        </div>
    </div>

</main>

<script src="js/script.js"></script>

</body>
</html>