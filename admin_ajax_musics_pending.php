<?php
require_once __DIR__ . '/config.php';

// Liste des musiques en attente
$stmt = $pdo->query("
    SELECT m.*, a.name AS artist_name
    FROM musics m
    LEFT JOIN artists a ON m.artist_id = a.id
    WHERE m.status = 'pending'
    ORDER BY m.created_at DESC
");
$musics = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Musiques en attente de validation</h2>
</div>

<table class="table table-dark table-striped table-bordered align-middle">
    <thead>
        <tr>
            <th>Cover</th>
            <th>Titre</th>
            <th>Artiste</th>
            <th>Description</th>
            <th>Fichier</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php if(empty($musics)): ?>
        <tr>
            <td colspan="7" class="text-center text-muted">Aucune musique en attente.</td>
        </tr>
    <?php else: foreach($musics as $m): ?>
        <tr>
            <td>
                <?php if (!empty($m['cover'])): ?>
                    <img src="<?= htmlspecialchars($m['cover']) ?>" style="width:44px;height:44px;border-radius:8px;object-fit:cover;border:2px solid #ffbe3e;">
                <?php else: ?>
                    <span style="color:#888;">—</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($m['title']) ?></td>
            <td><?= htmlspecialchars($m['artist_name'] ?: '—') ?></td>
            <td style="max-width:180px;"><?= !empty($m['description']) ? htmlspecialchars($m['description']) : '—' ?></td>
            <td>
                <?php if (!empty($m['file'])): ?>
                    <a href="<?= htmlspecialchars($m['file']) ?>" target="_blank" class="btn btn-success btn-sm">
                        <i class="fas fa-headphones"></i> Écouter
                    </a>
                <?php else: ?>
                    <span style="color:#888;">—</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($m['created_at']) ?></td>
            <td>
                <!-- À compléter pour validation/refus en AJAX -->
                <!--
                <button class="btn btn-success btn-sm approve-music-btn" data-id="<?= $m['id'] ?>">Valider</button>
                <button class="btn btn-danger btn-sm refuse-music-btn" data-id="<?= $m['id'] ?>">Refuser</button>
                -->
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
