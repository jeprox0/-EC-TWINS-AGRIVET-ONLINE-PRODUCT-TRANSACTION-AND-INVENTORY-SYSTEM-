<?php
// Database connection
define('BASE_URL', '/eltwins_agrivet/');
$servername = "localhost";
$user = "root";
$password = "";
$dbname = "eltwins";
$conn = mysqli_connect($servername, $user, $password, $dbname);
if (!$conn) {
 die("Connection failed: " . mysqli_connect_error());
}
?>