<?php
session_start();
require_once 'db.php';

// Simple admin check — only UserType = 9 (admin) can access
if (!isset($_SESSION['user_num'])) {
    header("Location: login.php");
    exit();
}

$adminCheck = sqlsrv_query($conn, "SELECT UserType FROM RanUser.dbo.UserInfo WHERE UserNum = ?", array($_SESSION['user_num']));
$adminRow = sqlsrv_fetch_array($adminCheck, SQLSRV_FETCH_ASSOC);
if (!$adminRow || $adminRow['UserType'] != 9) {
    die("Access denied. Admin only.");
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['survey_id'])) {
    $sid = intval($_POST['survey_id']);
    $action = $_POST['action'];

    if ($action === 'approve') {
        sqlsrv_query($conn, "UPDATE RanUser.dbo.PlayerSurvey SET Approved = 1 WHERE SurveyID = ?", array($sid));
    } elseif ($action === 'feature') {
        sqlsrv_query($conn, "UPDATE RanUser.dbo.PlayerSurvey SET Featured = 1, Approved = 1 WHERE SurveyID = ?", array($sid));
    } elseif ($action === 'unfeature') {
        sqlsrv_query($conn, "UPDATE RanUser.dbo.PlayerSurvey SET Featured = 0 WHERE SurveyID = ?", array($sid));
    } elseif ($action === 'reject') {
        sqlsrv_query($conn, "UPDATE RanUser.dbo.PlayerSurvey SET Approved = 0, Featured = 0 WHERE SurveyID = ?", array($sid));
    } elseif ($action === 'delete') {
        sqlsrv_query($conn, "DELETE FROM RanUser.dbo.PlayerSurvey WHERE SurveyID = ?", array($sid));
    }

    header("Location: admin_surveys.php");
    exit();
}

// Fetch all surveys
$filter = $_GET['filter'] ?? 'all';
$where = '';
if ($filter === 'pending') $where = 'WHERE Approved = 0';
elseif ($filter === 'approved') $where = 'WHERE Approved = 1';
elseif ($filter === 'featured') $where = 'WHERE Featured = 1';
elseif ($filter === 'quotes') $where = "WHERE DisplayText != ''";

$surveys = array();
$sql = "SELECT * FROM RanUser.dbo.PlayerSurvey $where ORDER BY SubmittedAt DESC";
$stmt = sqlsrv_query($conn, $sql);
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $surveys[] = $row;
    }
}

