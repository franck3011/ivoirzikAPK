<?php
require_once __DIR__.'/admin_auth.php';
require_once __DIR__.'/config.php';

$msg = '';
// Ajouter une pub
if (!empty($_POST['title']) && !empty($_POST['img_url'])) {
    $stmt = $pdo->prepare("INSERT INTO publicites (title, img_url, emplacement) VALUES (?, ?, ?)");
    $stmt->execute([$_POST['title'], $_POST['img_url'], $_POST['emplacement'] ?? 'droite_haut']);
    $msg = "Publicité ajoutée !";
}
// Suppression pub
if (isset($_GET['del'])) {
    $id = intval($_GET['del']);
    $pdo->prepare("DELETE FROM publicites WHERE id=?")->execute([$id]);
    header('Location: pub_manager.php');
    exit;
}
$pubs = $pdo->query("SELECT * FROM publicites ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Publicités</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body{background:#1a1c20;color:#eee;}
        .container{margin-top:60px;}
        h1{color:#ff8c00;}
        table{background:#23232a;}
        th,td{vertical-align:middle;}
    </style>
</head>
<body>
<div class="container">
    <h1>Gestion des publicités</h1>
    <a href="dashboard.php" class="btn btn-secondary mb-4">Retour admin</a>
    <?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <form method="post" class="mb-4 row g-2 align-items-center">
        <div class="col-md-4"><input name="title" class="form-control" placeholder="Titre pub" required></div>
        <div class="col-md-5"><input name="img_url" class="form-control" placeholder="Lien image (URL)" required></div>
        <div class="col-md-2">
            <select name="emplacement" class="form-control">
                <option value="gauche_haut">Gauche haut</option>
                <option value="gauche_bas">Gauche bas</option>
                <option value="droite_haut">Droite haut</option>
                <option value="droite_bas">Droite bas</option>
            </select>
        </div>
        <div class="col-md-1"><button type="submit" class="btn btn-success">Ajouter</button></div>
    </form>
    <table class="table table-striped table-bordered">
        <thead><tr><th>ID</th><th>Titre</th><th>Image</th><th>Emplacement</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($pubs as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['title']) ?></td>
                <td><img src="<?= htmlspecialchars($p['img_url']) ?>" style="max-width:80px;max-height:80px;border-radius:6px"></td>
                <td><?= htmlspecialchars($p['emplacement']) ?></td>
                <td>
                    <a href="pub_manager.php?del=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cette pub ?')">Supprimer</a>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
</body>
</html>
