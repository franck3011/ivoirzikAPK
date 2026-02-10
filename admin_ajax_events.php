<?php
require_once __DIR__ . '/config.php';

// Utilise le nom exact de ta colonne pour la date
$events = $pdo->query("SELECT * FROM events ORDER BY date_event DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Événements à venir</h2>
    <a href="admin_events.php" class="btn btn-warning btn-sm">Ajouter/Modifier</a>
</div>
<table class="table table-dark table-striped table-bordered align-middle">
    <thead>
        <tr>
            <th>#</th>
            <th>Titre</th>
            <th>Lieu</th>
            <th>Date</th>
            <th>Image</th>
            <th>Description</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($events)): ?>
        <tr>
            <td colspan="6" class="text-center text-muted">Aucun événement.</td>
        </tr>
    <?php else: foreach ($events as $e): ?>
        <tr>
            <td><?= $e['id'] ?></td>
            <td><?= htmlspecialchars($e['title']) ?></td>
            <td><?= htmlspecialchars($e['location']) ?></td>
            <td><?= htmlspecialchars($e['date_event']) ?></td>
            <td>
                <?php if (!empty($e['img_url'])): ?>
                    <img src="<?= htmlspecialchars($e['img_url']) ?>" style="width:60px; height:38px; object-fit:cover; border-radius:7px;">
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($e['description'] ?? '') ?></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
