<?php
// upload_music.php
session_start();
require_once 'config.php';
// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['artist_id'])) {
  die("Vous devez être connecté pour uploader une musique.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = $_POST['title'];
    $genre = $_POST['genre'];
    $desc  = $_POST['description'];
    $artist_id = $_SESSION['artist_id'];

    // GESTION UPLOAD
    $target_dir = "uploads/musics/";
    $target_file = $target_dir . basename($_FILES["file"]["name"]);
    move_uploaded_file($_FILES["file"]["tmp_name"], $target_file);

    // Cover image
    $cover_path = "";
    if ($_FILES['cover']['tmp_name']) {
        $cover_path = "uploads/covers/" . basename($_FILES["cover"]["name"]);
        move_uploaded_file($_FILES["cover"]["tmp_name"], $cover_path);
    }

    // Sauver en base
    $stmt = $pdo->prepare("INSERT INTO musics (artist_id, title, cover, file, genre, description, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$artist_id, $titre, $cover_path, $target_file, $genre, $desc]);

    echo "Votre musique a été soumise pour validation.";
}


$artist_id = $_SESSION['artist_id']; // L'ID de l'artiste actuellement connecté (via la session)
$stmt = $pdo->prepare("INSERT INTO musics (artist_id, title, cover, file, genre, description, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
$stmt->execute([$artist_id, $titre, $cover_path, $target_file, $genre, $desc]);

?>
<!-- Formulaire d'upload -->
<form method="post" enctype="multipart/form-data">
  Titre : <input type="text" name="title" required><br>
  Fichier musique : <input type="file" name="file" accept=".mp3,.wav" required><br>
  Cover : <input type="file" name="cover" accept="image/*"><br>
  Genre : <input type="text" name="genre" required><br>
  Description : <textarea name="description"></textarea><br>
  <button type="submit">Uploader</button>
</form>

