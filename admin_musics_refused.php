<?php
require_once __DIR__.'/admin_auth.php';
require_once __DIR__.'/config.php';

// --- MUSIQUES REFUSÉES ---
$stmt = $pdo->query("SELECT m.*, a.name AS artist_name 
    FROM musics m
    LEFT JOIN artists a ON m.artist_id = a.id
    WHERE m.status = 'refused'
    ORDER BY m.created_at DESC");
$musics = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Musiques refusées | Admin</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body { background: #1a1c20; color: #eee; }
        .container { margin-top: 40px; max-width: 1100px; }
        h1 { color: #e74c3c; font-weight: bold; margin-bottom: 26px;}
        table { background: #23232a; border-radius: 12px; overflow: hidden; }
        th, td { vertical-align: middle !important; }
        .cover-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 7px; border:2px solid #ffbe3e;}
        .cover-thumb:hover { transform: scale(1.35); z-index:1000; position:relative;}
        .music-desc { max-width: 220px; font-size: .96em; color: #f5da95;}
        .badge-refused { background: #e74c3c; color: #fff;}
    </style>
</head>
<body>
    <div class="container">
        <h1>Musiques refusées</h1>
        <table class="table table-striped table-bordered align-middle">
            <thead>
                <tr>
                    <th>Cover</th>
                    <th>Titre</th>
                    <th>Artiste</th>
                    <th>Description</th>
                    <th>Écouter</th>
                    <th>Date ajout</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($musics)): ?>
                <tr><td colspan="7" class="text-center">Aucune musique refusée.</td></tr>
            <?php else: foreach ($musics as $m): ?>
                <tr>
                    <td>
                        <?php if (!empty($m['cover'])): ?>
                          <a href="<?= htmlspecialchars($m['cover']) ?>" target="_blank">
                            <img src="<?= htmlspecialchars($m['cover']) ?>" class="cover-thumb" alt="cover">
                          </a>
                        <?php else: ?>
                          <span style="color:#888;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($m['title']) ?></td>
                    <td><?= htmlspecialchars($m['artist_name'] ?: '—') ?></td>
                    <td class="music-desc"><?= !empty($m['description']) ? htmlspecialchars($m['description']) : '—' ?></td>
                    <td>
                        <?php if (!empty($m['file'])): ?>
                            <a href="<?= htmlspecialchars($m['file']) ?>" class="btn btn-secondary btn-sm" target="_blank" title="Écouter">
                                <i class="fas fa-headphones"></i> Écouter
                            </a>
                        <?php else: ?>
                            <span style="color:#888;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($m['created_at']) ?></td>
                    <td><span class="badge badge-refused">Refusée</span></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
        <a href="dashboard.php" class="btn btn-secondary mt-3">Retour à l’admin</a>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
