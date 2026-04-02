<?php
session_start();
require_once 'db.php';

// USER DATA RETRIEVAL
$isLoggedIn = isset($_SESSION['user_num']);
$userName = "GUEST";

if ($isLoggedIn) {
    $sql = "SELECT UserName FROM UserInfo WHERE UserNum = ?";
    $stmt = sqlsrv_query($conn, $sql, array($_SESSION['user_num']));
    if ($stmt) {
        $userData = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        $userName = $userData['UserName'] ?? "GUEST";
    }
}

// 1. SQL: TOP SCHOLARS (LEVEL)
$rankLevelSql = "SELECT TOP 10 ChaName, ChaLevel, ChaSchool FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaLevel DESC"; 
$rankLevelStmt = sqlsrv_query($conn, $rankLevelSql);

// 2. SQL: TOP KILLERS (PK)
$rankKillSql = "SELECT TOP 10 ChaName, ChaPK FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaPK DESC";
$rankKillStmt = sqlsrv_query($conn, $rankKillSql);

// 3. SQL: TOP GUILDS (Based on your screenshot columns)
$rankGuildSql = "SELECT TOP 10 G.GuName, G.GuMoney, C.ChaName as MasterName 
                 FROM RanGame1.dbo.GuildInfo G
                 LEFT JOIN RanGame1.dbo.ChaInfo C ON G.ChaNum = C.ChaNum
                 ORDER BY G.GuMoney DESC";
$rankGuildStmt = sqlsrv_query($conn, $rankGuildSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ranking | ELLRAN ONLINE</title>
    <link rel="stylesheet" href="style.css?v=3.0">
    <style>
        .rankings-wrapper { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 20px; 
            width: 95%; 
            max-width: 1600px; 
            margin: 8rem auto 4rem auto; 
            position: relative; 
            z-index: 5; 
            justify-content: center; 
        }
        .rank-box { 
            flex: 1; 
            min-width: 400px; 
            background: rgba(10, 10, 10, 0.95); 
            padding: 30px; 
            border-radius: 4px; 
            border-top: 4px solid #c6ff00; 
            box-shadow: 0 20px 50px rgba(0,0,0,0.8); 
            backdrop-filter: blur(15px); 
        }
        .killer-box { border-top-color: #ff003c; }
        .guild-box { border-top-color: #00e5ff; }

        h2 { text-align: center; font-weight: 900; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 2px; font-size: 1.8rem; }
        .scholar-title { color: #c6ff00; }
        .killer-title { color: #ff003c; }
        .guild-title { color: #00e5ff; }
        
        .rank-table { width: 100%; border-collapse: collapse; margin-top: 25px; }
        .rank-table th { background: #000; color: #666; padding: 15px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; }
        .rank-table td { padding: 15px; border-bottom: 1px solid #1a1a1a; text-align: center; color: #eee; font-weight: 700; font-size: 0.9rem; }

        /* Highlight Rank 1 */
        .rank-1-row td { background: rgba(255, 215, 0, 0.05) !important; color: #FFD700 !important; border-top: 1px solid gold; border-bottom: 1px solid gold; }
        .killer-1-row td { background: rgba(255, 0, 60, 0.05) !important; color: #ff003c !important; border-top: 1px solid #ff003c; border-bottom: 1px solid #ff003c; }
        .guild-1-row td { background: rgba(0, 229, 255, 0.05) !important; color: #00e5ff !important; border-top: 1px solid #00e5ff; border-bottom: 1px solid #00e5ff; }
        
        .school-sg { color: #00e5ff; } .school-mp { color: #ff0055; } .school-ph { color: #c6ff00; }
    </style>
</head>
<body>


    <div class="rankings-wrapper">
        <div class="rank-box">
            <h2 class="scholar-title">TOP SCHOLAR</h2>
            <table class="rank-table">
                <thead><tr><th>#</th><th>Name</th><th>School</th><th>Lv</th></tr></thead>
                <tbody>
                    <?php $r=1; while($row=sqlsrv_fetch_array($rankLevelStmt, SQLSRV_FETCH_ASSOC)): 
                        $sch = ($row['ChaSchool']==0)?"SG":(($row['ChaSchool']==1)?"MP":"PH");
                        $schC = ($row['ChaSchool']==0)?"school-sg":(($row['ChaSchool']==1)?"school-mp":"school-ph");
                    ?>
                    <tr class="<?=($r==1)?'rank-1-row':''?>">
                        <td><?=$r?></td>
                        <td><?=$row['ChaName']?></td>
                        <td class="<?=$schC?>"><?=$sch?></td>
                        <td><?=$row['ChaLevel']?></td>
                    </tr>
                    <?php $r++; endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="rank-box killer-box">
            <h2 class="killer-title">TOP KILLER</h2>
            <table class="rank-table">
                <thead><tr><th>#</th><th>Name</th><th>PK Score</th></tr></thead>
                <tbody>
                    <?php $r=1; while($row=sqlsrv_fetch_array($rankKillStmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr class="<?=($r==1)?'killer-1-row':''?>">
                        <td><?=$r?></td>
                        <td><?=$row['ChaName']?></td>
                        <td><?=($row['ChaPK'] ?? 0)?></td>
                    </tr>
                    <?php $r++; endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="rank-box guild-box">
            <h2 class="guild-title">TOP GUILD</h2>
            <table class="rank-table">
                <thead><tr><th>#</th><th>Guild Name</th><th>Master</th><th>Money</th></tr></thead>
                <tbody>
                    <?php if($rankGuildStmt !== false): $r=1; while($row=sqlsrv_fetch_array($rankGuildStmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr class="<?=($r==1)?'guild-1-row':''?>">
                        <td><?=$r?></td>
                        <td style="color:#00e5ff"><?=($row['GuName'] ?? 'No Name')?></td>
                        <td><?=($row['MasterName'] ?? 'Unknown')?></td>
                        <td style="font-size: 0.8rem; color:#888;"><?=number_format($row['GuMoney'] ?? 0)?></td>
                    </tr>
                    <?php $r++; endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer style="text-align: center; color: #444; font-size: 0.75rem; padding-bottom: 40px; letter-spacing: 2px;">
        &copy; 2026 ELLRANONLINE • 167.114.3.111
    </footer>

</body>
</html>