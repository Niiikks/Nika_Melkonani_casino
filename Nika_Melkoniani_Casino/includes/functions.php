<?php
require_once __DIR__ . '/../config/db.php';

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Get current user data
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Update user balance
function updateBalance($userId, $amount, $type, $description = '') {
    $db = getDB();
    
    // Update balance
    $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
    $stmt->execute([$amount, $userId]);
    
    // Record transaction
    $transType = $amount >= 0 ? ($type === 'win' ? 'win' : 'deposit') : 'bet';
    $stmt = $db->prepare("INSERT INTO transactions (user_id, type, amount, description) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $transType, abs($amount), $description]);
    
    // Update session balance
    $_SESSION['balance'] = getCurrentUser()['balance'];
    
    return true;
}

// Record game result
function recordGame($userId, $gameType, $betAmount, $result, $winAmount) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO game_history (user_id, game_type, bet_amount, result, win_amount) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$userId, $gameType, $betAmount, $result, $winAmount]);
}

// Format currency
function formatMoney($amount) {
    return number_format($amount, 2) . ' coins';
}

// Generate CSRF token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Flash messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
