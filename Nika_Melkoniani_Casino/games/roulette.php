<?php
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getCurrentUser();
$message = '';
$messageType = '';
$spinResult = null;

// Roulette numbers and their colors
$redNumbers = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];
$blackNumbers = [2, 4, 6, 8, 10, 11, 13, 15, 17, 20, 22, 24, 26, 28, 29, 31, 33, 35];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bet'])) {
    $bet = (int)$_POST['bet'];
    $betType = $_POST['bet_type'];
    $betValue = $_POST['bet_value'] ?? '';
    
    if ($bet < 5) {
        $message = "Minimum bet is 5 coins!";
        $messageType = 'error';
    } elseif ($bet > $user['balance']) {
        $message = "Insufficient balance!";
        $messageType = 'error';
    } else {
        // Spin the wheel
        $spinResult = mt_rand(0, 36);
        $isRed = in_array($spinResult, $redNumbers);
        $isBlack = in_array($spinResult, $blackNumbers);
        $isEven = $spinResult != 0 && $spinResult % 2 === 0;
        $isOdd = $spinResult % 2 === 1;
        $isLow = $spinResult >= 1 && $spinResult <= 18;
        $isHigh = $spinResult >= 19 && $spinResult <= 36;
        
        $winAmount = 0;
        $resultText = "Ball landed on $spinResult";
        
        // Check win based on bet type
        switch ($betType) {
            case 'number':
                if ((int)$betValue === $spinResult) {
                    $winAmount = $bet * 35;
                    $message = "🎉 JACKPOT! Number $spinResult! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: Number $betValue)";
                break;
                
            case 'red':
                if ($isRed) {
                    $winAmount = $bet * 2;
                    $message = "🔴 Red wins! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: Red)";
                break;
                
            case 'black':
                if ($isBlack) {
                    $winAmount = $bet * 2;
                    $message = "⚫ Black wins! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: Black)";
                break;
                
            case 'even':
                if ($isEven) {
                    $winAmount = $bet * 2;
                    $message = "✨ Even wins! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: Even)";
                break;
                
            case 'odd':
                if ($isOdd) {
                    $winAmount = $bet * 2;
                    $message = "✨ Odd wins! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: Odd)";
                break;
                
            case 'low':
                if ($isLow) {
                    $winAmount = $bet * 2;
                    $message = "📉 Low (1-18) wins! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: 1-18)";
                break;
                
            case 'high':
                if ($isHigh) {
                    $winAmount = $bet * 2;
                    $message = "📈 High (19-36) wins! You won " . formatMoney($winAmount) . "!";
                }
                $resultText .= " (Bet: 19-36)";
                break;
        }
        
        if ($winAmount === 0) {
            $message = "😢 No win this time. Ball landed on $spinResult.";
            $messageType = 'error';
        } else {
            $messageType = 'success';
        }
        
        // Update balance
        $netChange = $winAmount - $bet;
        updateBalance($_SESSION['user_id'], $netChange, $winAmount > 0 ? 'win' : 'bet', "Roulette: $resultText");
        recordGame($_SESSION['user_id'], 'roulette', $bet, $resultText, $winAmount);
        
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
    <title>Roulette - <?= SITE_NAME ?></title>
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
            <div class="game-container roulette-game">
                <h1>🎡 Roulette</h1>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>">
                        <p><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <!-- Result Display -->
                <?php if ($spinResult !== null): ?>
                    <div class="roulette-result">
                        <div class="result-number <?= in_array($spinResult, $redNumbers) ? 'red' : (in_array($spinResult, $blackNumbers) ? 'black' : 'green') ?>">
                            <?= $spinResult ?>
                        </div>
                    </div>
                <?php endif; ?>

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
                    <div class="roulette-bets">
                        <h3>Choose Your Bet</h3>
                        
                        <!-- Number Bet -->
                        <div class="bet-section">
                            <h4>Straight Up (35x)</h4>
                            <div class="number-grid">
                                <label class="number-bet green">
                                    <input type="radio" name="bet_type" value="number" required>
                                    <input type="hidden" name="bet_value" value="0">
                                    <span onclick="setBetValue(0)">0</span>
                                </label>
                                <?php for ($i = 1; $i <= 36; $i++): ?>
                                    <label class="number-bet <?= in_array($i, $redNumbers) ? 'red' : 'black' ?>">
                                        <input type="radio" name="bet_type" value="number">
                                        <span onclick="setBetValue(<?= $i ?>)"><?= $i ?></span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" id="bet_value" name="bet_value" value="">
                        </div>

                        <!-- Outside Bets -->
                        <div class="bet-section">
                            <h4>Outside Bets (2x)</h4>
                            <div class="outside-bets">
                                <label class="outside-bet red-bet">
                                    <input type="radio" name="bet_type" value="red" required>
                                    <span>🔴 Red</span>
                                </label>
                                <label class="outside-bet black-bet">
                                    <input type="radio" name="bet_type" value="black">
                                    <span>⚫ Black</span>
                                </label>
                                <label class="outside-bet">
                                    <input type="radio" name="bet_type" value="even">
                                    <span>Even</span>
                                </label>
                                <label class="outside-bet">
                                    <input type="radio" name="bet_type" value="odd">
                                    <span>Odd</span>
                                </label>
                                <label class="outside-bet">
                                    <input type="radio" name="bet_type" value="low">
                                    <span>1-18</span>
                                </label>
                                <label class="outside-bet">
                                    <input type="radio" name="bet_type" value="high">
                                    <span>19-36</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg spin-btn">
                        🎡 SPIN THE WHEEL!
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
        
        function setBetValue(value) {
            document.getElementById('bet_value').value = value;
            document.querySelector('input[name="bet_type"][value="number"]').checked = true;
        }
    </script>
    <script src="../js/games.js"></script>
</body>
</html>
