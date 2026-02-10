<?php
require_once __DIR__.'/config.php';

// Récupérer les données POST
$start_compet = $_POST['start_compet'] ?? '';
$end_compet   = $_POST['end_compet'] ?? '';
$artists_ids  = $_POST['artists_ids'] ?? '';

// Convertir en format MySQL
$start_mysql = date('Y-m-d H:i:s', strtotime($start_compet));
$end_mysql   = date('Y-m-d H:i:s', strtotime($end_compet));

// Mettre à jour les dates
$pdo->exec("DELETE FROM competition_config");
$stmt = $pdo->prepare("INSERT INTO competition_config (start_time, end_time) VALUES (?, ?)");
$stmt->execute([$start_mysql, $end_mysql]);

// Mettre à jour les artistes
$pdo->exec("DELETE FROM competition_artists");
if (!empty($artists_ids)) {
    $ids = explode(',', $artists_ids);
    $stmt = $pdo->prepare("INSERT INTO competition_artists (artist_id) VALUES (?)");
    foreach ($ids as $id) {
        $stmt->execute([$id]);
    }
}

echo "OK";