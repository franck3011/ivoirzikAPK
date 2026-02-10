<?php
require_once 'config.php';
session_start();
$id = intval($_POST['id']);
$type = 'musics';

if (!$id) {
    echo json_encode(['error' => 'ID manquant']);
    exit;
}

// Récupère l'artiste lié à la musique
$stmt = $pdo->prepare("SELECT artist_id FROM $type WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    echo json_encode(['error' => 'Musique inconnue']);
    exit;
}
$artist_id = $row['artist_id'];

// Incrémente downloads
$pdo->prepare("UPDATE $type SET downloads = downloads + 1 WHERE id = ?")->execute([$id]);

// Nouveau compteur musique
$stmt2 = $pdo->prepare("SELECT downloads FROM $type WHERE id = ?");
$stmt2->execute([$id]);
$music_dl = $stmt2->fetchColumn();

// Compteur total artiste
$stmt3 = $pdo->prepare("SELECT COALESCE(SUM(downloads),0) as total FROM $type WHERE artist_id = ?");
$stmt3->execute([$artist_id]);
$global_dl = $stmt3->fetchColumn();

header('Content-Type: application/json');
echo json_encode([
    'music_dl' => $music_dl,
    'global_dl' => $global_dl
]);
exit;
