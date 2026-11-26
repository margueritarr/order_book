<?php
    
    session_start();

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';

    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';

    $sql = "SELECT * FROM user WHERE user_phone_number = ? AND password = ?";

    $stmt = $conn->prepare($sql);

    $stmt -> bind_param(
        "ss",
        $phone,
        $password);

    $stmt -> execute();

    $result = $stmt->get_result();

    if ($result -> num_rows == 1){
        $user = $result -> fetch_assoc();
        
        //store user session for other pages
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['user_name'];

        //redirect
        header("Location: homepage.php");
        exit();
    } 
    else {
        header("Location: index.php?error=1");    
        exit();
    }


    

?>