<?php
require_once __DIR__.'/config.php';
session_start();

if (isset($_SESSION['artist_id'])) {
    header('Location: espace_artist.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM artists WHERE name = ?");
    $stmt->execute([$user]);
    $artist = $stmt->fetch();
    if ($artist && password_verify($pass, $artist['password'])) {
        $_SESSION['artist_id'] = $artist['id'];
        $_SESSION['artist_name'] = $artist['name'];
        header('Location: espace_artist.php'); exit;
    } else {
        $error = "Identifiants invalides.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Connexion artiste</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
</head>
<body class="bg-dark text-light">
<div class="container mt-5">
    <h2>Connexion Artiste</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label>Pseudo ou nom d'artiste</label>
            <input type="text" name="username" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Mot de passe</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button class="btn btn-warning" type="submit">Connexion</button>
    </form>
</div>
</body>
</html>
