<?php
// api/summary.php
// GET /api/summary.php  → KPI totals + monthly breakdown

require_once 'config.php';
require_auth();

$pdo = db();

// ── KPI totals ────────────────────────────
$summary = $pdo->query('SELECT * FROM v_summary')->fetch();

// ── Monthly expenses (last 12 months) ─────
$monthly = $pdo->query("
    SELECT
        DATE_FORMAT(expense_date, '%b') AS month,
        MONTH(expense_date)             AS month_num,
        YEAR(expense_date)              AS year,
        SUM(CASE WHEN type='debit'  THEN amount ELSE 0 END) AS expenses,
        SUM(CASE WHEN type='credit' THEN amount ELSE 0 END) AS credits
    FROM expenses
    WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY year, month_num, month
    ORDER BY year, month_num
")->fetchAll();

// ── Expense by category ───────────────────
$by_cat = $pdo->query("
    SELECT c.name, c.color, SUM(e.amount) AS total
    FROM expenses e
    JOIN categories c ON e.category_id = c.id
    WHERE e.type = 'debit'
    GROUP BY c.id, c.name, c.color
    ORDER BY total DESC
")->fetchAll();

// ── Partner contributions ─────────────────
$partners = $pdo->query("
    SELECT p.id, p.name, p.color,
           COALESCE(SUM(i.amount), 0) AS total_invested
    FROM partners p
    LEFT JOIN investments i ON i.partner_id = p.id
    GROUP BY p.id, p.name, p.color
    ORDER BY total_invested DESC
")->fetchAll();

json_out([
    'summary'  => $summary,
    'monthly'  => $monthly,
    'by_cat'   => $by_cat,
    'partners' => $partners,
]);
