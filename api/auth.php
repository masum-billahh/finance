<?php
// api/auth.php
// POST /api/auth.php?action=login   { username, password }
// POST /api/auth.php?action=logout
// GET  /api/auth.php?action=check

require_once 'config.php';
session_start();

$action = $_GET['action'] ?? '';

// ── Login ─────────────────────────────────
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $username = trim($body['username'] ?? '');
    $password = $body['password'] ?? '';

    if (!$username || !$password) {
        json_err('Username and password required');
    }

    $stmt = db()->prepare('SELECT id, pass_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['pass_hash'])) {
        json_err('Invalid credentials', 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $username;
    $_SESSION['expires']  = time() + SESSION_TTL;

    json_out(['ok' => true, 'username' => $username]);
}

// ── Logout ────────────────────────────────
if ($action === 'logout') {
    session_destroy();
    json_out(['ok' => true]);
}

// ── Check session ─────────────────────────
if ($action === 'check') {
    if (!empty($_SESSION['user_id']) && ($_SESSION['expires'] ?? 0) > time()) {
        json_out(['ok' => true, 'username' => $_SESSION['username']]);
    }
    json_err('Not logged in', 401);
}

json_err('Unknown action');
