<?php
$pageTitle = "Ranking | ELLRAN ONLINE";
$currentPage = "rankings";
require_once 'includes/header.php';

// TOP SCHOLARS (LEVEL)
$rankLevelSql = "SELECT TOP 10 ChaName, ChaLevel, ChaSchool FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaLevel DESC";
$rankLevelStmt = sqlsrv_query($conn, $rankLevelSql);

// TOP KILLERS (PK)
$rankKillSql = "SELECT TOP 10 ChaName, ChaPK FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaPK DESC";
$rankKillStmt = sqlsrv_query($conn, $rankKillSql);

// TOP GUILDS
$rankGuildSql = "SELECT TOP 10 G.GuName, G.GuMoney, C.ChaName as MasterName
                 FROM RanGame1.dbo.GuildInfo G
                 LEFT JOIN RanGame1.dbo.ChaInfo C ON G.ChaNum = C.ChaNum
                 ORDER BY G.GuMoney DESC";
$rankGuildStmt = sqlsrv_query($conn, $rankGuildSql);

function rankBadge($rank) {
    if ($rank == 1) return '<span class="rank-medal medal-gold">1</span>';
    if ($rank == 2) return '<span class="rank-medal medal-silver">2</span>';
    if ($rank == 3) return '<span class="rank-medal medal-bronze">3</span>';
    return $rank;
}
?>

    <div class="rankings-wrapper">
        <div class="rank-box">
            <h2 class="scholar-title">TOP SCHOLAR</h2>
            <table class="rank-table">
                <thead><tr><th>#</th><th>Name</th><th>School</th><th>Lv</th></tr></thead>
                <tbody>
                    <?php $r=1; if($rankLevelStmt): while($row=sqlsrv_fetch_array($rankLevelStmt, SQLSRV_FETCH_ASSOC)):
                        $sch = ($row['ChaSchool']==0)?"SG":(($row['ChaSchool']==1)?"MP":"PH");
                        $schC = ($row['ChaSchool']==0)?"school-sg":(($row['ChaSchool']==1)?"school-mp":"school-ph");
                    ?>
                    <tr class="<?=($r==1)?'rank-1-row':''?>">
                        <td><?=rankBadge($r)?></td>
                        <td><?=htmlspecialchars($row['ChaName'])?></td>
                        <td class="<?=$schC?>"><?=$sch?></td>
                        <td><?=$row['ChaLevel']?></td>
                    </tr>
                    <?php $r++; endwhile; endif; ?>
                </tbody>
            </table>
        </div>

        <div class="rank-box killer-box">
            <h2 class="killer-title">TOP KILLER</h2>
            <table class="rank-table">
                <thead><tr><th>#</th><th>Name</th><th>PK Score</th></tr></thead>
                <tbody>
                    <?php $r=1; if($rankKillStmt): while($row=sqlsrv_fetch_array($rankKillStmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr class="<?=($r==1)?'killer-1-row':''?>">
                        <td><?=rankBadge($r)?></td>
                        <td><?=htmlspecialchars($row['ChaName'])?></td>
                        <td><?=number_format($row['ChaPK'] ?? 0)?></td>
                    </tr>
                    <?php $r++; endwhile; endif; ?>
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
                        <td><?=rankBadge($r)?></td>
                        <td class="school-sg"><?=htmlspecialchars($row['GuName'] ?? 'No Name')?></td>
                        <td><?=htmlspecialchars($row['MasterName'] ?? 'Unknown')?></td>
                        <td style="font-size: 0.8rem;"><?=number_format($row['GuMoney'] ?? 0)?></td>
                    </tr>
                    <?php $r++; endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
