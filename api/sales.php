<?php
// api/sales.php
// GET    /api/sales.php        → list
// POST   /api/sales.php        → add
// DELETE /api/sales.php?id=5   → delete

require_once 'config.php';
require_auth();

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

// ── GET ───────────────────────────────────
if ($method === 'GET') {
    $where  = ['1=1'];
    $params = [];

    if (!empty($_GET['status'])) {
        $where[]  = 'status = ?';
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['from'])) {
        $where[]  = 'sale_date >= ?';
        $params[] = $_GET['from'];
    }
    if (!empty($_GET['to'])) {
        $where[]  = 'sale_date <= ?';
        $params[] = $_GET['to'];
    }

    $stmt = $pdo->prepare("
        SELECT * FROM sales
        WHERE " . implode(' AND ', $where) . "
        ORDER BY sale_date DESC
        LIMIT 200
    ");
    $stmt->execute($params);
    json_out($stmt->fetchAll());
}

// ── POST (add) ────────────────────────────
if ($method === 'POST') {
    $b = json_decode(file_get_contents('php://input'), true);

    $desc   = trim($b['description'] ?? '');
    $amount = (float)($b['amount']   ?? 0);
    $date   = $b['sale_date']        ?? date('Y-m-d');
    $status = in_array($b['status'] ?? '', ['completed','pending','refunded'])
                ? $b['status'] : 'completed';

    if (!$desc || $amount <= 0) {
        json_err('description and amount are required');
    }

    $stmt = $pdo->prepare("
        INSERT INTO sales (description, amount, sale_date, status)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$desc, $amount, $date, $status]);

    json_out(['ok' => true, 'id' => $pdo->lastInsertId()], 201);
}

// ── DELETE ────────────────────────────────
if ($method === 'DELETE' && $id) {
    $stmt = $pdo->prepare('DELETE FROM sales WHERE id = ?');
    $stmt->execute([$id]);
    json_out(['ok' => true]);
}

json_err('Method not allowed', 405);
