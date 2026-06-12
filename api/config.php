<?php
// ─────────────────────────────────────────
//  config.php  — edit DB credentials here
// ─────────────────────────────────────────

define('DB_HOST', 'localhost');
define('DB_NAME', 'azurabd_finance');
define('DB_USER', 'azurabd_finance');      
define('DB_PASS', 'Ie,As3_sm.o+[8TS');  

// Session lifetime (seconds)
define('SESSION_TTL', 3600 * 8); // 8 hours

// ── DB connection (singleton) ─────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['error' => 'DB connection failed']));
    }
    return $pdo;
}

// ── JSON helpers ──────────────────────────
function json_out(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function json_err(string $msg, int $code = 400): never {
    json_out(['error' => $msg], $code);
}

// ── CORS + JSON headers ───────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');        // tighten in production
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// ── Auth check helper ─────────────────────
function require_auth(): void {
    session_start();
    if (empty($_SESSION['user_id'])) {
        json_err('Unauthorized', 401);
    }
}
