<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['artist_id'])) exit(json_encode(['html'=>'<div class="text-center text-danger">Session expirée.</div>', 'pagination'=>'']));

$perPage = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$artist_id = $_SESSION['artist_id'];

$where = "artist_id = ?";
$params = [$artist_id];
if ($q !== '') {
    $where .= " AND title LIKE ?";
    $params[] = '%'.$q.'%';
}

// Compter total filtré
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM musics WHERE $where");
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $perPage);
$offset = ($page-1)*$perPage;

// Musiques filtrées
$stmt = $pdo->prepare("SELECT * FROM musics WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
$params[] = $perPage;
$params[] = $offset;
$stmt->execute($params);
$musics = $stmt->fetchAll();

$html = '';
if ($musics) {
    foreach($musics as $music) {
        $html .= '<div class="music-item">
            <img class="music-cover" src="'.htmlspecialchars($music['cover'] ?: 'assets/img/default_cover.jpg').'" alt="cover">
            <div class="music-meta">
                <div class="music-title">'.htmlspecialchars($music['title']).'</div>
                <div style="display:flex;gap:16px;align-items:center;">
                    <span class="music-sub">'.number_format($music['play_count']).' écoutes</span>
                    <span class="music-downloads">'.number_format($music['download_count']).' téléchargements</span>
                </div>
            </div>
            <button class="play-btn"
                onclick="launchStickyPlayer('.
                    json_encode($music['file']).','.
                    json_encode($music['cover'] ?: 'assets/img/default_cover.jpg').','.
                    json_encode($music['title']).','.
                    json_encode($_SESSION['artist_name'] ?? ''). // à corriger si besoin
                ')">
                <i class="fa fa-play"></i>
            </button>
        </div>';
    }
} else {
    $html = '<div class="text-center text-muted" style="color:#222 !important;">Aucune musique trouvée.</div>';
}

// Pagination AJAX
$pagination = '';
if ($totalPages > 1) {
    $pagination .= '<ul class="pagination justify-content-center">';
    for($i=1;$i<=$totalPages;$i++) {
        $active = ($i == $page) ? ' active' : '';
        $pagination .= '<li class="page-item'.$active.'"><a class="page-link" href="#">'.$i.'</a></li>';
    }
    $pagination .= '</ul>';
}
header('Content-Type: application/json');
echo json_encode(['html'=>$html, 'pagination'=>$pagination]);
