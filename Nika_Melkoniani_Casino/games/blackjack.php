<?php
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getCurrentUser();
$message = '';
$messageType = '';

// Card deck
$suits = ['♠', '♥', '♦', '♣'];
$values = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];

// Start or continue game from session
if (!isset($_SESSION['blackjack'])) {
    $_SESSION['blackjack'] = null;
}

$game = $_SESSION['blackjack'];

// Calculate hand value
function calculateHand($hand) {
    $value = 0;
    $aces = 0;
    
    foreach ($hand as $card) {
        $cardValue = $card['value'];
        if (in_array($cardValue, ['J', 'Q', 'K'])) {
            $value += 10;
        } elseif ($cardValue === 'A') {
            $value += 11;
            $aces++;
        } else {
            $value += (int)$cardValue;
        }
    }
    
    // Adjust for aces
    while ($value > 21 && $aces > 0) {
        $value -= 10;
        $aces--;
    }
    
    return $value;
}

// Draw a card
function drawCard() {
    global $suits, $values;
    return [
        'suit' => $suits[array_rand($suits)],
        'value' => $values[array_rand($values)]
    ];
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'deal':
            $bet = (int)$_POST['bet'];
            
            if ($bet < 10) {
                $message = "Minimum bet is 10 coins!";
                $messageType = 'error';
            } elseif ($bet > $user['balance']) {
                $message = "Insufficient balance!";
                $messageType = 'error';
            } else {
                // Start new game
                $game = [
                    'bet' => $bet,
                    'player_hand' => [drawCard(), drawCard()],
                    'dealer_hand' => [drawCard(), drawCard()],
                    'status' => 'playing'
                ];
                
                // Check for blackjack
                $playerValue = calculateHand($game['player_hand']);
                if ($playerValue === 21) {
                    $game['status'] = 'blackjack';
                    $winAmount = $bet * 2.5;
                    updateBalance($_SESSION['user_id'], $winAmount - $bet, 'win', "Blackjack! Natural 21");
                    recordGame($_SESSION['user_id'], 'blackjack', $bet, "Blackjack!", $winAmount);
                    $message = "🎉 BLACKJACK! You won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                    $user = getCurrentUser();
                    $_SESSION['balance'] = $user['balance'];
                }
                
                $_SESSION['blackjack'] = $game;
            }
            break;
            
        case 'hit':
            if ($game && $game['status'] === 'playing') {
                $game['player_hand'][] = drawCard();
                $playerValue = calculateHand($game['player_hand']);
                
                if ($playerValue > 21) {
                    $game['status'] = 'bust';
                    updateBalance($_SESSION['user_id'], -$game['bet'], 'bet', "Blackjack: Bust");
                    recordGame($_SESSION['user_id'], 'blackjack', $game['bet'], "Bust ($playerValue)", 0);
                    $message = "💥 Bust! You went over 21.";
                    $messageType = 'error';
                    $user = getCurrentUser();
                    $_SESSION['balance'] = $user['balance'];
                } elseif ($playerValue === 21) {
                    // Auto stand on 21
                    $_POST['action'] = 'stand';
                }
                
                $_SESSION['blackjack'] = $game;
            }
            break;
            
        case 'stand':
            if ($game && $game['status'] === 'playing') {
                // Dealer draws
                while (calculateHand($game['dealer_hand']) < 17) {
                    $game['dealer_hand'][] = drawCard();
                }
                
                $playerValue = calculateHand($game['player_hand']);
                $dealerValue = calculateHand($game['dealer_hand']);
                
                $winAmount = 0;
                
                if ($dealerValue > 21) {
                    $game['status'] = 'dealer_bust';
                    $winAmount = $game['bet'] * 2;
                    $resultText = "Dealer Bust! You: $playerValue, Dealer: $dealerValue";
                    $message = "🎉 Dealer busts! You won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                } elseif ($playerValue > $dealerValue) {
                    $game['status'] = 'win';
                    $winAmount = $game['bet'] * 2;
                    $resultText = "Win! You: $playerValue, Dealer: $dealerValue";
                    $message = "🎉 You win! You won " . formatMoney($winAmount) . "!";
                    $messageType = 'success';
                } elseif ($playerValue < $dealerValue) {
                    $game['status'] = 'lose';
                    $resultText = "Lose! You: $playerValue, Dealer: $dealerValue";
                    $message = "😢 Dealer wins with $dealerValue!";
                    $messageType = 'error';
                } else {
                    $game['status'] = 'push';
                    $winAmount = $game['bet']; // Return bet
                    $resultText = "Push! Both: $playerValue";
                    $message = "🤝 Push! Bet returned.";
                    $messageType = 'info';
                }
                
                $netChange = $winAmount - $game['bet'];
                updateBalance($_SESSION['user_id'], $netChange, $winAmount > $game['bet'] ? 'win' : 'bet', "Blackjack: $resultText");
                recordGame($_SESSION['user_id'], 'blackjack', $game['bet'], $resultText, $winAmount);
                $user = getCurrentUser();
                $_SESSION['balance'] = $user['balance'];
                
                $_SESSION['blackjack'] = $game;
            }
            break;
            
        case 'double':
            if ($game && $game['status'] === 'playing' && count($game['player_hand']) === 2) {
                if ($game['bet'] * 2 > $user['balance'] + $game['bet']) {
                    $message = "Insufficient balance to double!";
                    $messageType = 'error';
                } else {
                    $game['bet'] *= 2;
                    $game['player_hand'][] = drawCard();
                    $_SESSION['blackjack'] = $game;
                    
                    $playerValue = calculateHand($game['player_hand']);
                    
                    if ($playerValue > 21) {
                        $game['status'] = 'bust';
                        updateBalance($_SESSION['user_id'], -$game['bet'], 'bet', "Blackjack: Double Bust");
                        recordGame($_SESSION['user_id'], 'blackjack', $game['bet'], "Double Bust ($playerValue)", 0);
                        $message = "💥 Bust! You went over 21.";
                        $messageType = 'error';
                        $_SESSION['blackjack'] = $game;
                    } else {
                        // Force stand after double
                        $_POST['action'] = 'stand';
                    }
                    
                    $user = getCurrentUser();
                    $_SESSION['balance'] = $user['balance'];
                }
            }
            break;
            
        case 'new':
            $_SESSION['blackjack'] = null;
            $game = null;
            break;
    }
    
    // Handle forced stand after double
    if (isset($_POST['action']) && $_POST['action'] === 'stand' && $game && $game['status'] === 'playing') {
        // Reprocess stand
        while (calculateHand($game['dealer_hand']) < 17) {
            $game['dealer_hand'][] = drawCard();
        }
        
        $playerValue = calculateHand($game['player_hand']);
        $dealerValue = calculateHand($game['dealer_hand']);
        
        $winAmount = 0;
        
        if ($dealerValue > 21) {
            $game['status'] = 'dealer_bust';
            $winAmount = $game['bet'] * 2;
            $resultText = "Dealer Bust! You: $playerValue, Dealer: $dealerValue";
            $message = "🎉 Dealer busts! You won " . formatMoney($winAmount) . "!";
            $messageType = 'success';
        } elseif ($playerValue > $dealerValue) {
            $game['status'] = 'win';
            $winAmount = $game['bet'] * 2;
            $resultText = "Win! You: $playerValue, Dealer: $dealerValue";
            $message = "🎉 You win! You won " . formatMoney($winAmount) . "!";
            $messageType = 'success';
        } elseif ($playerValue < $dealerValue) {
            $game['status'] = 'lose';
            $resultText = "Lose! You: $playerValue, Dealer: $dealerValue";
            $message = "😢 Dealer wins with $dealerValue!";
            $messageType = 'error';
        } else {
            $game['status'] = 'push';
            $winAmount = $game['bet'];
            $resultText = "Push! Both: $playerValue";
            $message = "🤝 Push! Bet returned.";
            $messageType = 'info';
        }
        
        $netChange = $winAmount - $game['bet'];
        updateBalance($_SESSION['user_id'], $netChange, $winAmount > $game['bet'] ? 'win' : 'bet', "Blackjack: $resultText");
        recordGame($_SESSION['user_id'], 'blackjack', $game['bet'], $resultText, $winAmount);
        $user = getCurrentUser();
        $_SESSION['balance'] = $user['balance'];
        
        $_SESSION['blackjack'] = $game;
    }
}

