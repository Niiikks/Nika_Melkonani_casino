<?php
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getCurrentUser();
$message = '';
$messageType = '';
$diceResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bet'])) {
    $bet = (int)$_POST['bet'];
    $betType = $_POST['bet_type'];
    $betValue = (int)($_POST['bet_value'] ?? 0);
    
    if ($bet < 5) {
        $message = "Minimum bet is 5 coins!";
        $messageType = 'error';
    } elseif ($bet > $user['balance']) {
        $message = "Insufficient balance!";
        $messageType = 'error';
    } else {
        // Roll the dice
        $dice1 = mt_rand(1, 6);
        $dice2 = mt_rand(1, 6);
        $total = $dice1 + $dice2;
        $diceResult = ['dice1' => $dice1, 'dice2' => $dice2, 'total' => $total];
        
        $winAmount = 0;
        $resultText = "Rolled $dice1 + $dice2 = $total";
        
        switch ($betType) {
            case 'high':
                // Total 8-12
                if ($total >= 8) {
                    $winAmount = $bet * 2;
                    $message = "📈 High wins! You rolled $total. Won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                }
                $resultText .= " (Bet: High)";
                break;
                
            case 'low':
                // Total 2-6
                if ($total <= 6) {
                    $winAmount = $bet * 2;
                    $message = "📉 Low wins! You rolled $total. Won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                }
                $resultText .= " (Bet: Low)";
                break;
                
            case 'seven':
                // Exactly 7
                if ($total === 7) {
                    $winAmount = $bet * 4;
                    $message = "🎯 Lucky Seven! Won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                }
                $resultText .= " (Bet: Seven)";
                break;
                
            case 'doubles':
                // Both dice same
                if ($dice1 === $dice2) {
                    $winAmount = $bet * 5;
                    $message = "🎲🎲 Doubles! Won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                }
                $resultText .= " (Bet: Doubles)";
                break;
                
            case 'exact':
                // Exact total
                if ($total === $betValue) {
                    $multiplier = ($betValue === 2 || $betValue === 12) ? 30 : 
                                  (($betValue === 3 || $betValue === 11) ? 15 : 
                                  (($betValue === 4 || $betValue === 10) ? 10 : 
                                  (($betValue === 5 || $betValue === 9) ? 7 : 
                                  (($betValue === 6 || $betValue === 8) ? 6 : 5))));
                    $winAmount = $bet * $multiplier;
                    $message = "🎯 Exact match! Won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                }
                $resultText .= " (Bet: Exact $betValue)";
                break;
        }
        
        if ($winAmount === 0) {
            $message = "😢 No win. You rolled $dice1 + $dice2 = $total";
            $messageType = 'error';
        }
        
        // Update balance
        $netChange = $winAmount - $bet;
        updateBalance($_SESSION['user_id'], $netChange, $winAmount > 0 ? 'win' : 'bet', "Dice: $resultText");
        recordGame($_SESSION['user_id'], 'dice', $bet, $resultText, $winAmount);
        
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
    <title>Dice - <?= SITE_NAME ?></title>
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
            <div class="game-container dice-game">
                <h1>🎲 Dice</h1>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>">
                        <p><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <!-- Dice Display -->
                <div class="dice-display">
                    <div class="dice" id="dice1"><?= $diceResult ? $diceResult['dice1'] : '?' ?></div>
                    <div class="dice" id="dice2"><?= $diceResult ? $diceResult['dice2'] : '?' ?></div>
                    <?php if ($diceResult): ?>
                        <div class="dice-total">Total: <?= $diceResult['total'] ?></div>
                    <?php endif; ?>
                </div>

                <!-- Betting Form -->
                <form method="POST" class="game-controls">
                    <div class="bet-controls">
                        <label for="bet">Bet Amount:</label>
                        <div class="bet-input-group">
                            <button type="button" onclick="adjustBet(-5)">-</button>
                            <input type="number" id="bet" name="bet" value="10" min="5" max="<?= $user['balance'] ?>">
                            <button type="button" onclick="adjustBet(5)">+</button>
                        </div>
                    </div>

                    <!-- Bet Type Selection -->
                    <div class="dice-bets">
                        <h3>Choose Your Bet</h3>
                        
                        <div class="bet-options">
                            <label class="bet-option">
                                <input type="radio" name="bet_type" value="high" required>
                                <div class="bet-card">
                                    <span class="bet-name">📈 High</span>
                                    <span class="bet-desc">Total 8-12</span>
                                    <span class="bet-payout">2x</span>
                                </div>
                            </label>
                            
                            <label class="bet-option">
                                <input type="radio" name="bet_type" value="low">
                                <div class="bet-card">
                                    <span class="bet-name">📉 Low</span>
                                    <span class="bet-desc">Total 2-6</span>
                                    <span class="bet-payout">2x</span>
                                </div>
                            </label>
                            
                            <label class="bet-option">
                                <input type="radio" name="bet_type" value="seven">
                                <div class="bet-card">
                                    <span class="bet-name">7️⃣ Seven</span>
                                    <span class="bet-desc">Exactly 7</span>
                                    <span class="bet-payout">4x</span>
                                </div>
                            </label>
                            
                            <label class="bet-option">
                                <input type="radio" name="bet_type" value="doubles">
                                <div class="bet-card">
                                    <span class="bet-name">🎲 Doubles</span>
                                    <span class="bet-desc">Same numbers</span>
                                    <span class="bet-payout">5x</span>
                                </div>
                            </label>
                        </div>

                        <!-- Exact Total Bet -->
                        <div class="exact-bet">
                            <h4>Or bet on exact total:</h4>
                            <div class="exact-options">
                                <?php for ($i = 2; $i <= 12; $i++): ?>
                                    <?php
                                    $multiplier = ($i === 2 || $i === 12) ? 30 : 
                                                  (($i === 3 || $i === 11) ? 15 : 
                                                  (($i === 4 || $i === 10) ? 10 : 
                                                  (($i === 5 || $i === 9) ? 7 : 
                                                  (($i === 6 || $i === 8) ? 6 : 5))));
                                    ?>
                                    <label class="exact-option">
                                        <input type="radio" name="bet_type" value="exact" onclick="document.getElementById('bet_value').value='<?= $i ?>'">
                                        <span class="exact-number"><?= $i ?></span>
                                        <span class="exact-payout"><?= $multiplier ?>x</span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" id="bet_value" name="bet_value" value="">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg spin-btn">
                        🎲 ROLL THE DICE!
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script>
        function adjustBet(amount) {
            const betInput = document.getElementById('bet');
            let newValue = parseInt(betInput.value) + amount;
            const maxBet = <?= $user['balance'] ?>;
            
            if (newValue < 5) newValue = 5;
            if (newValue > maxBet) newValue = maxBet;
            
            betInput.value = newValue;
        }
    </script>
    <script src="../js/games.js"></script>
</body>
</html>
