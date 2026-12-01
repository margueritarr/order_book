<?php
    
    session_start();

    // include database connection from main root folder
    require_once __DIR__ . '/includes/db.php';
    
    $password = $_POST['password'] ?? '';

    // strip phone number input - dashes and space
    $phone = normalizePhone($_POST['phone'] ?? '');

    if ($phone === false) {
        header("Location: index.php?error=invalid_format");
        exit();
    }

    // check login to user table
    $sql = "SELECT user_id, user_name,
                    password FROM user 
                            WHERE user_phone_number = ? 
                            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt -> bind_param("s", $phone);
    $stmt -> execute();
    $result = $stmt->get_result();

    if ($result -> num_rows === 1){
        $user = $result -> fetch_assoc();
        
       
        if (!empty($user['password'])) {
             // check password 
            $isValidPassword = !empty($user['password']) && (password_verify($password, $user['password']) || hash_equals($user['password'], $password));

            // if user has a password
            if ($isValidPassword) {
                // change existing password in sqldatabase to passwordhash
                if (!password_get_info($user['password'])['algo']) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $rehashStmt = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
                    $rehashStmt->bind_param("si", $newHash, $user['user_id']);
                    $rehashStmt->execute();
                }

                //store user session for other pages
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['user_name'] = $user['user_name'];

                //redirect
                header("Location: homepage.php");
                exit();
                
                //redirect to login page if password is invalid
            } else {
                header("Location: index.php?error=1");    
                exit();
            }  
        }

        // if user has an account (registed via order) with null password
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['user_name'] = $user['user_name'];

        header("Location: settings.php?setup=1");
        exit();

    } else {
        // if user doesn't have an account, log in with null password, and insert user to user table
        $createStmt = $conn->prepare("INSERT INTO user (user_name, user_phone_number) VALUES ('Pending Username', ?)");
        $createStmt->bind_param("s", $phone);
        $createStmt->execute();

        session_regenerate_id(true);
        $_SESSION['user_id']   = $createStmt->insert_id;
        $_SESSION['user_name'] = 'Pending Username';

        header("Location: settings.php?setup=1");
        exit();
    }  

?>