// Stats
$totalSurveys = count($surveys);
$avgRating = 0;
if ($totalSurveys > 0) {
    $sum = 0;
    foreach ($surveys as $s) $sum += $s['Rating'];
    $avgRating = round($sum / $totalSurveys, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Admin | ELLRAN</title>
    <link rel="stylesheet" href="style.css?v=20.0">
    <style>
        .admin-wrap {
            max-width: 1200px;
            margin: 5rem auto 3rem;
            padding: 0 20px;
            position: relative;
            z-index: 5;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .admin-header h1 {
            font-family: 'Teko', sans-serif;
            font-size: 2rem;
            color: #1a1a1a;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        .admin-stats {
            display: flex;
            gap: 20px;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.85rem;
            color: #888;
            font-weight: 600;
        }

        .admin-stats strong { color: #1a1a1a; }

        .filter-row {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }

        .filter-btn {
            font-family: 'Rajdhani', sans-serif;
            padding: 6px 16px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            color: #888;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .filter-btn.active {
            background: #c6ff00;
            color: #000;
            border-color: #c6ff00;
        }

        .survey-entry {
            background: rgba(255,255,255,0.92);
            border: 1px solid rgba(0,0,0,0.06);
            padding: 25px;
            margin-bottom: 8px;
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .survey-meta {
            flex: 1;
        }

        .survey-meta h4 {
            font-family: 'Rajdhani', sans-serif;
            font-size: 1rem;
            color: #1a1a1a;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .survey-meta .meta-info {
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.8rem;
            color: #999;
            margin-bottom: 8px;
        }

        .survey-meta .meta-info span { margin-right: 15px; }

        .survey-stars { color: #FFD700; font-size: 1rem; margin-bottom: 6px; }

        .survey-feedback {
            font-family: 'Rajdhani', sans-serif;
            color: #555;
            font-size: 0.9rem;
            font-weight: 500;
            line-height: 1.5;
            margin-bottom: 6px;
        }

        .survey-quote {
            font-family: 'Rajdhani', sans-serif;
            color: #1a1a1a;
            font-size: 0.95rem;
            font-weight: 600;
            font-style: italic;
            padding: 10px;
            background: #f9f9f9;
            border-left: 3px solid #c6ff00;
            margin-top: 8px;
        }

        .survey-badges {
            display: flex;
            gap: 6px;
            margin-top: 8px;
        }

        .badge {
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 3px 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .badge-approved { background: #e8f5e9; color: #2e7d32; }
        .badge-featured { background: #fff8e1; color: #f57f17; }
        .badge-pending { background: #f5f5f5; color: #999; }

        .survey-actions {
            display: flex;
            flex-direction: column;
            gap: 5px;
            flex-shrink: 0;
        }

        .action-btn {
            font-family: 'Rajdhani', sans-serif;
            padding: 6px 14px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.2s;
        }

        .btn-approve { background: #c6ff00; color: #000; }
        .btn-feature { background: #FFD700; color: #000; }
        .btn-unfeature { background: #f0f0f0; color: #888; }
        .btn-reject { background: #f5f5f5; color: #cc0000; }
        .btn-delete { background: #fff5f5; color: #cc0000; }

        .action-btn:hover { opacity: 0.8; }
    </style>
</head>
<body>

    <div class="video-bg-container">
        <video id="loopVideo" autoplay muted loop playsinline><source src="loop.mp4" type="video/mp4"></video>
    </div>
    <div class="video-overlay"></div>

    <div class="admin-wrap">
        <div class="admin-header">
            <h1>Survey Management</h1>
            <div class="admin-stats">
                <span>Total: <strong><?php echo $totalSurveys; ?></strong></span>
                <span>Avg Rating: <strong><?php echo $avgRating; ?>/5</strong></span>
            </div>
        </div>

        <div class="filter-row">
            <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
            <a href="?filter=pending" class="filter-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="?filter=approved" class="filter-btn <?php echo $filter === 'approved' ? 'active' : ''; ?>">Approved</a>
            <a href="?filter=featured" class="filter-btn <?php echo $filter === 'featured' ? 'active' : ''; ?>">Featured</a>
            <a href="?filter=quotes" class="filter-btn <?php echo $filter === 'quotes' ? 'active' : ''; ?>">Has Quote</a>
            <a href="index.php" class="filter-btn">Back to Site</a>
        </div>

        <?php if (empty($surveys)): ?>
            <div class="tac-panel" style="text-align: center; padding: 60px;">
                <p style="color: #999; font-family: 'Rajdhani', sans-serif; font-size: 1.1rem;">No surveys found.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($surveys as $s):
            $date = $s['SubmittedAt'] instanceof DateTime ? $s['SubmittedAt']->format('M j, Y g:ia') : '';
            $stars = str_repeat('&#9733;', $s['Rating']);
        ?>
        <div class="survey-entry">
            <div class="survey-meta">
                <h4><?php echo htmlspecialchars($s['UserName']); ?> <?php echo $s['ChaName'] ? '(' . htmlspecialchars($s['ChaName']) . ')' : ''; ?></h4>
                <div class="meta-info">
                    <span><?php echo $date; ?></span>
                    <span>Category: <?php echo htmlspecialchars($s['Category']); ?></span>
                    <?php if ($s['SessionMinutes'] > 0): ?>
                    <span>Session: <?php echo floor($s['SessionMinutes']/60); ?>h <?php echo $s['SessionMinutes']%60; ?>m</span>
                    <?php endif; ?>
                </div>
                <div class="survey-stars"><?php echo $stars; ?></div>
                <?php if ($s['Feedback']): ?>
                    <div class="survey-feedback"><?php echo htmlspecialchars($s['Feedback']); ?></div>
                <?php endif; ?>
                <?php if ($s['DisplayText']): ?>
                    <div class="survey-quote">"<?php echo htmlspecialchars($s['DisplayText']); ?>"</div>
                <?php endif; ?>
                <div class="survey-badges">
                    <?php if ($s['Approved']): ?>
                        <span class="badge badge-approved">Approved</span>
                    <?php else: ?>
                        <span class="badge badge-pending">Pending</span>
                    <?php endif; ?>
                    <?php if ($s['Featured']): ?>
                        <span class="badge badge-featured">Featured on Homepage</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="survey-actions">
                <?php if (!$s['Approved']): ?>
                <form method="POST"><input type="hidden" name="survey_id" value="<?php echo $s['SurveyID']; ?>">
                    <button name="action" value="approve" class="action-btn btn-approve">Approve</button>
                </form>
                <?php endif; ?>
                <?php if ($s['DisplayText'] && !$s['Featured']): ?>
                <form method="POST"><input type="hidden" name="survey_id" value="<?php echo $s['SurveyID']; ?>">
                    <button name="action" value="feature" class="action-btn btn-feature">Feature</button>
                </form>
                <?php endif; ?>
                <?php if ($s['Featured']): ?>
                <form method="POST"><input type="hidden" name="survey_id" value="<?php echo $s['SurveyID']; ?>">
                    <button name="action" value="unfeature" class="action-btn btn-unfeature">Unfeature</button>
                </form>
                <?php endif; ?>
                <?php if ($s['Approved']): ?>
                <form method="POST"><input type="hidden" name="survey_id" value="<?php echo $s['SurveyID']; ?>">
                    <button name="action" value="reject" class="action-btn btn-reject">Reject</button>
                </form>
                <?php endif; ?>
                <form method="POST" onsubmit="return confirm('Delete this survey permanently?')">
                    <input type="hidden" name="survey_id" value="<?php echo $s['SurveyID']; ?>">
                    <button name="action" value="delete" class="action-btn btn-delete">Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
