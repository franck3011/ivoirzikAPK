<?php
require_once __DIR__.'/config.php';

// SUPPRESSION AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $pdo->prepare("DELETE FROM competition_artists WHERE id=?")->execute([$id]);
    echo 'OK';
    exit;
}

// AJOUT OU MODIF AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['bio'])) {
    $name = trim($_POST['name']);
    $bio = trim($_POST['bio']);
    $id = intval($_POST['id'] ?? 0);

    // Gestion de la photo
    $photo = $_POST['old_photo'] ?? '';
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $newName = 'artist_competition_'.time().rand(100,999).'.'.$ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/$newName");
        $photo = "uploads/$newName";
    }

    if ($id > 0) {
        $pdo->prepare("UPDATE competition_artists SET name=?, bio=?, photo=? WHERE id=?")
            ->execute([$name, $bio, $photo, $id]);
        echo 'OK';
    } else {
        $pdo->prepare("INSERT INTO competition_artists (name, bio, photo) VALUES (?, ?, ?)")
            ->execute([$name, $bio, $photo]);
        echo 'OK';
    }
    exit;
}

// AFFICHAGE LISTE (GET)
$artists = $pdo->query("SELECT * FROM competition_artists ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container">
    <h2>Gestion Artistes de Compétition</h2>
    <form id="competition-artist-form" enctype="multipart/form-data" autocomplete="off" style="margin-bottom:20px;">
        <input type="hidden" name="id" id="artist_id">
        <input type="hidden" name="old_photo" id="old_photo">
        <div class="mb-2">
            <input type="text" name="name" id="artist_name" class="form-control" placeholder="Nom de l'artiste" required>
        </div>
        <div class="mb-2">
            <textarea name="bio" id="artist_bio" class="form-control" placeholder="Bio de l'artiste"></textarea>
        </div>
        <div class="mb-2">
            <input type="file" name="photo" id="artist_photo" class="form-control" accept="image/*">
            <small id="photo_preview"></small>
        </div>
        <button type="submit" class="btn btn-success">Enregistrer</button>
        <button type="button" class="btn btn-secondary" onclick="resetCompetitionArtistForm()">Annuler</button>
    </form>

    <div id="competition-artists-list">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Photo</th>
                    <th>Bio</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($artists as $a): ?>
                <tr>
                    <td><?= $a['id'] ?></td>
                    <td><?= htmlspecialchars($a['name']) ?></td>
                    <td>
                        <?php if ($a['photo']): ?>
                            <img src="<?= htmlspecialchars($a['photo']) ?>" style="width:46px;max-height:42px;border-radius:4px;">
                        <?php endif ?>
                    </td>
                    <td><?= htmlspecialchars($a['bio']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="editCompetitionArtist(<?= $a['id'] ?>, '<?= htmlspecialchars(addslashes($a['name'])) ?>', '<?= htmlspecialchars(addslashes($a['bio'])) ?>', '<?= htmlspecialchars(addslashes($a['photo'])) ?>')">Éditer</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteCompetitionArtist(<?= $a['id'] ?>)">Supprimer</button>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function resetCompetitionArtistForm() {
    artist_id.value = '';
    artist_name.value = '';
    artist_bio.value = '';
    old_photo.value = '';
    artist_photo.value = '';
    photo_preview.innerHTML = '';
}
function editCompetitionArtist(id, nameX, bioX, photoX) {
    artist_id.value = id;
    artist_name.value = nameX;
    artist_bio.value = bioX;
    old_photo.value = photoX;
    photo_preview.innerHTML = photoX ? "<br><img src='"+photoX+"' style='height:42px;border-radius:3px;'>" : '';
}
function deleteCompetitionArtist(id) {
    if(confirm('Supprimer cet artiste ?')) {
        var fd = new FormData();
        fd.append('delete_id', id);
        fetch('admin_ajax_competition_artists.php', {method:'POST', body:fd})
        .then(r=>r.text()).then(res=>{
            if(res === 'OK') loadAdminPage('admin_ajax_competition_artists.php');
        });
    }
}
document.getElementById('competition-artist-form').onsubmit = function(e){
    e.preventDefault();
    var fd = new FormData(this);
    fetch('admin_ajax_competition_artists.php', {method:'POST', body:fd})
        .then(r=>r.text()).then(res=>{
            if(res === 'OK') {
                loadAdminPage('admin_ajax_competition_artists.php');
                resetCompetitionArtistForm();
            } else {
                alert('Erreur: ' + res);
            }
        });
};
</script>
