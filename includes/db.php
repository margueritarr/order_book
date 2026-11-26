<?php

// set root path for all include links
define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', '/order_book');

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

?>