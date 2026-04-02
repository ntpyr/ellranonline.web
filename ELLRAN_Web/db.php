<?php
sqlsrv_configure("WarningsReturnAsErrors", 0);

$serverName = "167.114.3.111";
$connectionOptions = array(
    "Database" => "RanUser",
    "Uid" => "sa",
    "PWD" => "J0hnced14",
    "CharacterSet" => "UTF-8",
    "Encrypt" => false
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    error_log("ELLRAN DB connection failed: " . print_r(sqlsrv_errors(), true));
    die("Database connection error. Please try again later.");
}
?>
