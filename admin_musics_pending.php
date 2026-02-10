<?php
require_once __DIR__.'/config.php';
// Musiques à valider seulement
$q = $pdo->query("SELECT * FROM musics WHERE status = 'pending' ORDER BY created_at DESC");
$musics = $q->fetchAll(PDO::FETCH_ASSOC);

echo '<h3 class="mb-4">Musiques en attente de validation</h3>';
if (!$musics) {
    echo '<div class="alert alert-info mt-4">Aucune musique en attente de validation.</div>';
} else {
    echo '<table class="table table-dark table-striped">';
    echo '<thead><tr>
            <th>ID</th>
            <th>Titre</th>
            <th>Artiste</th>
            <th>Date</th>
            <th>Actions</th>
          </tr></thead><tbody>';
    foreach($musics as $m) {
        echo '<tr>
            <td>'.$m['id'].'</td>
            <td>'.htmlspecialchars($m['title']).'</td>
            <td>'.htmlspecialchars($m['artist_id']).'</td>
            <td>'.$m['created_at'].'</td>
            <td>
              <a href="admin_valide_music.php?id='.$m['id'].'" class="btn btn-success btn-sm">Valider</a>
              <a href="admin_delete_music.php?id='.$m['id'].'" class="btn btn-danger btn-sm" onclick="return confirm(\'Supprimer définitivement ?\')">Supprimer</a>
            </td>
          </tr>';
    }
    echo '</tbody></table>';
}
?>
