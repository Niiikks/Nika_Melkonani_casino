<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$user = getCurrentUser();
$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_balance':
            $userId = (int)$_POST['user_id'];
            $amount = (float)$_POST['amount'];
            if ($amount > 0) {
                $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $stmt->execute([$amount, $userId]);
                $stmt = $db->prepare("INSERT INTO transactions (user_id, type, amount, description) VALUES (?, 'deposit', ?, 'Admin bonus')");
                $stmt->execute([$userId, $amount]);
                setFlash('success', 'Balance added successfully!');
            }
            break;
            
        case 'delete_user':
            $userId = (int)$_POST['user_id'];
            if ($userId !== $_SESSION['user_id']) {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                setFlash('success', 'User deleted successfully!');
            }
            break;
            
        case 'reset_balance':
            $userId = (int)$_POST['user_id'];
            $stmt = $db->prepare("UPDATE users SET balance = ? WHERE id = ?");
            $stmt->execute([STARTING_BALANCE, $userId]);
            setFlash('success', 'Balance reset successfully!');
            break;
    }
    
    redirect('index.php');
}

// Get statistics
$stats = [];

// Total users
$stmt = $db->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $stmt->fetch()['count'];

// Total games played
$stmt = $db->query("SELECT COUNT(*) as count FROM game_history");
$stats['total_games'] = $stmt->fetch()['count'];

// Total wagered
$stmt = $db->query("SELECT SUM(bet_amount) as total FROM game_history");
$stats['total_wagered'] = $stmt->fetch()['total'] ?? 0;

// Total won by players
$stmt = $db->query("SELECT SUM(win_amount) as total FROM game_history");
$stats['total_won'] = $stmt->fetch()['total'] ?? 0;

// Get all users
$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

// Get recent games
$stmt = $db->query("
    SELECT gh.*, u.username 
    FROM game_history gh 
    JOIN users u ON gh.user_id = u.id 
    ORDER BY gh.created_at DESC 
    LIMIT 20
");
$recentGames = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="../index.php" class="logo">🎰 <?= SITE_NAME ?></a>
            <ul class="nav-links">
                <li><a href="../index.php">Home</a></li>
                <li><a href="../profile.php">Profile</a></li>
                <li><a href="index.php" class="active">Admin</a></li>
                <li class="balance-display">💰 <?= formatMoney($_SESSION['balance']) ?></li>
                <li><a href="../logout.php" class="btn btn-outline">Logout</a></li>
            </ul>
        </div>
    </nav>

    <main class="admin-page">
        <div class="container">
            <h1>👨‍💼 Admin Dashboard</h1>
            
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <p><?= $flash['message'] ?></p>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="admin-stats">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?= $stats['total_users'] ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🎮</div>
                    <div class="stat-value"><?= number_format($stats['total_games']) ?></div>
                    <div class="stat-label">Games Played</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-value"><?= formatMoney($stats['total_wagered']) ?></div>
                    <div class="stat-label">Total Wagered</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-value"><?= formatMoney($stats['total_won']) ?></div>
                    <div class="stat-label">Total Won</div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="admin-section">
                <h2>👥 User Management</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Balance</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td><?= htmlspecialchars($u['username']) ?></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><?= formatMoney($u['balance']) ?></td>
                                    <td>
                                        <span class="badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                    <td class="actions">
                                        <!-- Add Balance -->
                                        <form method="POST" class="inline-form">
                                            <input type="hidden" name="action" value="add_balance">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="number" name="amount" placeholder="Amount" min="1" class="small-input">
                                            <button type="submit" class="btn btn-sm btn-success">Add</button>
                                        </form>
                                        
                                        <!-- Reset Balance -->
                                        <form method="POST" class="inline-form">
                                            <input type="hidden" name="action" value="reset_balance">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">Reset</button>
                                        </form>
                                        
                                        <!-- Delete User -->
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Delete this user?')">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Games -->
            <div class="admin-section">
                <h2>🎮 Recent Games</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>User</th>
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
                                    <td colspan="6" class="no-data">No games played yet</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentGames as $game): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($game['username']) ?></td>
                                        <td>
                                            <span class="game-badge <?= $game['game_type'] ?>">
                                                <?= ucfirst($game['game_type']) ?>
                                            </span>
                                        </td>
                                        <td><?= formatMoney($game['bet_amount']) ?></td>
                                        <td><?= htmlspecialchars($game['result']) ?></td>
                                        <td class="<?= $game['win_amount'] > 0 ? 'win' : 'loss' ?>">
                                            <?= formatMoney($game['win_amount']) ?>
                                        </td>
                                        <td><?= date('M d, H:i', strtotime($game['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="../js/games.js"></script>
</body>
</html>
