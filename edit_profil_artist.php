<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['artist_id'])) {
    header('Location: login_artist.php');
    exit;
}

$artist_id = $_SESSION['artist_id'];
$msg = $err = "";

// Récupérer infos actuelles
$stmt = $pdo->prepare("SELECT * FROM artists WHERE id = ?");
$stmt->execute([$artist_id]);
$artist = $stmt->fetch();
if (!$artist) die("Artiste non trouvé.");

// Pré-remplissage pour les champs tournée
$tourData = ['date'=>'', 'place'=>'', 'ticket'=>''];
if (!empty($artist['tour'])) {
    $tmp = json_decode($artist['tour'], true);
    if (is_array($tmp)) $tourData = array_merge($tourData, $tmp);
}

// MAJ profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $bio   = trim($_POST['bio']);
    $facebook = trim($_POST['facebook']);
    $instagram = trim($_POST['instagram']);
    $tiktok = trim($_POST['tiktok']);
    $twitter = trim($_POST['twitter']);
    $youtube = trim($_POST['youtube']);
    $thread = trim($_POST['thread']);
    $img_url = $artist['img_url'];
    $cover_url = $artist['cover_url'];

    // Nouveau : récupérer les sous-champs tournée
    $tour = json_encode([
        'date'   => trim($_POST['tour_date'] ?? ''),
        'place'  => trim($_POST['tour_place'] ?? ''),
        'ticket' => trim($_POST['tour_ticket'] ?? ''),
    ]);

    // Upload avatar
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $newname = "artist_" . $artist_id . "_" . time() . "." . $ext;
            $dest = "assets/img/" . $newname;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $img_url = $dest;
            } else {
                $err = "Erreur lors de l'upload du fichier avatar.";
            }
        } else {
            $err = "Format d'image non autorisé pour l'avatar.";
        }
    }

    // Upload cover
    if (!empty($_FILES['cover_url']['name'])) {
        $ext = strtolower(pathinfo($_FILES['cover_url']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png'];
        if (in_array($ext, $allowed)) {
            if (!is_dir("uploads/covers/")) mkdir("uploads/covers/", 0755, true);
            $new_cover = "cover_" . $artist_id . "_" . time() . "." . $ext;
            $cover_dest = "uploads/covers/" . $new_cover;
            if (move_uploaded_file($_FILES['cover_url']['tmp_name'], $cover_dest)) {
                $cover_url = $cover_dest;
            } else {
                $err = "Erreur lors de l'upload du fichier couverture.";
            }
        } else {
            $err = "Format d'image non autorisé pour la couverture.";
        }
    }

    // Changement mot de passe (optionnel)
    if (!empty($_POST['password']) && !empty($_POST['password2'])) {
        if ($_POST['password'] === $_POST['password2']) {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE artists SET password = ? WHERE id = ?")->execute([$hash, $artist_id]);
            $msg .= "Mot de passe changé avec succès. ";
        } else {
            $err = "Les mots de passe ne correspondent pas.";
        }
    }

    // MAJ profil
    if (!$err) {
        $stmt = $pdo->prepare("UPDATE artists SET name=?, email=?, tour=?, bio=?, img_url=?, cover_url=?, facebook=?, instagram=?, tiktok=?, twitter=?, youtube=?, thread=? WHERE id=?");
        $stmt->execute([$name, $email, $tour, $bio, $img_url, $cover_url, $facebook, $instagram, $tiktok, $twitter, $youtube, $thread, $artist_id]);
        $msg .= "Profil mis à jour.";
        // Reload info artiste
        $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = ?");
        $stmt->execute([$artist_id]);
        $artist = $stmt->fetch();

        // Met à jour les données tournée pour réafficher après POST
        $tourData = json_decode($artist['tour'], true);
    }
}
include 'menu_artist.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Éditer mon profil | Espace Artiste</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <style>
        body { background: #191b1e; }
        .dashboard-container { margin-left:240px; }
        @media (max-width:900px){.dashboard-container{margin-left:64px !important;}}
        @media (max-width:576px){
            .dashboard-container{margin-left:0 !important; margin-top:62px;}
            .edit-profile-form {padding: 20px !important;}
        }
        .edit-profile-form {
            background:#232528; border-radius:18px; box-shadow:0 3px 24px #0004;
            max-width: 550px; margin:auto; padding:40px 32px;
        }
        .avatar-preview {width: 110px;height: 110px;border-radius:50%;object-fit:cover;border:2.5px solid #25c56e;box-shadow:0 2px 12px #1a1a1a30;display:block;margin:auto;}
        label.form-label {color:#25c56e;}
        .btn-success {
            background: linear-gradient(93deg, #25c56e 0%, #1db954 100%);
            border: none;
        }
        .btn-success:hover {
            background: linear-gradient(93deg, #1db954 10%, #25c56e 90%);
            color: #fff;
        }
        .fa-brands, .fa-x-twitter {color:#fff;margin-right:6px;}
        .fa-facebook {color:#0866ff;}
        .fa-instagram {color:#e1306c;}
        .fa-tiktok {color:#000;}
        .fa-youtube {color:#ff0000;}
        .fa-threads {color:#000;}
        .fa-x-twitter {color:#0F1419;}
        .form-control, .form-label {font-size:1.08em;}

        @media (max-width: 991.98px) {
    .dashboard-container {
        padding-left: 64px !important;   /* largeur du menu sur mobile */
        padding-right: 0 !important;
        box-sizing: border-box;
        width: 100vw;
    }
    .edit-profile-form {
        max-width: 420px;                /* ajuste selon tes préférences */
        width: 100%;
        margin-left: auto !important;
        margin-right: auto !important;
    }
}
@media (max-width: 576px) {
    .dashboard-container {
        padding-left: 0 !important;      /* menu devient hamburger ou disparait */
        margin-top: 62px !important;
        width: 100vw !important;
    }
    .edit-profile-form {
        max-width: 65vw !important;
        padding-left: .5rem !important;
        padding-right: 0.5rem !important;
    }
}



    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="container py-5">
        <h2 class="text-light fw-bold text-center mb-4">Modifier mon profil</h2>
        <?php if($msg): ?><div class="alert alert-success w-100 mx-auto" style="max-width:700px;"><?= $msg ?></div><?php endif ?>
        <?php if($err): ?><div class="alert alert-danger w-100 mx-auto" style="max-width:700px;"><?= $err ?></div><?php endif ?>

        <form method="post" enctype="multipart/form-data" class="edit-profile-form" autocomplete="off">
            <div class="mb-3 text-center">
                <img src="<?= htmlspecialchars($artist['img_url'] ?: 'assets/img/default_avatar.png') ?>" class="avatar-preview mb-2" id="avatarImg">
                <input type="file" name="avatar" id="avatar" accept="image/*" class="form-control form-control-sm mt-2 mb-2" onchange="previewAvatar(this)">
                <small class="text-secondary">jpg, png, gif. Max 2Mo.</small>
            </div>
            <div class="mb-3">
                <label for="cover_url" class="form-label">Photo de couverture (jpg/png)</label>
                <input type="file" class="form-control" id="cover_url" name="cover_url" accept="image/png, image/jpeg, image/jpg">
            </div>
            <div class="mb-3">
                <label class="form-label">Nom de scène</label>
                <input type="text" class="form-control" name="name" required value="<?= htmlspecialchars($artist['name']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" required value="<?= htmlspecialchars($artist['email']) ?>">
            </div>

            <!-- Bloc tournée structuré -->
            <label class="form-label mb-2">Tournée à venir</label>
            <div class="row mb-3">
                <div class="col-12 col-sm-4 mb-2">
                    <input type="date" class="form-control" name="tour_date" value="<?= htmlspecialchars($tourData['date']) ?>">
                </div>
                <div class="col-12 col-sm-5 mb-2">
                    <input type="text" class="form-control" name="tour_place" placeholder="Lieu (ex: Abidjan)" value="<?= htmlspecialchars($tourData['place']) ?>">
                </div>
                <div class="col-12 col-sm-3 mb-2">
                    <input type="text" class="form-control" name="tour_ticket" placeholder="Lien(s) Ticket (optionnel, séparés par virgule)" value="<?= htmlspecialchars($tourData['ticket']) ?>">
                    <small class="text-secondary">Pour plusieurs liens : séparez par une virgule</small>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="fa-brands fa-facebook"></i>Facebook</label>
                <input type="text" class="form-control" name="facebook" placeholder="Lien ou @..." value="<?= htmlspecialchars($artist['facebook']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa-brands fa-instagram"></i>Instagram</label>
                <input type="text" class="form-control" name="instagram" placeholder="Lien ou @..." value="<?= htmlspecialchars($artist['instagram']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa-brands fa-tiktok"></i>TikTok</label>
                <input type="text" class="form-control" name="tiktok" placeholder="Lien ou @..." value="<?= htmlspecialchars($artist['tiktok']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fab fa-twitter"></i>X (ex Twitter)</label>
                <input type="text" class="form-control" name="twitter" placeholder="Lien ou @..." value="<?= htmlspecialchars($artist['twitter']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa-brands fa-youtube"></i>YouTube</label>
                <input type="text" class="form-control" name="youtube" placeholder="Lien de chaîne" value="<?= htmlspecialchars($artist['youtube']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa-brands fa-threads"></i>Threads</label>
                <input type="text" class="form-control" name="thread" placeholder="Lien ou @..." value="<?= htmlspecialchars($artist['thread']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Biographie</label>
                <textarea class="form-control" name="bio" rows="5"><?= htmlspecialchars($artist['bio']) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Nouveau mot de passe <span class="text-secondary">(optionnel)</span></label>
                <input type="password" class="form-control" name="password" autocomplete="new-password">
            </div>
            <div class="mb-3">
                <label class="form-label">Confirmer le mot de passe</label>
                <input type="password" class="form-control" name="password2" autocomplete="new-password">
            </div>
            <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-success btn-lg fw-bold">Enregistrer les modifications</button>
                <a href="espace_artiste.php" class="btn btn-link text-warning">Retour espace artiste</a>
            </div>
        </form>
    </div>
    <?php include 'footer_artiste.html'; ?>
</div>
<script>
function previewAvatar(input) {
    if(input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarImg').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>
