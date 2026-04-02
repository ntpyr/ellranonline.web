<?php
// ELLRAN Database Configuration
$host = "localhost";
$dbName = "RanUser"; 
$dbUser = "sa";      
$dbPass = "J0hnced14"; // Put your actual SQL password here

try {
    $conn = new PDO("sqlsrv:server=$host;Database=$dbName", $dbUser, $dbPass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection error. Check your SQL password.");
}
?>