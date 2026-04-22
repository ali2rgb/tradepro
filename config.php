<?php
$conn = mysqli_connect("localhost", "root", "", "trading_journal");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>