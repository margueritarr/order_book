<header>
    <h2>Group Order Recording System</h2> 
    
    <p class="welcomeMsg">
        Welcome, 
        <?= htmlspecialchars($_SESSION['user_name']);?>!
    </p>

    <a href="<?= BASE_URL; ?>/logout.php" class = "logoutBtn">Logout</a>
    
    
</header>