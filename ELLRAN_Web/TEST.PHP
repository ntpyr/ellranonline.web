<?php
echo "<h2>Server Status Diagnostics</h2>";

// Testing both External IP and Localhost
$ips_to_test = array('167.114.3.111', '127.0.0.1');
$port_to_test = 5100; // Login Port

foreach ($ips_to_test as $ip) {
    echo "<strong>Testing IP: $ip on Port $port_to_test...</strong><br>";
    
    // 2 second timeout
    $socket = @fsockopen($ip, $port_to_test, $errno, $errstr, 2); 
    
    if ($socket) {
        echo "<span style='color: green;'>SUCCESS! Ang port ay BUKAS at sumasagot.</span><br><br>";
        fclose($socket);
    } else {
        echo "<span style='color: red;'>FAILED! Error Code: $errno</span><br>";
        echo "<span style='color: red;'>Error Message: $errstr</span><br><br>";
    }
}
?>