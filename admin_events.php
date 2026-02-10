<?php
require_once __DIR__.'/config.php';

$msg = "";
$uploadDir = __DIR__ . '/uploads/events/';

// Créer le dossier d'upload s'il n'existe pas
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Ajout ou modification d’un event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_event'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title']);
    $location = trim($_POST['location']);
    $date_event = trim($_POST['date_event']);
    $place = trim($_POST['place']);
    $info_link = trim($_POST['info_link']);
    
    $image = '';
    // Gestion de l'upload d'image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $fileName = uniqid() . '_' . preg_replace("/[^a-z0-9\.]/", "", strtolower($file['name']));
        $filePath = $uploadDir . $fileName;
        
        // Vérifier le type MIME
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                $image = 'uploads/events/' . $fileName;
                
                // Supprimer l'ancienne image si modification
                if ($id > 0 && !empty($_POST['old_image'])) {
                    $oldImage = __DIR__ . '/' . $_POST['old_image'];
                    if (file_exists($oldImage)) {
                        unlink($oldImage);
                    }
                }
            }
        } else {
            $msg = "Erreur : Type de fichier non autorisé (JPEG, PNG, GIF ou WebP uniquement)";
        }
    } else {
        // Garder l'ancienne image si modification et pas de nouveau fichier
        $image = $_POST['old_image'] ?? '';
    }

    if (empty($msg)) {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE events SET title=?, image=?, location=?, date_event=?, place=?, info_link=? WHERE id=?");
            $stmt->execute([$title, $image, $location, $date_event, $place, $info_link, $id]);
            $msg = "Événement modifié !";
        } else {
            if (empty($image)) {
                $msg = "Erreur : L'image est obligatoire";
            } else {
                $stmt = $pdo->prepare("INSERT INTO events (title, image, location, date_event, place, info_link) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $image, $location, $date_event, $place, $info_link]);
                $msg = "Événement ajouté !";
            }
        }
    }
}

