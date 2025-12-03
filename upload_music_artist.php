<?php
require_once __DIR__.'/config.php';
session_start();
if (empty($_SESSION['artist_id'])) {
    header('Location: login_artist.php');
    exit;
}

$artist_id = $_SESSION['artist_id'];
$msg = $err = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $genre = trim($_POST['genre']);
    $description = trim($_POST['description'] ?? '');
    $status = 'pending';

    // Création dossiers si besoin
    $coversDir = __DIR__ . '/uploads/covers/';
    $musicsDir = __DIR__ . '/uploads/musics/';
    if (!is_dir($coversDir)) mkdir($coversDir, 0777, true);
    if (!is_dir($musicsDir)) mkdir($musicsDir, 0777, true);

    // Cover upload
    $coverFilePath = null;
    if (!empty($_FILES['cover']['name'])) {
        $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
        $coverFilePath = 'uploads/covers/'.uniqid('cov_').'.'.$ext;
        $coverTarget = __DIR__ . '/' . $coverFilePath;
        if (!move_uploaded_file($_FILES['cover']['tmp_name'], $coverTarget)) {
            $err = "Erreur lors de l'upload de la cover.";
        }
    }

    // Audio upload
    $audioFilePath = null;
    if (!empty($_FILES['file']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $audioFilePath = 'uploads/musics/'.uniqid('msc_').'.'.$ext;
        $audioTarget = __DIR__ . '/' . $audioFilePath;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $audioTarget)) {
            $err = "Erreur lors de l'upload du fichier audio.";
        }
    }

    // Validation et enregistrement
    if (!$err && $title && $genre && $audioFilePath) {
        $stmt = $pdo->prepare("INSERT INTO musics (artist_id, title, genre, description, cover, file, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$artist_id, $title, $genre, $description, $coverFilePath, $audioFilePath, $status]);
        $msg = "Votre musique a été envoyée pour validation.";
    } elseif (!$err) {
        $err = "Veuillez remplir tous les champs requis.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une nouvelle musique | Espace Artiste</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <style>
        body { background: #191b1e; }
        .form-upload-music { background: #232528; border-radius: 18px; box-shadow: 0 3px 24px #0004; padding: 36px 30px; color: #fff;}
        .form-upload-music .form-label { color: #25c56e; font-weight: 500;}
        .btn-success { background: linear-gradient(93deg, #25c56e 0%, #1db954 100%); border: none;}
        .btn-success:hover { background: linear-gradient(93deg, #1db954 10%, #25c56e 90%); color: #fff;}
    </style>
</head>
<body>
    <div class="container py-5">
        <?php if ($msg): ?>
            <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
        <?php elseif ($err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="form-upload-music mx-auto" style="max-width:900px;">
            <h2 class="mb-4 text-center fw-bold">Ajouter une nouvelle musique</h2>
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="mb-3">
                        <label for="title" class="form-label">Titre <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="genre" class="form-label">Genre <span class="text-danger">*</span></label>
                        <select name="genre" id="genre" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <option>Afrobeat</option>
                            <option>Afropop</option>
                            <option>Amapiano</option>
                            <option>Ambiance</option>
                            <option>Chill</option>
                            <option>Classique</option>
                            <option>Coupé-décalé</option>
                            <option>Dancehall</option>
                            <option>Electro</option>
                            <option>Funk</option>
                            <option>Gospel</option>
                            <option>House</option>
                            <option>Instrumental</option>
                            <option>Jazz</option>
                            <option>Makossa</option>
                            <option>Mapouka</option>
                            <option>Naija</option>
                            <option>Ndombolo</option>
                            <option>Pop</option>
                            <option>Rap</option>
                            <option>ragga dancehall</option>
                            <option>Reggae</option>
                            <option>Reggaeton</option>
                            <option>Rock</option>
                            <option>Rumba</option>
                            <option>R&B</option>
                            <option>Salsa</option>
                            <option>Soul</option>
                            <option>Slow</option>
                            <option>Traditional</option>
                            <option>Trap</option>
                            <option>Trap ivoirien</option>
                            <option>Zouglou</option>
                            <option>Autre</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="desc" class="form-label">Description</label>
                        <textarea name="description" id="desc" class="form-control" rows="4"></textarea>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="mb-3">
                        <label class="form-label" for="cover">Cover (jpg/png/gif)</label>
                        <input type="file" name="cover" id="cover" accept="image/*" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="file">Fichier audio (mp3)</label>
                        <input type="file" name="file" id="file" accept="audio/mp3" class="form-control" required>
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-success btn-lg fw-bold">
                            <i class="fa fa-upload me-2"></i>Envoyer pour validation
                        </button>
                        <a href="espace_artiste.php" class="btn btn-link text-warning fw-bold">Retour espace artiste</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</body>
</html>
