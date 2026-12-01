<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // include database connection from main root folder
    require_once __DIR__ . '/db.php';

    // check user identity, if user has not log in, return to login page (index.php)
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }

    $user_id = (int)$_SESSION['user_id'];

?>