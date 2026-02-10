<?php
require_once __DIR__.'/config.php';

$counts = [];
$q = $pdo->query("SELECT id, likes, downloads, play_count FROM musics"); // Ajoute play_count ici
while($r = $q->fetch(PDO::FETCH_ASSOC)) {
    $mid = $r['id'];
    $counts[$mid] = [
        'likes'      => intval($r['likes']),
        'downloads'  => intval($r['downloads']),
        'play_count' => intval($r['play_count']) // Ajouté ici
    ];
}

// Commentaires par musique
$qc = $pdo->query("SELECT music_id, COUNT(*) as nb FROM comments WHERE parent_id IS NULL GROUP BY music_id");
while($r = $qc->fetch(PDO::FETCH_ASSOC)) {
    $mid = $r['music_id'];
    if (!isset($counts[$mid])) $counts[$mid] = ['likes'=>0, 'downloads'=>0, 'play_count'=>0];
    $counts[$mid]['comments'] = intval($r['nb']);
}

echo json_encode($counts);
