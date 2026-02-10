<?php
require_once __DIR__.'/admin_auth.php';
require_once __DIR__.'/config.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 12;
$total = $pdo->query("SELECT COUNT(*) FROM artists")->fetchColumn();
$nbPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $pdo->prepare("DELETE FROM artists WHERE id = ?")->execute([$delete_id]);
    echo json_encode(['success' => true]);
    exit;
}

$artists = $pdo->query("SELECT *, IFNULL(vote_count, 0) AS vote_count FROM artists ORDER BY id DESC LIMIT $perPage OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des artistes | Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body { background:#222; color:#eee; }
        .container { margin-top:48px; max-width:1100px;}
        h2 { color: #ff8c00; font-weight: bold;}
        .btn-sm { font-size: .98em; min-width: 84px; margin-bottom: 4px; color: #fff !important; }
        .btn-warning { background: #ff8c00!important; border:none; color: #fff !important;}
        .btn-warning:hover { background: #e08600!important; }
        .btn-danger { background: #e74c3c!important; border:none; color: #fff !important;}
        .btn-danger:hover { background: #c0392b!important; }
        .action-btns { min-width: 140px; display: flex; flex-direction: row; gap: 8px; justify-content: center; background: #232328; padding: 4px 0; border-radius: 8px;}
        .table th, .table td { vertical-align: middle !important; }
        .table td { background: #232328!important; }
        .pagination { justify-content: center; }
        .pagination .active .page-link { background: #ff8c00; border-color:#ff8c00; color:#fff; }
        @media (max-width: 900px) {
          .action-btns { flex-direction: column; min-width: 80px; }
          .btn-sm { min-width: 70px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Gestion des artistes</h2>
    </div>
    <table class="table table-dark table-striped table-bordered align-middle">
        <thead>
            <tr>
                <th>Photo</th>
                <th>Nom</th>
                <th>Bio</th>
                <th>Votes</th>
                <th style="min-width:140px">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($artists as $a): ?>
            <tr id="row-<?= $a['id'] ?>">
                <td>
                    <?php if (!empty($a['img_url'])): ?>
                        <img src="<?= htmlspecialchars($a['img_url']) ?>" style="width:48px;height:48px;border-radius:8px;">
                    <?php endif ?>
                </td>
                <td><?= htmlspecialchars($a['name']) ?></td>
                <td><?= htmlspecialchars(substr($a['bio'],0,60)) ?></td>
                <td><?= $a['vote_count'] ?></td>
                <td>
                    <div class="action-btns">
                        <a href="admin_competition_artists.php?edit=<?= $a['id'] ?>" class="btn btn-warning btn-sm">Modifier</a>
                        <button class="btn btn-danger btn-sm" onclick="deleteArtist(<?= $a['id'] ?>)">Supprimer</button>
                    </div>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <nav>
        <ul class="pagination">
            <?php for($i=1; $i<=$nbPages; $i++): ?>
                <li class="page-item<?= $i == $page ? ' active' : '' ?>">
                    <a class="page-link artist-page-link" data-page="<?= $i ?>" href="#"><?= $i ?></a>
                </li>
            <?php endfor ?>
        </ul>
    </nav>
</div>
<script>
document.querySelectorAll('.artist-page-link').forEach(link => {
    link.onclick = function(e) {
        e.preventDefault();
        const page = this.dataset.page;
        fetch("?page=" + page)
          .then(r => r.text())
          .then(html => {
              document.body.innerHTML = html;
          });
    }
});
function deleteArtist(id) {
    if(!confirm('Supprimer cet artiste ?')) return;
    fetch(location.href, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'delete_id=' + encodeURIComponent(id)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            document.getElementById('row-' + id).remove();
        } else {
            alert("Erreur lors de la suppression.");
        }
    })
    .catch(() => alert("Erreur serveur."));
}
</script>
</body>
</html>
