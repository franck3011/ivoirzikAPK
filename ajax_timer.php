<?php
require_once __DIR__.'/config.php';
$timer = $pdo->query("SELECT start_time, end_time FROM competition_config LIMIT 1")->fetch(PDO::FETCH_ASSOC);
header('Content-Type: application/json');
echo json_encode($timer);
