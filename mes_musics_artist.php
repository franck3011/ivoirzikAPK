<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

if (!isset($_SESSION['artist_id'])) {
    header('Location: login_artist.php');
    exit;
}

// Récupère toutes les musiques de l'artiste, tous statuts confondus
$stmt = $pdo->prepare("SELECT * FROM musics WHERE artist_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['artist_id']]);
$musics = $stmt->fetchAll();


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes musiques | Espace Artiste</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #191b1e; }
        .dashboard-container { margin-left:240px; }
        @media (max-width:900px){.dashboard-container{margin-left:64px !important;}}
        @media (max-width:576px){.dashboard-container{margin-left:0 !important; margin-top:62px;}}
        .table thead th { color: #25c56e; }
        .badge { font-size: 1.01em; padding: .6em .95em; }
        .btn-outline-warning { border-width: 2px; }
        .table td, .table th { vertical-align: middle; }
        .music-cover-sm { width:50px;height:50px;object-fit:cover;border-radius:7px; }

        @media (max-width: 1350px),
       (max-width: 1080px),
       (max-width: 991.98px),
       (max-width: 933px),
       (max-width: 890px),
       (max-width: 768px),
       (max-width: 667px),
       (max-width: 576px) {
    .dashboard-container {
        padding-left: 64px !important; /* largeur menu mobile */
        box-sizing: border-box;
        width: 100vw;
    }
    .container.py-5 {
        margin-left: auto !important;
        margin-right: auto !important;
        max-width: 98vw;
        width: 100%;
        min-width: 0;
        padding-left: 0.7rem !important;
        padding-right: 0.7rem !important;
    }
}
@media (max-width: 576px) {
    .dashboard-container {
        padding-left: 0 !important;
        margin-top: 62px !important;
        width: 100vw !important;
    }
    .container.py-5 {
        max-width: 67vw !important;
        padding-left: 0.3rem !important;
        padding-right: 0.3rem !important;
    }
}

    </style>
</head>
<?php include 'menu_artist.php'; ?>
<body>
<div class="dashboard-container">
    <div class="container py-5">
        <h2 class="mb-4 text-center fw-bold text-light">Mes musiques</h2>
        <?php if (empty($musics)): ?>
            <div class="alert alert-info text-center mt-5">Aucune musique publiée pour l’instant.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle rounded">
                <thead>
                    <tr>
                        <th></th>
                        <th>Titre</th>
                        <th>Genre</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($musics as $m): ?>
                    <tr>
                        <td>
                            <img src="<?= htmlspecialchars($m['cover'] ?: 'assets/img/default_cover.jpg') ?>" class="music-cover-sm" alt="Cover">
                        </td>
                        <td><?= htmlspecialchars($m['title']) ?></td>
                        <td><?= htmlspecialchars($m['genre']) ?></td>
                        <td><?= date('d/m/Y', strtotime($m['created_at'])) ?></td>
                        <td>
                            <?php if($m['status'] == 'active'): ?>
                                <span class="badge bg-success"><span style="font-size:1.18em;">🟢</span> Publiée</span>
                            <?php elseif($m['status'] == 'pending'): ?>
                                <span class="badge bg-warning text-dark"><span style="font-size:1.18em;">🟠</span> En attente</span>
                            <?php elseif($m['status'] == 'refused'): ?>
                                <span class="badge bg-danger"><span style="font-size:1.18em;">🔴</span> Refusée</span>
                            <?php endif ?>
                        </td>
                        <td>
                            <a href="edit_music_artist.php?id=<?= $m['id'] ?>" class="btn btn-outline-warning btn-sm">Éditer</a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php endif ?>
    </div>
    <?php include 'footer_artiste.html'; ?>
</div>
</body>


</html>
