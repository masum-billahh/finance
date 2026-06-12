<?php
// api/expenses.php
// GET    /api/expenses.php              → list all
// GET    /api/expenses.php?id=5         → single
// POST   /api/expenses.php              → add new
// DELETE /api/expenses.php?id=5         → delete

require_once 'config.php';
require_auth();

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

// ── GET ───────────────────────────────────
if ($method === 'GET') {
    if ($id) {
        $stmt = $pdo->prepare("
            SELECT e.*, c.name AS category, c.color
            FROM expenses e
            JOIN categories c ON e.category_id = c.id
            WHERE e.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) json_err('Not found', 404);
        json_out($row);
    }

    // List with optional filters
    $where = ['1=1'];
    $params = [];

    if (!empty($_GET['category_id'])) {
        $where[]  = 'e.category_id = ?';
        $params[] = (int)$_GET['category_id'];
    }
    if (!empty($_GET['from'])) {
        $where[]  = 'e.expense_date >= ?';
        $params[] = $_GET['from'];
    }
    if (!empty($_GET['to'])) {
        $where[]  = 'e.expense_date <= ?';
        $params[] = $_GET['to'];
    }
    if (!empty($_GET['type'])) {
        $where[]  = 'e.type = ?';
        $params[] = $_GET['type'];
    }

    $sql = "
        SELECT e.id, e.description, e.amount, e.type, e.expense_date,
               c.name AS category, c.color
        FROM expenses e
        JOIN categories c ON e.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY e.expense_date DESC
        LIMIT 200
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_out($stmt->fetchAll());
}

// ── POST (add) ────────────────────────────
if ($method === 'POST') {
    $b = json_decode(file_get_contents('php://input'), true);

    $desc    = trim($b['description']  ?? '');
    $amount  = (float)($b['amount']    ?? 0);
    $cat_id  = (int)($b['category_id'] ?? 0);
    $type    = in_array($b['type'] ?? '', ['debit','credit']) ? $b['type'] : 'debit';
    $date    = $b['expense_date'] ?? date('Y-m-d');

    if (!$desc || $amount <= 0 || !$cat_id) {
        json_err('description, amount, category_id are required');
    }

    $stmt = $pdo->prepare("
        INSERT INTO expenses (category_id, description, amount, type, expense_date)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$cat_id, $desc, $amount, $type, $date]);

    json_out(['ok' => true, 'id' => $pdo->lastInsertId()], 201);
}

// ── DELETE ────────────────────────────────
if ($method === 'DELETE' && $id) {
    $stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ?');
    $stmt->execute([$id]);
    json_out(['ok' => true]);
}

json_err('Method not allowed', 405);
