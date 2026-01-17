<?php
require_once 'includes/functions.php';

// Require login
if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();
$flash = getFlash();

// Get user statistics
$db = getDB();

// Total games played
$stmt = $db->prepare("SELECT COUNT(*) as total FROM game_history WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$totalGames = $stmt->fetch()['total'];

// Total winnings
$stmt = $db->prepare("SELECT SUM(win_amount) as total FROM game_history WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$totalWinnings = $stmt->fetch()['total'] ?? 0;

// Recent games
$stmt = $db->prepare("SELECT * FROM game_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$_SESSION['user_id']]);
$recentGames = $stmt->fetchAll();

// Recent transactions
$stmt = $db->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$_SESSION['user_id']]);
$recentTransactions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">🎰 <?= SITE_NAME ?></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="profile.php" class="active">Profile</a></li>
                <?php if (isAdmin()): ?>
                    <li><a href="admin/index.php">Admin</a></li>
                <?php endif; ?>
                <li class="balance-display">💰 <?= formatMoney($_SESSION['balance']) ?></li>
                <li><a href="logout.php" class="btn btn-outline">Logout</a></li>
            </ul>
        </div>
    </nav>

    <main class="profile-page">
        <div class="container">
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <p><?= $flash['message'] ?></p>
                </div>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar">
                    <span><?= strtoupper(substr($user['username'], 0, 1)) ?></span>
                </div>
                <div class="profile-info">
                    <h1><?= htmlspecialchars($user['username']) ?></h1>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                    <p class="join-date">Member since <?= date('F Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-value"><?= formatMoney($user['balance']) ?></div>
                    <div class="stat-label">Current Balance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🎮</div>
                    <div class="stat-value"><?= $totalGames ?></div>
                    <div class="stat-label">Games Played</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-value"><?= formatMoney($totalWinnings) ?></div>
                    <div class="stat-label">Total Winnings</div>
                </div>
            </div>

            <!-- History Tabs -->
            <div class="history-section">
                <div class="tabs">
                    <button class="tab-btn active" data-tab="games">Game History</button>
                    <button class="tab-btn" data-tab="transactions">Transactions</button>
                </div>

                <!-- Game History -->
                <div class="tab-content active" id="games">
                    <div class="history-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Game</th>
                                    <th>Bet</th>
                                    <th>Result</th>
                                    <th>Win</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentGames)): ?>
                                    <tr>
                                        <td colspan="5" class="no-data">No games played yet</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentGames as $game): ?>
                                        <tr>
                                            <td>
                                                <span class="game-badge <?= $game['game_type'] ?>">
                                                    <?= ucfirst($game['game_type']) ?>
                                                </span>
                                            </td>
                                            <td><?= formatMoney($game['bet_amount']) ?></td>
                                            <td><?= htmlspecialchars($game['result']) ?></td>
                                            <td class="<?= $game['win_amount'] > 0 ? 'win' : 'loss' ?>">
                                                <?= $game['win_amount'] > 0 ? '+' : '' ?><?= formatMoney($game['win_amount']) ?>
                                            </td>
                                            <td><?= date('M d, H:i', strtotime($game['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Transactions -->
                <div class="tab-content" id="transactions">
                    <div class="history-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Description</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentTransactions)): ?>
                                    <tr>
                                        <td colspan="4" class="no-data">No transactions yet</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentTransactions as $tx): ?>
                                        <tr>
                                            <td>
                                                <span class="tx-badge <?= $tx['type'] ?>">
                                                    <?= ucfirst($tx['type']) ?>
                                                </span>
                                            </td>
                                            <td class="<?= in_array($tx['type'], ['deposit', 'win']) ? 'win' : 'loss' ?>">
                                                <?= in_array($tx['type'], ['deposit', 'win']) ? '+' : '-' ?><?= formatMoney($tx['amount']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($tx['description']) ?></td>
                                            <td><?= date('M d, H:i', strtotime($tx['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/games.js"></script>
</body>
</html>
