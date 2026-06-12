<?php
// api/categories.php
// GET  /api/categories.php  → list all categories

require_once 'config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
    json_out($rows);
}

json_err('Method not allowed', 405);
