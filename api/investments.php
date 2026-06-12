<?php
// api/investments.php
// GET    /api/investments.php          → all partners + their contributions
// POST   /api/investments.php          → add contribution { partner_id, amount, note, contributed_at }
// DELETE /api/investments.php?id=5     → delete a contribution

require_once 'config.php';
require_auth();

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    $partners = $pdo->query("
        SELECT p.id, p.name, p.color,
               COALESCE(SUM(i.amount), 0) AS total_invested
        FROM partners p
        LEFT JOIN investments i ON i.partner_id = p.id
        GROUP BY p.id, p.name, p.color
        ORDER BY total_invested DESC
    ")->fetchAll();

    $contributions = $pdo->query("
        SELECT i.id, i.amount, i.note, i.contributed_at,
               p.name AS partner_name, p.color
        FROM investments i
        JOIN partners p ON p.id = i.partner_id
        ORDER BY i.contributed_at DESC
    ")->fetchAll();

    json_out(['partners' => $partners, 'contributions' => $contributions]);
}

if ($method === 'POST') {
    $b          = json_decode(file_get_contents('php://input'), true);
    $partner_id = (int)($b['partner_id'] ?? 0);
    $amount     = (float)($b['amount']   ?? 0);
    $note       = trim($b['note']        ?? '');
    $date       = $b['contributed_at']   ?? date('Y-m-d');

    if (!$partner_id || $amount <= 0) {
        json_err('partner_id and amount required');
    }

    $stmt = $pdo->prepare("
        INSERT INTO investments (partner_id, amount, note, contributed_at)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$partner_id, $amount, $note, $date]);
    json_out(['ok' => true, 'id' => $pdo->lastInsertId()], 201);
}

if ($method === 'DELETE' && $id) {
    $stmt = $pdo->prepare('DELETE FROM investments WHERE id = ?');
    $stmt->execute([$id]);
    json_out(['ok' => true]);
}

json_err('Method not allowed', 405);
