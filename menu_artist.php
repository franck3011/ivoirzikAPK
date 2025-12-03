<?php
if (!isset($artist)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once 'config.php';
    $stmt = $pdo->prepare("SELECT * FROM artists WHERE id = ?");
    $stmt->execute([$_SESSION['artist_id']]);
    $artist = $stmt->fetch();
}
?>
<nav class="menu-artist">
    <div class="artist-menu-profile text-center mb-2">
        <img src="<?= htmlspecialchars($artist['img_url'] ?: 'assets/img/default_avatar.png') ?>"
             alt="Profil" class="menu-avatar">
        <div class="artist-menu-name mt-2">
            <?= htmlspecialchars($artist['name']) ?>
        </div>
    </div>
    <!-- BOUTON ACCUEIL sous le profil -->
    <a href="index.php" <?= basename($_SERVER['PHP_SELF'])=='index.php'?'class="active"':'' ?> style="margin-bottom:8px;">
        <i class="fa fa-home"></i> <span class="menu-label">Accueil</span>
    </a>
    <a href="espace_artiste.php" <?= basename($_SERVER['PHP_SELF'])=='espace_artiste.php'?'class="active"':'' ?>>
        <i class="fa fa-gauge"></i> <span class="menu-label">Dashboard</span>
    </a>
    <a href="profil.php?id=<?= $artist['id'] ?>" <?= basename($_SERVER['PHP_SELF'])=='profil.php'?'class="active"':'' ?>>
        <i class="fa fa-user"></i> <span class="menu-label">Profil</span>
    </a>
    <a href="edit_profil_artist.php" <?= basename($_SERVER['PHP_SELF'])=='edit_profil_artist.php'?'class="active"':'' ?>>
        <i class="fa fa-edit"></i> <span class="menu-label">Editer profil</span>
    </a>
    <a href="upload_music_artist.php" <?= basename($_SERVER['PHP_SELF'])=='upload_music_artist.php'?'class="active"':'' ?>>
        <i class="fa fa-upload"></i> <span class="menu-label">Ajouter musique</span>
    </a>
    <a href="mes_musics_artist.php" <?= basename($_SERVER['PHP_SELF'])=='mes_musics_artist.php'?'class="active"':'' ?>>
        <i class="fa fa-music"></i> <span class="menu-label">Mes musiques</span>
    </a>
    <a href="stats_artist.php" <?= basename($_SERVER['PHP_SELF'])=='stats_artist.php'?'class="active"':'' ?>>
        <i class="fa fa-chart-bar"></i> <span class="menu-label">Statistiques</span>
    </a>
    <a href="logout_artist.php">
        <i class="fa fa-sign-out-alt"></i> <span class="menu-label">Déconnexion</span>
    </a>
</nav>

<style>
.menu-artist {
    position: fixed; left: 0; top: 0; 
    width: 219px;
    background: #202125; color: #fff;
    border-right: 2px solid #232528; z-index: 9999999;
    padding-top: 0;
    display: flex; flex-direction: column; align-items: flex-start;
}
.artist-menu-profile {
    width: 100%;
    margin-bottom: 14px;
    padding: 34px 0 12px 0;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    padding-left: 22px;
}
.menu-avatar {
    width: 80px !important;
    height: 80px !important;
    object-fit: cover;
    border-radius: 50%;
    background: transparent;
    margin-bottom: 7px;
}
.artist-menu-name {
    margin-bottom: 0px;
    font-size: 1em;
    color: #a39b9b;
    word-break: break-all;
    font-weight: 600;
    text-align: left;
    width: 100%;
}
.menu-artist a {
    color: #eee; text-decoration: none; font-weight: 500;
    padding: 12px 0 12px 22px;
    display: flex; align-items: center;
    transition: background .18s; border-left: 4px solid transparent;
    width: 100%;
    font-size: 1.03em;
    box-sizing: border-box;
}
.menu-artist a i {
    margin-right: 13px;
    font-size: 1.32em;
}
.menu-label { display:inline; }
.menu-artist a.active, .menu-artist a:hover {
    background: #232528; color: #25c56e; border-left: 4px solid #25c56e;
}
@media (max-width:900px){
    .menu-artist{width:52px!important;padding:0;align-items:center;}
    .artist-menu-profile { padding-top:7px; padding-left:0;}
    .menu-avatar { width:34px !important; height:34px !important; }
    .artist-menu-name { display:none !important; }
    .menu-artist a {
        padding:14px 0 14px 0 !important; text-align:center; border-left:0; border-bottom:2px solid #191b1e;
        width:100%;
        font-size:1.13em;
        justify-content: center;
    }
    .menu-artist a i { margin-right:0; }
    .menu-label { display: none !important; }
    .menu-artist a.active, .menu-artist a:hover { border-left:0; border-bottom:2px solid #25c56e; }
}
</style>
