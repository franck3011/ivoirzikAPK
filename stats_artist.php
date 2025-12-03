<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['artist_id'])) {
    header('Location: login_artist.php');
    exit;
}

// Années disponibles pour le sélecteur
$stmt = $pdo->prepare("SELECT DISTINCT YEAR(created_at) as year FROM musics WHERE artist_id=? ORDER BY year DESC");
$stmt->execute([$_SESSION['artist_id']]);
$years = array_column($stmt->fetchAll(), 'year');
$selected_year = isset($_GET['year']) && in_array($_GET['year'], $years) ? $_GET['year'] : (date('Y'));

// Stats globales
$stmt = $pdo->prepare("SELECT COUNT(*) as total, COALESCE(SUM(play_count),0) as plays, COALESCE(SUM(download_count),0) as downloads FROM musics WHERE artist_id = ?");
$stmt->execute([$_SESSION['artist_id']]);
$stats = $stmt->fetch();

// Top 5 titres
$stmt2 = $pdo->prepare("SELECT * FROM musics WHERE artist_id = ? ORDER BY play_count DESC LIMIT 5");
$stmt2->execute([$_SESSION['artist_id']]);
$top_musics = $stmt2->fetchAll();

// Stats plays/downloads par mois sur l'année sélectionnée
$stmt3 = $pdo->prepare("
    SELECT MONTH(created_at) as m, SUM(play_count) as plays, SUM(download_count) as downloads
    FROM musics
    WHERE artist_id = ? AND YEAR(created_at) = ?
    GROUP BY m ORDER BY m
");
$stmt3->execute([$_SESSION['artist_id'], $selected_year]);
$rows = $stmt3->fetchAll();
$plays_by_month = [];
$downloads_by_month = [];
foreach ($rows as $row) {
    $plays_by_month[$row['m']] = (int)$row['plays'];
    $downloads_by_month[$row['m']] = (int)$row['downloads'];
}
$labels = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
$plays_data = $downloads_data = [];
for ($i=1; $i<=12; $i++) {
    $plays_data[] = $plays_by_month[$i] ?? 0;
    $downloads_data[] = $downloads_by_month[$i] ?? 0;
}

// Stats par morceau (top 10)
$stmt4 = $pdo->prepare("SELECT title, play_count, download_count, cover FROM musics WHERE artist_id = ? ORDER BY play_count DESC LIMIT 10");
$stmt4->execute([$_SESSION['artist_id']]);
$tracks = $stmt4->fetchAll();

include 'menu_artist.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Statistiques | Espace Artiste</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #191b1e; }
        .dashboard-container { margin-left:240px; }
        @media (max-width:900px){.dashboard-container{margin-left:64px !important;}}
        @media (max-width:576px){.dashboard-container{margin-left:0 !important; margin-top:62px;}}
        .card { background:#232528; border:none; color:#fff; }
        .music-cover-mini { width:38px; height:38px; object-fit:cover; border-radius:6px; }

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
    .container.py-4 {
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
    .container.py-4 {
        max-width: 67vw !important;
        padding-left: 0.3rem !important;
        padding-right: 0.3rem !important;
    }
}

    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="container py-4">
        <h2 class="mb-4 text-center fw-bold text-light">Statistiques</h2>
        <div class="row g-3 mb-5">
            <div class="col-md-4">
                <div class="card text-center py-4 shadow">
                    <div class="display-5 fw-bold"><?= $stats['total'] ?></div>
                    <div>Musiques publiées</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center py-4 shadow">
                    <div class="display-5 fw-bold"><?= $stats['plays'] ?></div>
                    <div>Nombre total d'écoutes</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center py-4 shadow">
                    <div class="display-5 fw-bold"><?= $stats['downloads'] ?></div>
                    <div>Total téléchargements</div>
                </div>
            </div>
        </div>

        <!-- Filtre année -->
        <form method="get" class="mb-4 text-end">
            <label for="year" class="text-light me-2 fw-bold">Année :</label>
            <select name="year" id="year" onchange="this.form.submit()" class="form-select d-inline w-auto" style="min-width:100px;display:inline-block;">
                <?php foreach ($years as $year): ?>
                    <option value="<?= $year ?>"<?= ($year==$selected_year)?' selected':''; ?>><?= $year ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- Courbe des écoutes et téléchargements -->
        <div class="mb-5">
            <h4 class="mb-3 text-light">📈 Évolution des écoutes & téléchargements (<?= $selected_year ?>)</h4>
            <canvas id="playsChart" height="70"></canvas>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const playsChart = document.getElementById('playsChart').getContext('2d');
            new Chart(playsChart, {
                type: 'line',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [
                        {
                            label: 'Écoutes',
                            data: <?= json_encode($plays_data) ?>,
                            borderColor: '#25c56e',
                            backgroundColor: 'rgba(37,197,110,.08)',
                            borderWidth: 3,
                            tension: .3,
                            pointRadius: 5,
                            pointHoverRadius: 8
                        },
                        {
                            label: 'Téléchargements',
                            data: <?= json_encode($downloads_data) ?>,
                            borderColor: '#ffbe3e',
                            backgroundColor: 'rgba(255,190,62,.09)',
                            borderWidth: 3,
                            borderDash: [8,4],
                            tension: .3,
                            pointRadius: 5,
                            pointHoverRadius: 8
                        }
                    ]
                },
                options: {
                    plugins: { legend: { labels: { color:'#fff', font: {weight:'bold'} } }},
                    scales: {
                        y: { beginAtZero: true, ticks: { color:'#fff' } },
                        x: { ticks: { color:'#fff' } }
                    }
                }
            });
        });
        </script>

        <!-- Top 5 titres -->
        <div class="mb-5">
            <h4 class="mb-3 text-light">🎧 Top 5 de vos titres les plus écoutés</h4>
            <?php if (empty($top_musics)): ?>
                <div class="alert alert-info">Aucun titre publié ou aucune écoute enregistrée.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-striped align-middle">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Titre</th>
                                <th>Écoutes</th>
                                <th>Téléchargements</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($top_musics as $music): ?>
                            <tr>
                                <td>
                                    <img src="<?= htmlspecialchars($music['cover'] ?: 'assets/img/default_cover.jpg') ?>" class="music-cover-mini" alt="Cover">
                                </td>
                                <td><?= htmlspecialchars($music['title']) ?></td>
                                <td><span class="fw-bold"><?= $music['play_count'] ?></span></td>
                                <td><span class="fw-bold"><?= $music['download_count'] ?></span></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>

        <!-- Statistiques par morceau -->
        <div class="mb-5">
            <h4 class="mb-3 text-light">📊 Statistiques par morceau</h4>
            <?php if (empty($tracks)): ?>
                <div class="alert alert-info">Aucun titre publié.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Titre</th>
                                <th>Écoutes</th>
                                <th>Téléchargements</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($tracks as $t): ?>
                            <tr>
                                <td>
                                    <img src="<?= htmlspecialchars($t['cover'] ?: 'assets/img/default_cover.jpg') ?>" class="music-cover-mini" alt="Cover">
                                </td>
                                <td><?= htmlspecialchars($t['title']) ?></td>
                                <td><span class="fw-bold"><?= $t['play_count'] ?></span></td>
                                <td><span class="fw-bold"><?= $t['download_count'] ?></span></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>

    </div>
    <?php include 'footer_artiste.html'; ?>
</div>
</body>


</html>
