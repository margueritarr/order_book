<!DOCTYPE html>
<html>
<head>
    <title>Group Order Recording System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="index">

<div class = mainTitle>
<h1>Group Order <br> Recording System</h1>
</div>

<!-- login page, functions written in login_process.php -->

<h2>Enter your phone number: </h2>

<?php
    if(isset($_GET['error'])){
?>
<p class="errorMsg">Invalid phone number or password. Please try again.</p>
<?php
    }

?>

<div class="loginForm">
    <form id="loginForm" action="login_process.php" method="POST">
        <input type="tel" id="loginPhoneNo" name="phone" placeholder="601112345678"
               pattern="^(601|01)[0-9]{8,9}$" minlength="10" maxlength="12" inputmode="numeric" required>
        <br>
        <input type="password" id="loginPassword" name="password" placeholder="Password (leave blank if first time login)">
        <br>
        <button type="submit" id="loginBtn">Login / Sign Up</button>
    </form>
</div>

<script src="js/script.js"></script>

</body>
</html>