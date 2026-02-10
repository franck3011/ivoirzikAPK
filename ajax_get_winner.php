<?php
require_once __DIR__.'/config.php';
$winner = $pdo->query("
    SELECT a.name, a.img_url, COUNT(v.id) as votes
    FROM artists a
    INNER JOIN competition_artists c ON a.id = c.artist_id
    LEFT JOIN votes_competition v ON v.artist_id = a.id
    GROUP BY a.id
    ORDER BY votes DESC, a.name ASC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($winner ?: []);
