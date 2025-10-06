<?php
// Basic MySQL config for XAMPP. Rename DB to book_mgmt
$servername = "localhost";
$username = "root";      // default MySQL username in XAMPP
$password = "";          // set if you configured one
$dbname = "book_mgmt";   // standardized DB name

// Connect without DB first, then ensure DB exists, then select it
$conn = @new mysqli($servername, $username, $password);
if ($conn->connect_error) {
  http_response_code(500);
  die("DB server connection failed. Check MySQL service and credentials.");
}
@$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
if (!$conn->select_db($dbname)) {
  http_response_code(500);
  die("Unable to select database '$dbname'.");
}
$conn->set_charset('utf8mb4');
?>
