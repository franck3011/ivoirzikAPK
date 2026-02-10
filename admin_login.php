<?php
session_start();

// METS TON MOT DE PASSE ICI
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'Diawara00@');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    if ($user === ADMIN_USER && $pass === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin_musics_pending.php');
        exit;
    } else {
        $error = "Identifiants invalides.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion Admin</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body { background: #19191d; color: #fff; }
        .login-container { max-width: 360px; margin: 90px auto; background: #22232a; padding: 36px 30px 32px 30px; border-radius: 14px; box-shadow: 0 8px 40px #0007; }
        h2 { color: #ff8c00; margin-bottom: 18px; text-align:center;}
        .form-control { margin-bottom: 13px;}
        .btn { width: 100%; }
    </style>
</head>
<body>
<div class="login-container">
    <h2>Admin Login</h2>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
        <input class="form-control" type="text" name="username" placeholder="Utilisateur" required autofocus>
        <input class="form-control" type="password" name="password" placeholder="Mot de passe" required>
        <button class="btn btn-warning" type="submit">Connexion</button>
    </form>
</div>
</body>
</html>
