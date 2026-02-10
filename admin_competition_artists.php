<?php
require_once __DIR__ . '/config.php';

// Mot de passe ADMIN
$ADMIN_PASSWORD = 'Diawara00@';
session_start();
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}
if (!isset($_SESSION['is_admin'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adminpass'])) {
        if ($_POST['adminpass'] === $ADMIN_PASSWORD) {
            $_SESSION['is_admin'] = true;
            header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
            exit;
        } else {
            $login_error = "Mot de passe incorrect";
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Connexion admin – Gestion compétition</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"/>
        <style>
            body { background:#232326; color:#fff; min-height:100vh; display:flex; justify-content:center; align-items:center;}
            .login-box { background:#fff; color:#222; border-radius:14px; box-shadow:0 6px 28px rgba(0,0,0,0.14); padding:2.5rem 2rem; min-width:280px;}
            .login-box h2 { font-weight:bold; margin-bottom:1.7rem;}
        </style>
    </head>
    <body>
        <form class="login-box" method="post">
            <h2>Authentification admin_competition_artists</h2>
            <?php if (!empty($login_error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($login_error) ?></div>
            <?php endif; ?>
            <div class="mb-3">
                <label for="adminpass" class="form-label">Mot de passe</label>
                <input type="password" name="adminpass" id="adminpass" class="form-control" required autofocus autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary w-100">Se connecter</button>
        </form>
    </body>
    </html>
    <?php
    exit;
}

// Gestion artistes compétition
$stmt = $pdo->query("SELECT id, name FROM artists ORDER BY name");
$artists = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt2 = $pdo->query("SELECT artist_id FROM competition_artists");
$in_competition = array_column($stmt2->fetchAll(PDO::FETCH_ASSOC), 'artist_id');

if (!empty($_POST['add_artist_id'])) {
    $artist_id = intval($_POST['add_artist_id']);
    if (!in_array($artist_id, $in_competition)) {
        $stmt = $pdo->prepare("INSERT INTO competition_artists (artist_id) VALUES (?)");
        $stmt->execute([$artist_id]);
        header("Location: admin_competition_artists.php"); exit;
    }
}

if (!empty($_GET['remove'])) {
    $to_remove = intval($_GET['remove']);
    $pdo->prepare("DELETE FROM competition_artists WHERE artist_id = ?")->execute([$to_remove]);
    header("Location: admin_competition_artists.php"); exit;
}

$stmt3 = $pdo->query("SELECT a.* FROM artists a
    INNER JOIN competition_artists c ON a.id = c.artist_id");
$competition_artists = $stmt3->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des artistes en compétition</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f6fa; }
        .container { max-width: 900px; margin-top: 40px; }
    </style>
</head>
<body>
<a href="?logout=1" class="btn btn-outline-danger" style="position:fixed;top:18px;right:28px;z-index:99;">Déconnexion</a>
<div class="container">
    <h2 class="my-4 text-center">🎤 Artistes en compétition</h2>
    <form method="post" class="row g-3 mb-4 align-items-center">
        <div class="col-auto">
            <select name="add_artist_id" class="form-select" required>
                <option value="">Sélectionner un artiste…</option>
                <?php foreach ($artists as $a): ?>
                    <?php if (!in_array($a['id'], $in_competition)): ?>
                        <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Ajouter à la compétition</button>
        </div>
    </form>

    <table class="table table-hover shadow-sm bg-white rounded">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Artiste</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($competition_artists)): ?>
            <?php foreach ($competition_artists as $idx => $a): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><b><?= htmlspecialchars($a['name']) ?></b></td>
                    <td>
                        <?php if ($a['img_url']): ?>
                            <img src="<?= htmlspecialchars($a['img_url']) ?>" style="max-width:50px;max-height:50px;border-radius:7px;">
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?remove=<?= $a['id'] ?>" class="btn btn-outline-danger btn-sm"
                            onclick="return confirm('Retirer cet artiste de la compétition ?');">
                            Retirer
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="4" class="text-center text-muted">Aucun artiste en compétition pour le moment.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
