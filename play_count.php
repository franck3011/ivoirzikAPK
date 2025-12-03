<?php
require_once __DIR__.'/config.php';

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($id) {
    $pdo->prepare("UPDATE musics SET play_count = play_count + 1 WHERE id = ?")->execute([$id]);
    // Optionnel, retourne le nouveau total pour maj l’interface
    $q = $pdo->prepare("SELECT play_count FROM musics WHERE id = ?");
    $q->execute([$id]);
    $row = $q->fetch();
    echo isset($row['play_count']) ? $row['play_count'] : 0;
}