// Suppression
if (isset($_GET['del'])) {
    $id = intval($_GET['del']);
    
    // Récupérer l'image avant suppression
    $stmt = $pdo->prepare("SELECT image FROM events WHERE id=?");
    $stmt->execute([$id]);
    $image = $stmt->fetchColumn();
    
    // Supprimer le fichier image
    if ($image) {
        $filePath = __DIR__ . '/' . $image;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
    
    // Supprimer de la base
    $pdo->prepare("DELETE FROM events WHERE id=?")->execute([$id]);
    $msg = "Événement supprimé !";
}

// Edition (charger pour le formulaire)
$editEvent = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id=?");
    $stmt->execute([$id]);
    $editEvent = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Liste des events
$events = $pdo->query("SELECT * FROM events ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Événements | Admin</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body { background: #181a1e; color: #fff; }
        .container { max-width: 980px; margin-top: 42px;}
        h1 { color: #ff8c00; margin-bottom: 18px;}
        .form-control { background: #232328; color: #fff; border-radius: 7px;}
        .btn-primary { background: #25c56e; border: none;}
        .btn-primary:hover { background: #1ca05c; }
        .btn-danger { background: #e74c3c; border: none;}
        .btn-danger:hover { background: #c0392b; }
        table { background: #23232a; border-radius: 12px; overflow: hidden; }
        th, td { vertical-align: middle !important;}
        .event-img-preview { width:70px; height:48px; object-fit:cover; border-radius:8px; background:#333;}
        .event-img-form { max-width: 200px; max-height: 150px; object-fit: cover; border-radius: 8px; }
        .edit-link { color: #ff8c00; text-decoration: underline;}
        label, .form-label { color: #fff !important; font-weight: 500; margin-bottom: 6px;}
        .back-btn { margin-bottom: 22px;}
        .upload-btn { position: relative; overflow: hidden; display: inline-block; }
        .upload-btn input[type="file"] { position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
    </style>
</head>
<body>
<div class="container">
    <h1>Gestion des événements</h1>
    <a href="admin_dashboard.php?admin=admin_events" class="btn btn-secondary back-btn">&larr; Retour au dashboard</a>
    <?php if ($msg): ?>
        <div class="alert <?= strpos($msg, 'Erreur') !== false ? 'alert-danger' : 'alert-success' ?>"><?= $msg ?></div>
    <?php endif; ?>

    <!-- Formulaire ajout/modif -->
    <div class="card mb-4">
        <div class="card-header" style="background:#ff8c00; color:#fff;">
            <?= $editEvent ? "Modifier l’événement" : "Ajouter un événement" ?>
        </div>
        <div class="card-body" style="background:#232328;">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $editEvent['id'] ?? 0 ?>">
                <input type="hidden" name="old_image" value="<?= $editEvent['image'] ?? '' ?>">
                
                <div class="mb-3">
                    <label for="title" class="form-label"><b>Titre de l'événement</b></label>
                    <input type="text" name="title" id="title" class="form-control" value="<?= htmlspecialchars($editEvent['title'] ?? '') ?>" required placeholder="Ex: Festival Rap Ivoire">
                </div>
                
                <div class="mb-3">
                    <label for="image" class="form-label"><b>Affiche de l'événement</b></label>
                    <?php if (!empty($editEvent['image'])): ?>
                        <div class="mb-2">
                            <img src="<?= htmlspecialchars($editEvent['image']) ?>" class="event-img-form mb-2">
                            <div class="form-text text-white">Image actuelle</div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="upload-btn">
                        <button type="button" class="btn btn-info">
                            <i class="fas fa-upload me-1"></i> 
                            <?= !empty($editEvent['image']) ? 'Changer l\'image' : 'Choisir une image' ?>
                        </button>
                        <input type="file" name="image" id="image" accept="image/*">
                    </div>
                    <div class="form-text text-white">Formats acceptés : JPG, PNG, GIF, WebP (max 2MB)</div>
                    
                    <?php if (!$editEvent): ?>
                        <div class="form-text text-danger">L'image est obligatoire pour un nouvel événement</div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <label for="location" class="form-label"><b>Ville/Lieu</b></label>
                    <input type="text" name="location" id="location" class="form-control" value="<?= htmlspecialchars($editEvent['location'] ?? '') ?>" placeholder="Ex: Abidjan, Bouaké…">
                </div>
                
                <div class="mb-3">
                    <label for="date_event" class="form-label"><b>Date de l'événement</b></label>
                    <input type="text" name="date_event" id="date_event" class="form-control" value="<?= htmlspecialchars($editEvent['date_event'] ?? '') ?>" required placeholder="Ex: 28 Juillet 2024 ou Du 30 Mai au 2 Juin">
                </div>
                
                <div class="mb-3">
                    <label for="place" class="form-label"><b>Adresse exacte</b></label>
                    <input type="text" name="place" id="place" class="form-control" value="<?= htmlspecialchars($editEvent['place'] ?? '') ?>" placeholder="Ex: Stade de Bouaké">
                </div>
                
                <div class="mb-3">
                    <label for="info_link" class="form-label"><b>Lien d’info (optionnel)</b></label>
                    <input type="text" name="info_link" id="info_link" class="form-control" value="<?= htmlspecialchars($editEvent['info_link'] ?? '') ?>" placeholder="Lien d'achat, page Facebook…">
                </div>
                
                <button type="submit" name="save_event" class="btn btn-primary"><?= $editEvent ? "Modifier" : "Ajouter" ?></button>
                <?php if ($editEvent): ?>
                    <a href="admin_events.php" class="btn btn-secondary ms-3">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tableau des événements -->
    <table class="table table-striped table-bordered align-middle">
        <thead>
            <tr>
                <th>#</th>
                <th>Affiche</th>
                <th>Titre</th>
                <th>Lieu</th>
                <th>Date</th>
                <th>Adresse</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($events)): ?>
            <tr><td colspan="7" class="text-center text-muted">Aucun événement.</td></tr>
        <?php else: foreach ($events as $i => $e): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td>
                    <?php if (!empty($e['image'])): ?>
                        <img src="<?= htmlspecialchars($e['image']) ?>" class="event-img-preview" alt="Affiche">
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($e['title']) ?></td>
                <td><?= htmlspecialchars($e['location']) ?></td>
                <td><?= htmlspecialchars($e['date_event']) ?></td>
                <td><?= htmlspecialchars($e['place']) ?></td>
                <td>
                    <a href="admin_events.php?edit=<?= urlencode($e['id']) ?>" class="btn btn-sm btn-outline-info">Modifier</a>
                    <a href="admin_events.php?del=<?= urlencode($e['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ?')">Supprimer</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<script>
// Afficher le nom du fichier sélectionné
document.querySelectorAll('input[type="file"]').forEach(input => {
    input.addEventListener('change', function(e) {
        const fileName = this.files[0] ? this.files[0].name : 'Aucun fichier sélectionné';
        this.previousElementSibling.innerHTML = `<i class="fas fa-upload me-1"></i> ${fileName}`;
    });
});
</script>
</body>
</html>