$game = $_SESSION['blackjack'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blackjack - <?= SITE_NAME ?></title>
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
            <div class="game-container blackjack-game">
                <h1>🃏 Blackjack</h1>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>">
                        <p><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($game): ?>
                    <!-- Game in progress -->
                    <div class="blackjack-table">
                        <!-- Dealer's Hand -->
                        <div class="hand dealer-hand">
                            <h3>Dealer's Hand 
                                <?php if ($game['status'] !== 'playing'): ?>
                                    (<?= calculateHand($game['dealer_hand']) ?>)
                                <?php endif; ?>
                            </h3>
                            <div class="cards">
                                <?php foreach ($game['dealer_hand'] as $i => $card): ?>
                                    <?php if ($i === 1 && $game['status'] === 'playing'): ?>
                                        <div class="card card-back">?</div>
                                    <?php else: ?>
                                        <div class="card <?= in_array($card['suit'], ['♥', '♦']) ? 'red' : 'black' ?>">
                                            <span class="card-value"><?= $card['value'] ?></span>
                                            <span class="card-suit"><?= $card['suit'] ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Player's Hand -->
                        <div class="hand player-hand">
                            <h3>Your Hand (<?= calculateHand($game['player_hand']) ?>)</h3>
                            <div class="cards">
                                <?php foreach ($game['player_hand'] as $card): ?>
                                    <div class="card <?= in_array($card['suit'], ['♥', '♦']) ? 'red' : 'black' ?>">
                                        <span class="card-value"><?= $card['value'] ?></span>
                                        <span class="card-suit"><?= $card['suit'] ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Game Controls -->
                        <div class="game-controls">
                            <p class="current-bet">Current Bet: <?= formatMoney($game['bet']) ?></p>
                            
                            <?php if ($game['status'] === 'playing'): ?>
                                <div class="action-buttons">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="hit">
                                        <button type="submit" class="btn btn-primary">Hit</button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="stand">
                                        <button type="submit" class="btn btn-secondary">Stand</button>
                                    </form>
                                    <?php if (count($game['player_hand']) === 2): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="double">
                                            <button type="submit" class="btn btn-warning">Double Down</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="new">
                                    <button type="submit" class="btn btn-primary btn-lg">New Game</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Start new game -->
                    <div class="new-game-form">
                        <form method="POST" class="game-controls">
                            <input type="hidden" name="action" value="deal">
                            <div class="bet-controls">
                                <label for="bet">Bet Amount:</label>
                                <div class="bet-input-group">
                                    <button type="button" onclick="adjustBet(-10)">-</button>
                                    <input type="number" id="bet" name="bet" value="10" min="10" max="<?= $user['balance'] ?>">
                                    <button type="button" onclick="adjustBet(10)">+</button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg">
                                🃏 DEAL CARDS
                            </button>
                        </form>
                    </div>

                    <!-- Rules -->
                    <div class="game-rules">
                        <h3>📋 How to Play</h3>
                        <ul>
                            <li>Get as close to 21 as possible without going over</li>
                            <li>Face cards (J, Q, K) = 10, Ace = 1 or 11</li>
                            <li><strong>Hit:</strong> Take another card</li>
                            <li><strong>Stand:</strong> Keep your current hand</li>
                            <li><strong>Double Down:</strong> Double your bet, take one card, then stand</li>
                            <li>Blackjack (21 with first 2 cards) pays 2.5x</li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function adjustBet(amount) {
            const betInput = document.getElementById('bet');
            if (!betInput) return;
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
