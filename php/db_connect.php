<?php
$servername = "localhost";  // Database server
$username = "root";         // Database username
$password = "";             // Database password
$dbname = "smrim_db";  // Database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection - store error instead of dying
if ($conn->connect_error) {
    $_DB_ERROR = "Connection failed: " . $conn->connect_error;
}
?>
