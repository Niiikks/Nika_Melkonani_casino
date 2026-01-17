<?php
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getCurrentUser();
$message = '';
$messageType = '';

// Handle bet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bet'])) {
    $bet = (int)$_POST['bet'];
    
    if ($bet < 10) {
        $message = "Minimum bet is 10 coins!";
        $messageType = 'error';
    } elseif ($bet > $user['balance']) {
        $message = "Insufficient balance!";
        $messageType = 'error';
    } else {
        // Slot symbols
        $symbols = ['🍒', '🍋', '🍊', '🍇', '🔔', '💎', '7️⃣'];
        $weights = [30, 25, 20, 15, 5, 3, 2]; // Lower weight = rarer
        
        // Function to pick weighted random symbol
        function pickSymbol($symbols, $weights) {
            $total = array_sum($weights);
            $rand = mt_rand(1, $total);
            $cumulative = 0;
            
            foreach ($weights as $i => $weight) {
                $cumulative += $weight;
                if ($rand <= $cumulative) {
                    return $symbols[$i];
                }
            }
            return $symbols[0];
        }
        
        // Spin the reels
        $reel1 = pickSymbol($symbols, $weights);
        $reel2 = pickSymbol($symbols, $weights);
        $reel3 = pickSymbol($symbols, $weights);
        
        // Calculate winnings
        $winAmount = 0;
        $resultText = '';
        
        if ($reel1 === $reel2 && $reel2 === $reel3) {
            // Jackpot - all three match
            $multipliers = [
                '🍒' => 5, '🍋' => 8, '🍊' => 10, '🍇' => 15, 
                '🔔' => 25, '💎' => 50, '7️⃣' => 100
            ];
            $winAmount = $bet * $multipliers[$reel1];
            $resultText = "JACKPOT! $reel1$reel2$reel3";
            $message = "🎉 JACKPOT! You won " . formatMoney($winAmount) . "!";
            $messageType = 'success';
        } elseif ($reel1 === $reel2 || $reel2 === $reel3 || $reel1 === $reel3) {
            // Two match
            $winAmount = $bet * 2;
            $resultText = "Two Match! $reel1$reel2$reel3";
            $message = "🎊 Two of a kind! You won " . formatMoney($winAmount) . "!";
            $messageType = 'success';
        } else {
            $resultText = "No Match: $reel1$reel2$reel3";
            $message = "😢 No match. Better luck next spin!";
            $messageType = 'error';
        }
        
        // Update balance
        $netChange = $winAmount - $bet;
        updateBalance($_SESSION['user_id'], $netChange, $winAmount > 0 ? 'win' : 'bet', "Slots: $resultText");
        recordGame($_SESSION['user_id'], 'slots', $bet, $resultText, $winAmount);
        
        // Refresh user data
        $user = getCurrentUser();
        $_SESSION['balance'] = $user['balance'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slots - <?= SITE_NAME ?></title>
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
                <li class="balance-display">💰 <?= formatMoney($_SESSION['balance']) ?></li>
                <li><a href="../logout.php" class="btn btn-outline">Logout</a></li>
            </ul>
        </div>
    </nav>

    <main class="game-page">
        <div class="container">
            <div class="game-container slots-game">
                <h1>🎰 Slot Machine</h1>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>">
                        <p><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <!-- Slot Machine Display -->
                <div class="slot-machine">
                    <div class="slot-reels">
                        <div class="reel" id="reel1"><?= isset($reel1) ? $reel1 : '❓' ?></div>
                        <div class="reel" id="reel2"><?= isset($reel2) ? $reel2 : '❓' ?></div>
                        <div class="reel" id="reel3"><?= isset($reel3) ? $reel3 : '❓' ?></div>
                    </div>
                </div>

                <!-- Betting Form -->
                <form method="POST" class="game-controls">
                    <div class="bet-controls">
                        <label for="bet">Bet Amount:</label>
                        <div class="bet-input-group">
                            <button type="button" onclick="adjustBet(-10)">-</button>
                            <input type="number" id="bet" name="bet" value="10" min="10" max="<?= $user['balance'] ?>">
                            <button type="button" onclick="adjustBet(10)">+</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg spin-btn">
                        🎰 SPIN!
                    </button>
                </form>

                <!-- Paytable -->
                <div class="paytable">
                    <h3>💰 Paytable</h3>
                    <div class="paytable-grid">
                        <div class="pay-item">
                            <span>🍒🍒🍒</span>
                            <span>5x</span>
                        </div>
                        <div class="pay-item">
                            <span>🍋🍋🍋</span>
                            <span>8x</span>
                        </div>
                        <div class="pay-item">
                            <span>🍊🍊🍊</span>
                            <span>10x</span>
                        </div>
                        <div class="pay-item">
                            <span>🍇🍇🍇</span>
                            <span>15x</span>
                        </div>
                        <div class="pay-item">
                            <span>🔔🔔🔔</span>
                            <span>25x</span>
                        </div>
                        <div class="pay-item">
                            <span>💎💎💎</span>
                            <span>50x</span>
                        </div>
                        <div class="pay-item jackpot">
                            <span>7️⃣7️⃣7️⃣</span>
                            <span>100x</span>
                        </div>
                        <div class="pay-item">
                            <span>Any 2 Match</span>
                            <span>2x</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function adjustBet(amount) {
            const betInput = document.getElementById('bet');
            let newValue = parseInt(betInput.value) + amount;
            const maxBet = <?= $user['balance'] ?>;
            
            if (newValue < 10) newValue = 10;
            if (newValue > maxBet) newValue = maxBet;
            
            betInput.value = newValue;
        }
    </script>
    <script src="../js/games.js"></script>
</body>
</html>
