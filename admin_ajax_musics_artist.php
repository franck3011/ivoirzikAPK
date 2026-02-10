<?php
require_once __DIR__ . '/config.php';

// Paramètres de pagination
$perPage = 10; // Nombre d'éléments par page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;

// Suppression musique (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
    $stmt = $pdo->prepare("DELETE FROM musics WHERE id=?");
    $stmt->execute([$id]);
    // Ne rien afficher ici, la liste sera rechargée
}

// Compter le nombre total de musiques
$totalQuery = $pdo->query("SELECT COUNT(*) FROM musics WHERE status = 'active'");
$totalMusics = (int)$totalQuery->fetchColumn();
$totalPages = ceil($totalMusics / $perPage);

// On récupère les musiques actives + artiste avec pagination
$stmt = $pdo->prepare("
    SELECT m.*, a.name AS artist_name
    FROM musics m
    LEFT JOIN artists a ON m.artist_id = a.id
    WHERE m.status = 'active'
    ORDER BY m.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$musics = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Toutes les musiques validées</h2>
    <div class="d-flex align-items-center">
        <span class="me-3">Page <?= $page ?> sur <?= $totalPages ?></span>
        <span>Total : <?= $totalMusics ?> musiques</span>
    </div>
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
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if(empty($musics)): ?>
        <tr>
            <td colspan="8" class="text-center text-muted">Aucune musique validée.</td>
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
                <span class="badge bg-success">Active</span>
            </td>
            <td>
                <form method="post" class="d-inline delete-music-form" onsubmit="return confirm('Supprimer cette musique ?');">
                    <input type="hidden" name="delete_id" value="<?= $m['id'] ?>">
                    <input type="hidden" name="page" value="<?= $page ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<nav>
    <ul class="pagination justify-content-center">
        <?php if ($page > 1): ?>
            <li class="page-item">
                <a class="page-link" href="#" onclick="loadMusicsPage(<?= $page-1 ?>); return false;">Précédent</a>
            </li>
        <?php endif; ?>
        
        <?php 
        // Calcul des pages à afficher
        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        
        for ($i = $startPage; $i <= $endPage; $i++): ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                <a class="page-link" href="#" onclick="loadMusicsPage(<?= $i ?>); return false;"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
            <li class="page-item">
                <a class="page-link" href="#" onclick="loadMusicsPage(<?= $page+1 ?>); return false;">Suivant</a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<script>
// Fonction pour charger une page de musiques
function loadMusicsPage(page) {
    fetch(`admin_ajax_musics_artist.php?page=${page}`)
        .then(r => r.text())
        .then(html => {
            document.querySelector('.table-responsive').innerHTML = html;
        });
}

// Gestion des formulaires de suppression
document.querySelectorAll('.delete-music-form').forEach(form => {
    form.addEventListener('submit', function(e){
        e.preventDefault();
        if(confirm('Supprimer cette musique ?')) {
            fetch('admin_ajax_musics_artist.php', {
                method: 'POST',
                body: new FormData(this)
            }).then(r => r.text())
              .then(html => {
                document.querySelector('.table-responsive').innerHTML = html;
              });
        }
    });
});
</script>