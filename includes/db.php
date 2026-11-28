<?php

    // set root path for all include links
    define('ROOT_PATH', dirname(__DIR__));
    define('BASE_URL', '/order_book');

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

    //set local time for orders close time
    date_default_timezone_set('Asia/Kuala_Lumpur');
    $conn->query("SET time_zone = '+8:00'");

    // update order_status with closed after order_close time is over
    $conn->query("UPDATE orders 
                    SET order_status = 'Closed' 
                    WHERE order_status = 'Active' 
                    AND order_close <= NOW()");

?>