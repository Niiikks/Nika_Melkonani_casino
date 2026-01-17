<?php
require_once 'includes/functions.php';

$flash = getFlash();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Play & Win!</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">🎰 <?= SITE_NAME ?></a>
            <ul class="nav-links">
                <li><a href="index.php" class="active">Home</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="profile.php">Profile</a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/index.php">Admin</a></li>
                    <?php endif; ?>
                    <li class="balance-display">💰 <?= formatMoney($_SESSION['balance']) ?></li>
                    <li><a href="logout.php" class="btn btn-outline">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn btn-outline">Login</a></li>
                    <li><a href="register.php" class="btn btn-primary">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Welcome to <?= SITE_NAME ?></h1>
            <p>Experience the thrill of casino gaming with virtual coins!</p>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-primary btn-lg">
                    Get <?= STARTING_BALANCE ?> Free Coins!
                </a>
            <?php endif; ?>
        </div>
        <div class="hero-decoration">
            <span class="floating-emoji">🎲</span>
            <span class="floating-emoji">🃏</span>
            <span class="floating-emoji">💎</span>
            <span class="floating-emoji">🎰</span>
        </div>
    </section>

    <?php if ($flash): ?>
        <div class="container">
            <div class="alert alert-<?= $flash['type'] ?>">
                <p><?= $flash['message'] ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Games Section -->
    <section class="games-section">
        <div class="container">
            <h2 class="section-title">🎮 Choose Your Game</h2>
            <div class="games-grid">
                <!-- Slots -->
                <div class="game-card">
                    <div class="game-icon">🎰</div>
                    <h3>Slots</h3>
                    <p>Spin the reels and match symbols to win big!</p>
                    <div class="game-info">
                        <span class="min-bet">Min: 10 coins</span>
                        <span class="max-win">Max: 100x</span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <a href="games/slots.php" class="btn btn-primary">Play Now</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Login to Play</a>
                    <?php endif; ?>
                </div>

                <!-- Roulette -->
                <div class="game-card">
                    <div class="game-icon">🎡</div>
                    <h3>Roulette</h3>
                    <p>Place your bets and watch the wheel spin!</p>
                    <div class="game-info">
                        <span class="min-bet">Min: 5 coins</span>
                        <span class="max-win">35x</span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <a href="games/roulette.php" class="btn btn-primary">Play Now</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Login to Play</a>
                    <?php endif; ?>
                </div>

                <!-- Blackjack -->
                <div class="game-card">
                    <div class="game-icon">🃏</div>
                    <h3>Blackjack</h3>
                    <p>Beat the dealer and get as close to 21 as possible!</p>
                    <div class="game-info">
                        <span class="min-bet">Min: 10 coins</span>
                        <span class="max-win">3x</span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <a href="games/blackjack.php" class="btn btn-primary">Play Now</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Login to Play</a>
                    <?php endif; ?>
                </div>

                <!-- Dice -->
                <div class="game-card">
                    <div class="game-icon">🎲</div>
                    <h3>Dice</h3>
                    <p>Roll the dice and predict the outcome!</p>
                    <div class="game-info">
                        <span class="min-bet">Min: 5 coins</span>
                        <span class="max-win">6x</span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <a href="games/dice.php" class="btn btn-primary">Play Now</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Login to Play</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <h2 class="section-title">✨ Why Play With Us?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🎁</div>
                    <h3>Free Coins</h3>
                    <p>Start with <?= STARTING_BALANCE ?> free coins - no deposit required!</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3>Secure</h3>
                    <p>Your data is protected with industry-standard security.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3>Responsive</h3>
                    <p>Play on any device - desktop, tablet, or mobile!</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🏆</div>
                    <h3>Fair Games</h3>
                    <p>All games use random number generation for fair play.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <h3>🎰 <?= SITE_NAME ?></h3>
                    <p>Your favorite online casino experience!</p>
                </div>
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="profile.php">Profile</a></li>
                    </ul>
                </div>
                <div class="footer-games">
                    <h4>Games</h4>
                    <ul>
                        <li><a href="games/slots.php">Slots</a></li>
                        <li><a href="games/roulette.php">Roulette</a></li>
                        <li><a href="games/blackjack.php">Blackjack</a></li>
                        <li><a href="games/dice.php">Dice</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
                <p class="disclaimer">This is a demo project for educational purposes only. No real money involved.</p>
            </div>
        </div>
    </footer>

    <script src="js/games.js"></script>
</body>
</html>
