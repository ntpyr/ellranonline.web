<?php
require_once 'db.php';
header('Content-Type: text/plain');

// Check the log for more details on Godzilla items
echo "=== Log entries with Godzilla ===\n";
$logDir = 'C:/ELLRAN_Web/ellranserverfiles/Logs/ErrorLog/';
$files = glob($logDir . '*.txt');
foreach ($files as $f) {
    $content = file_get_contents($f);
    if (stripos($content, 'godzilla') !== false || stripos($content, 'almighty') !== false) {
        $lines = explode("\n", $content);
        foreach ($lines as $line) {
            if (stripos($line, 'godzilla') !== false || stripos($line, 'almighty') !== false) {
                echo basename($f) . ": " . trim($line) . "\n";
            }
        }
    }
}

// Look at existing weapon patterns to understand the naming convention
echo "\n=== Weapon items in shop for reference ===\n";
$sql = "SELECT ItemMain, ItemSub, ItemName FROM RanShop.dbo.ShopItemMap WHERE Category = 1 AND ItemVisible = 1";
$stmt = sqlsrv_query($conn, $sql);
if ($stmt) { while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) echo "M={$r['ItemMain']} S={$r['ItemSub']} {$r['ItemName']}\n"; }
?>
