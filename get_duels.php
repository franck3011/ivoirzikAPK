<?php
require_once __DIR__ . '/config.php';

// Connexion à la base de données
$pdo = new PDO('mysql:host=127.0.0.1;dbname=zikvote', 'root', '');  // Remplacer par vos informations de connexion

// Requête pour récupérer les duels en cours
$query_duel = $pdo->prepare("SELECT * FROM duel_vs WHERE duel_start <= NOW() AND duel_end >= NOW()");  
$query_duel->execute();
$duels = $query_duel->fetchAll(PDO::FETCH_ASSOC);

// Retourner les données en format JSON
echo json_encode($duels);
?>
