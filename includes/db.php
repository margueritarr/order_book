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


    // standard reformat for phone numbers 
    function normalizePhone($rawPhone) {
     
        //remove dashes and spaces
        $cleaned = preg_replace('/[\s\-]/', '', trim($rawPhone));

        // check format, reject if contains invalid characters
        if (preg_match('/^01[0-9]{8,9}$/', $cleaned)) {
            $cleaned = '6' . $cleaned;
        }

        return preg_match('/^601[0-9]{8,9}$/', $cleaned) ? $cleaned : false;
    }


    // only allow authorised users to access page
    function getOrderIfAllowed($conn, $order_id, $user_id) {
        $order_id = (int)$order_id;
        $user_id  = (int)$user_id;

        if ($order_id <= 0 || $user_id <= 0) {
            return null;
        }

        $sql = "
            SELECT DISTINCT o.*,
                g.group_name,
                u.user_name
            FROM orders o
            LEFT JOIN groups g
                ON o.group_id = g.group_id
            LEFT JOIN user u
                ON o.order_owner = u.user_id
            LEFT JOIN user_order uo
                ON o.order_id = uo.order_id
            WHERE o.order_id = ?
            AND (o.order_owner = ? OR uo.order_user = ?)
            LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $order_id, $user_id, $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }
?>