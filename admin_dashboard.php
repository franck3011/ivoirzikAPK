<?php
session_start();
// Les identifiants admin
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'Diawara00@');

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_dashboard.php');
    exit;
}

// Vérifie login
if (!isset($_SESSION['is_admin'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user'], $_POST['password'])) {
        if ($_POST['user'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
            $_SESSION['is_admin'] = true;
            header('Location: admin_dashboard.php');
            exit;
        } else {
            $login_error = "Identifiants incorrects.";
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
      <meta charset="UTF-8">
      <title>Connexion Admin | IvoireZik</title>
      <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
      <style>
        body { background:#191b1f; color:#fff; display:flex; min-height:100vh; align-items:center; justify-content:center;}
        .login-box { background:#fff; color:#222; border-radius:13px; box-shadow:0 6px 28px #0002; padding:2.3rem 2rem; min-width:290px;}
        .login-box h2 { font-weight:bold; margin-bottom:1.4rem;}
      </style>
    </head>
    <body>
      <form class="login-box" method="post">
        <h2>Admin Dashboard</h2>
        <?php if (!empty($login_error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($login_error) ?></div>
        <?php endif; ?>
        <div class="mb-3">
          <label for="user" class="form-label">Utilisateur</label>
          <input type="text" name="user" id="user" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Mot de passe</label>
          <input type="password" name="password" id="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-warning w-100">Se connecter</button>
      </form>
    </body>
    </html>
    <?php
    exit;
}
?>

<!-- ... LE RESTE DE TON CODE HTML/PHP CI-DESSOUS (inchangé) ... -->
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard | IvoireZik</title>
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <style>
    body { background: #15171a; color: #f5f5f5; }
    .admin-sidebar {
      background: #191b1f; min-height: 100vh; padding: 38px 18px 0 18px;
      border-right: 1px solid #282a2d;
    }
    .admin-sidebar .nav-link {
      color: #fff; font-weight: 500; margin-bottom: 8px; border-radius: 8px;
      transition: background .12s, color .12s;
    }
    .admin-sidebar .nav-link.active, .admin-sidebar .nav-link:hover {
      background: #ff8c00; color: #222;
    }
    .admin-main { padding: 30px 32px 32px 32px; min-height: 90vh; }
    @media (max-width: 900px) {
      .admin-sidebar { min-height: auto; }
      .admin-main { padding: 22px 8px; }
    }
  </style>
</head>
<body>
  <div class="container-fluid">
    <div class="row">
      <!-- Sidebar -->
      <nav class="col-md-2 admin-sidebar d-flex flex-column">
        <h3 class="mb-4" style="color:#ff8c00;font-weight:bold;">IvoireZik Admin</h3>
        <ul class="nav flex-column" id="admin-menu">
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_artists" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_artists' ? 'active' : '' ?>">
              Artistes
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_musics_pending" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_musics_pending' ? 'active' : '' ?>">
              Musiques en attente
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_musics_artist" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_musics_artist' ? 'active' : '' ?>">
              Musiques artistes
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_vs" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_vs' ? 'active' : '' ?>">
              Duel VS
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_events" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_events' ? 'active' : '' ?>">
              Événements
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_blog" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_blog' ? 'active' : '' ?>">
              Blog
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_pub_manager" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_pub_manager' ? 'active' : '' ?>">
              Publicités
            </a>
          </li>
          <li class="nav-item">
            <a href="admin_dashboard.php?admin=admin_competition" class="nav-link <?= ($_GET['admin'] ?? '') === 'admin_competition' ? 'active' : '' ?>">
              Compétition
            </a>
          </li>
        </ul>
        <a href="admin_dashboard.php?logout=1" class="btn btn-danger mt-3">Déconnexion</a>
        <a href="index.php" class="btn btn-secondary mt-4">Retour au site</a>
      </nav>
      <!-- Main Content -->
      <main class="col-md-10 ms-sm-auto admin-main" id="admin-content">
        <?php
        // Routage vers la bonne page selon ?admin=xxxx
        if (isset($_GET['admin'])) {
          $admin = $_GET['admin'];
          switch ($admin) {
            case 'admin_artists':
              if (file_exists('admin_ajax_artists.php')) include 'admin_ajax_artists.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_artists.php</b> manquant.</div>";
              break;
            case 'admin_musics_pending':
              if (file_exists('admin_musics_pending.php')) include 'admin_musics_pending.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_musics_pending.php</b> manquant.</div>";
              break;
            case 'admin_musics_artist':
              if (file_exists('admin_ajax_musics_artist.php')) include 'admin_ajax_musics_artist.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_musics_artist.php</b> manquant.</div>";
              break;
            case 'admin_vs':
              if (file_exists('admin_ajax_vs.php')) include 'admin_ajax_vs.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_vs.php</b> manquant.</div>";
              break;
            case 'admin_events':
              if (file_exists('admin_ajax_events.php')) include 'admin_ajax_events.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_events.php</b> manquant.</div>";
              break;
            case 'admin_blog':
              if (file_exists('admin_ajax_blog.php')) include 'admin_ajax_blog.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_blog.php</b> manquant.</div>";
              break;
            case 'admin_pub_manager':
              if (file_exists('admin_ajax_pub_manager.php')) include 'admin_ajax_pub_manager.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_pub_manager.php</b> manquant.</div>";
              break;
            case 'admin_competition':
              if (file_exists('admin_ajax_competition.php')) include 'admin_ajax_competition.php';
              else echo "<div class='alert alert-danger mt-4'>Fichier <b>admin_ajax_competition.php</b> manquant.</div>";
              break;
            default:
              echo "<div style='text-align:center;margin-top:80px;'><h2>Bienvenue sur le Dashboard Admin</h2><p>Choisissez une section dans le menu à gauche.</p></div>";
          }
        } else {
          // Accueil du dashboard si rien de sélectionné
          ?>
          <div style="text-align:center;margin-top:80px;">
            <h1><strong>Bienvenue sur le Dashboard Admin</strong></h1>
            <p>Choisissez une section dans le menu à gauche.</p>
          </div>
        <?php } ?>
      </main>
    </div>
  </div>
</body>
</html>
