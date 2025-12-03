<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['artist_id'])) {
    header('Location: login_artist.php');
    exit;
}

// Fonction format court
function formatNumberShort($n) {
    $n = intval($n);
    if ($n >= 1000000000) return round($n/1000000000,1).'B';
    if ($n >= 1000000)   return round($n/1000000,1).'M';
    if ($n >= 1000)      return round($n/1000,1).'K';
    return $n;
}

// Infos artiste
$stmt = $pdo->prepare("SELECT * FROM artists WHERE id = ?");
$stmt->execute([$_SESSION['artist_id']]);
$artist = $stmt->fetch();
if (!$artist) exit("Artiste non trouvé.");

// Stats musiques
$stmt2 = $pdo->prepare("SELECT COUNT(*) as total, COALESCE(SUM(play_count),0) as plays, COALESCE(SUM(downloads),0) as downloads FROM musics WHERE artist_id = ?");
$stmt2->execute([$_SESSION['artist_id']]);
$stats = $stmt2->fetch();

// PAGINATION
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Musiques paginées
$stmt3 = $pdo->prepare("
    SELECT m.*
    FROM musics m
    WHERE artist_id = ?
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt3->bindValue(1, $_SESSION['artist_id'], PDO::PARAM_INT);
$stmt3->bindValue(2, $perPage, PDO::PARAM_INT);
$stmt3->bindValue(3, $offset, PDO::PARAM_INT);
$stmt3->execute();
$musics = $stmt3->fetchAll(PDO::FETCH_ASSOC);

// Pagination
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM musics WHERE artist_id = ?");
$stmtCount->execute([$_SESSION['artist_id']]);
$totalMusics = $stmtCount->fetchColumn();
$totalPages = ceil($totalMusics / $perPage);

function renderStatusBadge($status) {
    if ($status === "pending") {
        return '<span class="badge bg-warning text-dark" style="font-size:0.76em; margin-left:6px; background:red !important;color:#fff !important;">En cours de vérification</span>';
    }
    if ($status === "active") {
        return '<span class="badge bg-success" style="font-size:0.76em; margin-left:6px;">Validé</span>';
    }
    if ($status === "refused") {
        return '<span class="badge bg-danger" style="font-size:0.76em; margin-left:6px;">Refusé</span>';
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon espace artiste - Ivoire Zik</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"/>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        body { background: #181818; color: #eee; }
        .main-flex { display: flex; align-items: flex-start; width: 100vw; min-height: 100vh; }
        .menu-col { width: 220px; min-width: 160px; }
        .dashboard-container {
            width: 70vw; max-width: 900px;
            margin: 36px auto 0 auto; padding: 0 20px;
            display: flex; flex-direction: column;
        }

        .artist-avatar { width:62px;height:62px;border-radius:50%;object-fit:cover;box-shadow:0 2px 10px #0003; }
        .stats-row { display:flex; gap:12px; margin-bottom:20px; margin-top:8px;}
        .stat-card { flex:1; background:#232323; border-radius:11px; padding:12px 0; text-align:center; }
        .stat-card h4 { color:#ffbe3e; font-size:1.25em; margin-bottom:2px; font-weight:700;}
        .stat-card .label { color:#222; background:#ffbe3e; font-size:.93em; border-radius:6px; padding:2px 7px;}

        .music-list-section {
            background:#222328; border-radius:15px; padding:17px 12px 12px 12px;
            box-shadow:0 3px 16px #0002; margin:0 auto 0 0; width:100%;
        }
        .music-list-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:11px;}
        .music-list-title { color:#000; background:#FFBE3E; font-size:1.1em; font-weight:700; border-radius:6px; display:inline-block; padding:2px 12px; }
        .search-bar { margin-left: 14px; }
        .search-bar input[type="text"] {
            border:1.5px solid #ececec; border-radius:7px; padding:6px 14px; font-size:1em; width:300px; background:#fff; color:#111; outline:none;height: 35px;
        }
        .music-list-scroll { max-height:800px; overflow-y:auto; padding-right:3px; }
        .music-card {
            background: #fff; border-radius: 17px; margin-bottom: 13px; box-shadow: 0 2px 12px #0002;
            padding: 7px 21px 0px 16px; display: flex; flex-direction: column; min-width:0; max-width:100%;
        }

        .music-header-row {
            display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 2px; gap:8px;
        }
        .music-title { font-size:1.15em; font-weight:800; color:#ff9800; line-height:1.12;}
        .music-main-row {
            display:flex; align-items:center; gap:17px; padding-top:0; min-height: 55px;
        }

        .music-cover-wrap { position: relative; display: flex; align-items:center; justify-content:center; min-width: 54px;}
        .music-cover {
            width: 48px; height: 48px; border-radius: 50%; background: #eee; border: 2px solid #ffbe3e; object-fit:cover; transition: box-shadow .13s, border .14s, filter .16s;
            cursor:pointer;
        }
        .music-card.playing .music-cover {
            animation: spin 1.2s linear infinite;
            border: 2px solid #e53935;
            box-shadow: 0 0 0 6px #e5393510, 0 0 20px #e5393540;
        }
        @keyframes spin { 0% { transform: rotate(0deg);} 100% { transform: rotate(360deg);} }

        .bar-wrap {
            flex:1 1 auto; height: 10px; background: #1a1a1a; border-radius: 5px; position: relative; display: flex; align-items: center; min-width:100px; margin-right:0;
            margin-left:8px; margin-right:7px;
        }
        .bar-progress {
            height:100%; background:#e53935; border-radius:5px; transition: width .16s; position: absolute; left:0; top:0; z-index:1;
        }
        .player-time {
            font-size: 1em; color: #888; min-width: 48px; margin-left: 10px; text-align: right; display: flex; align-items: center;
        }
        .music-actions-inline {
            display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-left: 13px; justify-content: flex-end; width: auto; position: relative; z-index: 1;
        }

        .icon-notif { position: relative; display: flex; align-items:center;}
        .downloadcount-badge {
            font-weight:bold; color:#181818; margin-left:7px; font-size:1.10em;
        }
        .playcount-badge {
            font-weight:bold; color:#181818; margin-left:7px; font-size:1.10em;
        }
        .download-btn { display:none !important; }
        .badge { font-weight:600; vertical-align:middle; }

        @media (max-width:900px) {
            .music-header-row { flex-direction: column; gap: 2px; }
            .music-main-row { flex-direction: column; gap:8px; align-items: stretch; }
            .music-actions-inline { margin-left:0; justify-content: space-between; }
        }
        @media (max-width:600px) {
            .main-flex { flex-direction: column; align-items: stretch; width:100%; }
            .menu-col { width:100%; min-width:0; }
            .dashboard-container { width:100%; max-width:none; margin:16px 0 0 0; padding:0 10px 24px; }
            .stats-row { flex-direction: column; }

            .music-list-section { padding:9px 0 7px 0; }
            .music-card { padding:10px 3vw 7px 3vw; }

            .music-list-header { flex-direction:column; align-items:stretch; gap:6px; }
            .search-bar { margin-left:0; width:100%; }
            .search-bar input[type="text"] { width:100%; }

            /* Carte musique en mobile : cover en haut à gauche, barre pleine largeur, actions en bas */
            .music-main-row {
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
            }
            .music-cover-wrap {
                align-self: flex-start;
            }
            .bar-wrap {
                margin-left: 0;
                margin-right: 0;
            }
            .player-time {
                align-self: flex-end;
                margin-left: 0;
            }
            .music-actions-inline {
                margin-left: 0;
                justify-content: flex-start;
                gap: 14px;
            }
            display:flex; align-items:center; justify-content:flex-end;
        }
        .mobile-menu-btn {
            border:none; background:#ffbe3e; color:#000; border-radius:8px;
            width:40px; height:32px; display:flex; align-items:center; justify-content:center;
            cursor:pointer; box-shadow:0 2px 6px #0005;
        }
        .mobile-menu-panel {
            display:none;
            background:#222328;
            border-radius:12px;
            box-shadow:0 6px 18px #000a;
            padding:8px 10px;
        }
        .mobile-menu-panel.open { display:block; }

        /* Version mobile : menu via icône, dashboard centré comme une seule carte */
        @media (max-width:991.98px) {
            .main-flex { align-items: center; }
            .menu-col { display:none; }

            /* Forcer le menu à ne plus être fixé à gauche sur mobile */
            .menu-artist {
                position: relative !important;
                left: auto !important;
                top: auto !important;
                width: 100% !important;
                border-right: none !important;
                padding-top: 0 !important;
                background: transparent !important;
            }
            /* Cacher la version latérale (dans .menu-col) */
            .menu-col .menu-artist { display:none !important; }

            /* Ajuster le rendu dans le panneau déroulant */
            .mobile-menu-panel .artist-menu-profile {
                padding: 4px 10px 4px 10px;
                align-items: flex-start;
            }
            /* Cacher la photo de profil dans le menu déroulant */
            .mobile-menu-panel .menu-avatar {
                display:none !important;
            }
            /* Icône cachée, titre visible dans le dépliant */
            .mobile-menu-panel .menu-artist a i {
                display:none !important;
            }
            .mobile-menu-panel .menu-label {
                display:block !important;
                width:100% !important;
                text-align:center !important;
            }
            .mobile-menu-panel .menu-artist a {
                padding: 10px 14px !important;
                border-left: 0 !important;
                border-bottom: 1px solid #191b1e !important;
                justify-content: center !important;
                width:100% !important;
                box-sizing:border-box;
            }

            /* Icône menu dans l'angle droit de l'écran */
            .mobile-menu-bar {
                display:flex;
                position: fixed;
                top: 8px;
                right: 8px;
                width: auto;
                max-width: none;
                padding: 0;
                z-index: 1100;
                justify-content: flex-end;
            }

            /* Panneau déroulant sous l'icône (≈80% de largeur écran) */
            .mobile-menu-panel {
                position: fixed;
                top: 48px;
                right: 10%;
                width: 80%;
                max-height: 70vh;
                overflow-y: auto;
                z-index: 1090;
            }

            .dashboard-container { max-width:520px; margin:24px auto 32px auto; }
            .stats-row { flex-direction: column; }
        }

        /* Desktop large : menu à gauche, dashboard à droite en deux colonnes */
        @media (min-width:992px) {
            .main-flex { flex-direction: row; align-items: flex-start; }
            .menu-col { display:block; width: 220px; min-width: 160px; }
            .dashboard-container {
                max-width: none;
                width: 70vw;
                margin: 24px auto 32px auto; padding: 0 16px 32px;
            }
            .stats-row { flex-direction: row; }
        }

        /* Ajouts pour la pagination */
        .pagination { margin-top: 20px; }
        .page-item.active .page-link {
            background-color: #ffbe3e;
            border-color: #ffbe3e;
            color: #000;
        }
        .page-link {
            color: #ffbe3e;
            background-color: #232323;
            border: 1px solid #444;
        }
        .page-link:hover {
            background-color: #333;
            color: #ffd27e;
        }
    </style>
</head>
<body>
<div class="main-flex">
    <div class="menu-col d-lg-block d-none">
        <?php include 'menu_artist.php'; ?>
    </div>
    <div class="dashboard-container">
        <div class="mobile-menu-bar d-lg-none">
            <button class="mobile-menu-btn" id="mobile-menu-toggle" aria-label="Ouvrir le menu">
                <i class="fa fa-bars"></i>
            </button>
        </div>
        <div class="mobile-menu-panel d-lg-none" id="mobile-menu-panel">
            <?php include 'menu_artist.php'; ?>
        </div>

        <div class="d-flex align-items-center mb-2" style="padding-left:6px;">
            <img src="<?= htmlspecialchars($artist['img_url'] ?: 'assets/img/default_avatar.png') ?>" class="artist-avatar me-2" alt="Avatar">
            <div>
                <div style="color:#fff; font-weight:600;"><?= htmlspecialchars($artist['name']) ?></div>
                <div class="text-muted" style="color: #fff !important; font-size:.99em;">Membre depuis <?= date('d/m/Y', strtotime($artist['created_at'])) ?></div>
            </div>
        </div>
        <div class="stats-row">
            <div class="stat-card">
                <h4 id="global-total-music"><?= formatNumberShort($stats['total']) ?></h4>
                <div class="label">Musiques</div>
            </div>
            <div class="stat-card">
                <h4 id="global-play-count"><?= formatNumberShort($stats['plays']) ?></h4>
                <div class="label">Écoutes</div>
            </div>
            <div class="stat-card">
                <h4 id="global-download-count"><?= formatNumberShort($stats['downloads']) ?></h4>
                <div class="label">Téléchargements</div>
            </div>
        </div>
        <div class="music-list-section">
            <div class="music-list-header">
                <div class="music-list-title"><i class="fa fa-music"></i> Mes musiques publiées</div>
                <form method="get" class="search-bar" onsubmit="return false;">
                    <input type="text" name="q" id="music-search" placeholder="Rechercher...">
                </form>
            </div>
            <div class="music-list-scroll" id="music-list-ajax">
                <?php if ($musics): ?>
                    <?php foreach ($musics as $music): ?>
                        <div class="music-card" data-id="<?= $music['id'] ?>">
                            <div class="music-header-row">
                                <div class="music-title">
                                    <?= htmlspecialchars($music['title']) ?>
                                    <?= renderStatusBadge($music['status']) ?>
                                </div>
                            </div>
                            <div class="music-main-row">
                                <div class="music-cover-wrap">
                                    <img class="music-cover" src="<?= htmlspecialchars($music['cover'] ?: 'assets/img/default_cover.jpg') ?>" data-src="<?= htmlspecialchars($music['file']) ?>" alt="cover" tabindex="0">
                                </div>
                                <div class="bar-wrap">
                                    <div class="bar-progress" style="width:0%"></div>
                                </div>
                                <span class="player-time">0:00</span>
                                <div class="music-actions-inline">
                                    <!-- Téléchargements -->
                                    <span class="icon-notif" style="margin-right:20px;">
                                        <i class="fas fa-download" style="color:#25c56e;font-size:1.35em;cursor:pointer;"></i>
                                        <span class="downloadcount-badge"><?= formatNumberShort($music['downloads'] ?? 0) ?></span>
                                        <button class="download-btn" data-id="<?= $music['id'] ?>" data-src="<?= htmlspecialchars($music['file']) ?>" title="Télécharger"></button>
                                    </span>
                                    <!-- Écoutes -->
                                    <span class="icon-notif">
                                        <i class="fa-solid fa-headphones-simple"></i>
                                        <span class="playcount-badge"><?= formatNumberShort($music['play_count'] ?? 0) ?></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted" style="color:#222 !important;">Pas encore de musiques publiées.</div>
                <?php endif ?>
            </div>
            <!-- Pagination -->
            <nav id="pagination-ajax">
                <?php if ($totalPages > 1): ?>
                    <ul class="pagination justify-content-center">
                        <?php for($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item<?= ($i == $page) ? ' active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor ?>
                    </ul>
                <?php endif ?>
            </nav>
        </div>
    </div>
</div>

<script>
// Script de lecture audio inspiré de musique.php
document.addEventListener('DOMContentLoaded', function () {
    let covers = document.querySelectorAll('.music-cover');
    let audios = [];
    let playCountTimeout = null;
    
    covers.forEach(function(cover, i) {
        let file = cover.getAttribute('data-src');
        let audio = new Audio(file);
        audio.preload = 'none';
        audios.push(audio);
        let bar = cover.closest('.music-card').querySelector('.bar-progress');
        let timeText = cover.closest('.music-card').querySelector('.player-time');
        let card = cover.closest('.music-card');
        
        function playPause() {
            audios.forEach((a, j) => {
                if(a !== audio) {
                    a.pause();
                    a.currentTime = 0;
                    let otherCard = covers[j].closest('.music-card');
                    if (otherCard) otherCard.classList.remove('playing');
                    let otherBar = covers[j].closest('.music-card').querySelector('.bar-progress');
                    if (otherBar) otherBar.style.width = '0%';
                    let otherTime = covers[j].closest('.music-card').querySelector('.player-time');
                    if (otherTime) otherTime.textContent = '0:00';
                }
            });
            
            if(audio.paused){
                audio.play();
                card.classList.add('playing');
            } else {
                audio.pause();
                card.classList.remove('playing');
            }
        }
        
        cover.addEventListener('click', playPause);
        cover.addEventListener('keypress', function(e) {
            if(e.key === " " || e.key === "Enter") playPause();
        });
        
        audio.addEventListener('timeupdate', function() {
            let percent = (audio.currentTime / (audio.duration || 1)) * 100;
            if (bar) bar.style.width = percent + "%";
            let min = Math.floor(audio.currentTime/60);
            let sec = Math.floor(audio.currentTime%60);
            if (timeText) timeText.textContent = min + ':' + (sec<10?'0':'') + sec;
        });
        
        audio.addEventListener('ended', function(){
            card.classList.remove('playing');
            if (bar) bar.style.width = '0%';
            if (timeText) timeText.textContent = '0:00';
        });
        
        let barWrap = card.querySelector('.bar-wrap');
        if(barWrap) {
            barWrap.addEventListener('click', function(e){
                let rect = barWrap.getBoundingClientRect();
                let x = (e.clientX - rect.left) / barWrap.offsetWidth;
                audio.currentTime = x * (audio.duration || 0);
            });
        }
    });
});

// Menu mobile toggle (ouvre/ferme le panneau uniquement)
const mobileToggle = document.getElementById('mobile-menu-toggle');
const mobilePanel = document.getElementById('mobile-menu-panel');
if (mobileToggle && mobilePanel) {
    mobileToggle.addEventListener('click', function () {
        mobilePanel.classList.toggle('open');
    });
}

// Fonction de recherche
document.getElementById('music-search').addEventListener('input', function() {
    let term = this.value.trim().toLowerCase();
    let cards = document.querySelectorAll('.music-card');
    
    cards.forEach(function(card) {
        let title = card.querySelector('.music-title').textContent.toLowerCase();
        let status = card.querySelector('.badge') ? card.querySelector('.badge').textContent.toLowerCase() : '';
        
        if (title.includes(term) || status.includes(term)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
});
</script>
<?php include 'footer_artiste.html'; ?>
</body>
</html>