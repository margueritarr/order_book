<?php

    // set root path for all include links
    define('ROOT_PATH', dirname(__DIR__));
    define('BASE_URL', '/order_book');

    define('APP_DEBUG', true); 

    // establish connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "order_book";

    $conn = new mysqli(
                        $servername,
                        $username,
                        $password,
                        $dbname,
                        3307
                        );


    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // link to functions file
    require_once __DIR__ . '/functions.php';
    //set local time for orders close time
    // update order_status with closed after order_close time is over
    // standard reformat for phone numbers [function normalizePhone($rawPhone)]
    // only allow authorised users to access page  [function getOrderIfAllowed($conn, $order_id, $user_id)]
    // establish user_order for all participants - from group and individual/additional members [function addParticipantToOrder($conn, $order_id, $participant_id)]
    // check participant list for orders
?>