<?php
// admin_auth.php
if(session_status() !== PHP_SESSION_ACTIVE) session_start();
$admin_pass = "Diawara00@"; // MODIFIE ICI

if (!isset($_SESSION['admin_ok'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pass'])) {
        if ($_POST['pass'] === $admin_pass) {
            $_SESSION['admin_ok'] = true;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $err = "Mot de passe incorrect.";
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Admin Login</title>
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
        <style>
            body {background: #19191d; color: #fff;}
            .admin-login-box {max-width: 340px; margin: 100px auto; padding: 22px 20px 18px 20px; background: #232328; border-radius: 14px;}
        </style>
    </head>
    <body>
        <div class="admin-login-box">
            <h3 class="mb-3" style="color:#ff8c00;">Connexion Admin</h3>
            <?php if(!empty($err)) echo '<div class="alert alert-danger">'.$err.'</div>'; ?>
            <form method="post">
                <div class="mb-3">
                    <input type="password" name="pass" class="form-control" placeholder="Mot de passe admin" required autofocus>
                </div>
                <button type="submit" class="btn btn-warning w-100">Se connecter</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
