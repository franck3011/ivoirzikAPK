<?php
require_once __DIR__.'/config.php';

// AJOUT/EDITION/SUPPRESSION EN AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Suppression
    if (isset($_POST['delete_id'])) {
        $id = intval($_POST['delete_id']);
        $stmt = $pdo->prepare("DELETE FROM publicites WHERE id = ?");
        $stmt->execute([$id]);
        echo 'OK';
        exit;
    }

    // Ajout ou édition
    $titre = trim($_POST['titre'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $emplacement = trim($_POST['emplacement'] ?? '');
    $id = intval($_POST['id'] ?? 0);

    // Image upload (optionnel)
    $imagePath = $_POST['old_image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $newName = 'pub_'.time().rand(100,999).'.'.$ext;
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/$newName");
        $imagePath = "uploads/$newName";
    }

    if ($id > 0) {
        // Update
        $stmt = $pdo->prepare("UPDATE publicites SET titre=?, url=?, emplacement=?, image=? WHERE id=?");
        $stmt->execute([$titre, $url, $emplacement, $imagePath, $id]);
        echo 'OK';
    } else {
        // Insert
        $stmt = $pdo->prepare("INSERT INTO publicites (titre, url, emplacement, image) VALUES (?, ?, ?, ?)");
        $stmt->execute([$titre, $url, $emplacement, $imagePath]);
        echo 'OK';
    }
    exit;
}

// Affichage de la liste (GET)
$pubs = $pdo->query("SELECT * FROM publicites ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container">
    <h2>Gestion des publicités</h2>
    <form id="pub-form" enctype="multipart/form-data" autocomplete="off" style="margin-bottom:24px;">
        <input type="hidden" name="id" id="pub_id">
        <input type="hidden" name="old_image" id="old_image">
        <div class="mb-2">
            <input type="text" name="titre" id="titre" class="form-control" placeholder="Titre" required>
        </div>
        <div class="mb-2">
            <input type="text" name="url" id="url" class="form-control" placeholder="URL de redirection" required>
        </div>
        <div class="mb-2">
            <input type="text" name="emplacement" id="emplacement" class="form-control" placeholder="Emplacement (ex: gauche_haut)">
        </div>
        <div class="mb-2">
            <input type="file" name="image" id="image" class="form-control" accept="image/*">
            <small id="image_preview"></small>
        </div>
        <button type="submit" class="btn btn-success">Enregistrer</button>
        <button type="button" class="btn btn-secondary" onclick="resetPubForm()">Annuler</button>
    </form>

    <div id="pub-list">
        <table class="table table-dark table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Titre</th>
                    <th>Image</th>
                    <th>URL</th>
                    <th>Emplacement</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pubs as $pub): ?>
                <tr>
                    <td><?= $pub['id'] ?></td>
                    <td><?= htmlspecialchars($pub['titre']) ?></td>
                    <td>
                        <?php if ($pub['image']): ?>
                            <img src="<?= htmlspecialchars($pub['image']) ?>" style="width:56px;max-height:40px;border-radius:4px;">
                        <?php endif ?>
                    </td>
                    <td><?= htmlspecialchars($pub['url']) ?></td>
                    <td><?= htmlspecialchars($pub['emplacement']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="editPub(<?= $pub['id'] ?>, '<?= htmlspecialchars(addslashes($pub['titre'])) ?>', '<?= htmlspecialchars(addslashes($pub['url'])) ?>', '<?= htmlspecialchars(addslashes($pub['emplacement'])) ?>', '<?= htmlspecialchars(addslashes($pub['image'])) ?>')">Éditer</button>
                        <button class="btn btn-sm btn-danger" onclick="deletePub(<?= $pub['id'] ?>)">Supprimer</button>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function resetPubForm() {
    pub_id.value = '';
    titre.value = '';
    url.value = '';
    emplacement.value = '';
    old_image.value = '';
    image.value = '';
    image_preview.innerHTML = '';
}
function editPub(id, titreX, urlX, emplX, imgX) {
    pub_id.value = id;
    titre.value = titreX;
    url.value = urlX;
    emplacement.value = emplX;
    old_image.value = imgX;
    image_preview.innerHTML = imgX ? "<br><img src='"+imgX+"' style='height:40px;border-radius:3px;'>" : '';
}
function deletePub(id) {
    if(confirm('Supprimer cette publicité ?')) {
        var fd = new FormData();
        fd.append('delete_id', id);
        fetch('admin_ajax_pub_manager.php', {method:'POST', body:fd})
        .then(r=>r.text()).then(res=>{
            if(res === 'OK') loadAdminPage('admin_ajax_pub_manager.php');
        });
    }
}
document.getElementById('pub-form').onsubmit = function(e){
    e.preventDefault();
    var fd = new FormData(this);
    fetch('admin_ajax_pub_manager.php', {method:'POST', body:fd})
        .then(r=>r.text()).then(res=>{
            if(res === 'OK') {
                loadAdminPage('admin_ajax_pub_manager.php');
                resetPubForm();
            } else {
                alert('Erreur: ' + res);
            }
        });
};
</script>
