<?php
require_once __DIR__.'/config.php';
$q = trim($_GET['q'] ?? '');
$out = [];
if (strlen($q) >= 2) {
    $stmt = $pdo->prepare("SELECT id, name, img_url FROM artists WHERE name LIKE ? ORDER BY name ASC LIMIT 20");
    $stmt->execute(['%' . $q . '%']);
    $out = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
header('Content-Type: application/json');
echo json_encode($out);
