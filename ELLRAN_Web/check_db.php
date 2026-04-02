<?php
// Include our working database connection
require_once 'db.php';

// Ask SQL Server for all the column names in the UserInfo table
$sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'UserInfo'";
$stmt = sqlsrv_query($conn, $sql);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

echo "<h3>Exact Columns in your UserInfo table:</h3>";
echo "<ul>";
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    echo "<li>" . $row['COLUMN_NAME'] . "</li>";
}
echo "</ul>";
?>