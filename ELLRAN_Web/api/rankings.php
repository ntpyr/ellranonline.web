<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache');

require_once __DIR__ . '/../db.php';

$data = [
    'scholars' => [],
    'killers' => [],
    'guilds' => []
];

// TOP SCHOLARS (LEVEL)
$sql = "SELECT TOP 10 ChaName, ChaLevel, ChaSchool FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaLevel DESC";
$stmt = sqlsrv_query($conn, $sql);
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $schools = [0 => 'SG', 1 => 'MP', 2 => 'PH'];
        $data['scholars'][] = [
            'name' => $row['ChaName'],
            'level' => (int)$row['ChaLevel'],
            'school' => $schools[$row['ChaSchool']] ?? 'Unknown'
        ];
    }
}

// TOP KILLERS (PK)
$sql = "SELECT TOP 10 ChaName, ChaPK FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaPK DESC";
$stmt = sqlsrv_query($conn, $sql);
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data['killers'][] = [
            'name' => $row['ChaName'],
            'pk' => (int)($row['ChaPK'] ?? 0)
        ];
    }
}

// TOP GUILDS
$sql = "SELECT TOP 10 G.GuName, G.GuMoney, C.ChaName as MasterName
        FROM RanGame1.dbo.GuildInfo G
        LEFT JOIN RanGame1.dbo.ChaInfo C ON G.ChaNum = C.ChaNum
        ORDER BY G.GuMoney DESC";
$stmt = sqlsrv_query($conn, $sql);
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data['guilds'][] = [
            'name' => $row['GuName'] ?? 'No Name',
            'master' => $row['MasterName'] ?? 'Unknown',
            'money' => (int)($row['GuMoney'] ?? 0)
        ];
    }
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);
