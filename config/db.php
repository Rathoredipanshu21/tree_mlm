<?php
$host = "localhost";
$user = "root";  // Change if needed
$pass = "";      // Change if needed
$db_name = "mlm_system";

$conn = mysqli_connect($host, $user, $pass, $db_name);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Helper: Get a specific setting value
function getSetting($conn, $key) {
    $sql = "SELECT meta_value FROM settings WHERE meta_key = '$key'";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return $row ? $row['meta_value'] : 0;
}

// Helper: Get user wallet balance
function getBalance($conn, $user_id) {
    $sql = "SELECT wallet FROM users WHERE id = '$user_id'";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return $row['wallet'];
}
?>