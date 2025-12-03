<?php
require_once __DIR__.'/config.php';

// Vérification des paramètres POST
if (!isset($_POST['id']) || !is_numeric($_POST['id']) || ($_POST['type'] ?? '') !== 'musique') {
    http_response_code(400);
    exit('Paramètres manquants ou invalides');
}

$id = intval($_POST['id']);

// --------------- BLOQUEUR PAR IP ---------------
// Décommente la partie suivante pour activer le blocage par IP


$ip = $_SERVER['REMOTE_ADDR'];
// Crée une table pour enregistrer les likes si elle n'existe pas déjà
$pdo->exec("CREATE TABLE IF NOT EXISTS musics_likes_ip (
    music_id INT,
    ip VARCHAR(45),
    liked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (music_id, ip)
)");

// Vérifie si l'IP a déjà liké cette musique
$stmt = $pdo->prepare("SELECT 1 FROM musics_likes_ip WHERE music_id = ? AND ip = ?");
$stmt->execute([$id, $ip]);
if ($stmt->fetch()) {
    // L'utilisateur a déjà liké, on retourne juste le compteur sans augmenter
    $stmt2 = $pdo->prepare("SELECT likes FROM musics WHERE id = ?");
    $stmt2->execute([$id]);
    $row = $stmt2->fetch();
    echo $row ? $row['likes'] : 0;
    exit;
}

// Enregistre le like IP dans la table
$stmt = $pdo->prepare("INSERT INTO musics_likes_ip (music_id, ip) VALUES (?, ?)");
$stmt->execute([$id, $ip]);


// --------------- FIN BLOQUEUR PAR IP ---------------

// Incrémente le compteur de likes
$stmt = $pdo->prepare("UPDATE musics SET likes = likes + 1 WHERE id = ?");
$stmt->execute([$id]);

// Récupère le nouveau nombre de likes
$stmt = $pdo->prepare("SELECT likes FROM musics WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

echo $row ? $row['likes'] : 0;
