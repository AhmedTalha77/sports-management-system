<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "sports_db");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>