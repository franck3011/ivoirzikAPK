<?php
require_once 'config.php';

$artist_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Sécurité : id obligatoire
if (!$artist_id) {
    echo "Artiste introuvable.";
    exit;
}

// Récupérer l’artiste
$stmt = $pdo->prepare("SELECT * FROM artists WHERE id = ?");
$stmt->execute([$artist_id]);
$artist = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$artist) {
    echo "Artiste introuvable.";
    exit;
}

// Récupérer les musiques de l’artiste
$musics = $pdo->prepare("SELECT * FROM musics WHERE artist_id = ? AND status = 'active' ORDER BY id DESC");
$musics->execute([$artist_id]);
$musics = $musics->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <title><?= htmlspecialchars($artist['name']) ?> - Profil Artiste</title>
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <!-- Ajoute ton CSS ici -->
</head>
<body>
  <div class="container" style="max-width:800px; margin:32px auto;">
    <div class="card mb-4" style="background:#19191d; color:#fff;">
      <div class="card-body d-flex align-items-center">
        <img src="<?= htmlspecialchars($artist['img_url'] ?: 'uploads/default-avatar.png') ?>"
             alt="Photo Artiste"
             style="width:120px;height:120px;border-radius:50%;margin-right:32px;">
        <div>
          <h2><?= htmlspecialchars($artist['name']) ?></h2>
          <p><?= nl2br(htmlspecialchars($artist['bio'])) ?></p>
          <!-- Réseaux -->
          <?php if($artist['instagram']): ?>
            <a href="<?= htmlspecialchars($artist['instagram']) ?>" target="_blank">Instagram</a>
          <?php endif; ?>
          <!-- Ajoute les autres réseaux -->
        </div>
      </div>
    </div>
    <h3>Musiques de l'artiste</h3>
    <?php if (empty($musics)): ?>
      <div class="alert alert-info">Aucune musique pour cet artiste.</div>
    <?php else: ?>
      <ul class="list-group">
        <?php foreach ($musics as $music): ?>
          <li class="list-group-item">
            <?= htmlspecialchars($music['title']) ?>
            <!-- Lien de téléchargement/lecture, etc -->
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <a href="musique.php" class="btn btn-warning mt-4">← Retour à la musique</a>
  </div>
</body>
</html>
