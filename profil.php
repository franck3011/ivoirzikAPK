<?php
session_start();
require_once 'config.php';

$artist_id = isset($_GET['id']) ? (int)$_GET['id'] : ($_SESSION['artist_id'] ?? 0);
if (!$artist_id) die("Artiste introuvable.");

$stmt = $pdo->prepare("SELECT * FROM artists WHERE id = ?");
$stmt->execute([$artist_id]);
$artist = $stmt->fetch();
if (!$artist) die("Artiste non trouvé.");

$cover  = $artist['cover_url'] ?: 'assets/img/cover_default.jpg';
$avatar = $artist['img_url'] ?: 'assets/img/default_avatar.png';

$stmt = $pdo->prepare("SELECT id, title, cover, duration FROM musics WHERE artist_id=? ORDER BY play_count DESC LIMIT 5");
$stmt->execute([$artist_id]);
$top_tracks = $stmt->fetchAll();

// Correction icônes réseaux sociaux (Twitter/X)
$socials = [
    'facebook'  => ['icon'=>'fa-facebook',  'color'=>'#0866ff'],
    'instagram' => ['icon'=>'fa-instagram', 'color'=>'#e1306c'],
    'tiktok'    => ['icon'=>'fa-tiktok',    'color'=>'#fff'],
    'twitter'   => ['icon'=>'fa-twitter',   'color'=>'#1da1f2'],
    'youtube'   => ['icon'=>'fa-youtube',   'color'=>'#ff0000'],
    'thread'    => ['icon'=>'fa-at',        'color'=>'#fff'],
];

// --- Récupération de la tournée (format JSON ou texte) ---
$tours = [];
if (!empty($artist['tour'])) {
    $try = json_decode($artist['tour'], true);
    if (is_array($try)) $tours = $try;
    else $tours[] = ['date'=>null, 'place'=>$artist['tour'], 'ticket'=>''];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($artist['name']) ?> – Profil Artiste</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body, main { background: #000 !important; }

        /* --- Cover Artist --- */
        .cover-artist {
            min-height: 270px;
            background: url('<?= $cover ?>') center/cover no-repeat;
            position: relative;
        }
        .cover-artist::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,.56);
            z-index: 1;
        }
        .cover-artist-content { position: relative; z-index: 2; }

        @media (max-width: 768px) {
            .cover-artist { min-height: 150px; }
            .artist-avatar { width:68px !important; height:68px !important;}
        }

        /* --- Bloc Tournée --- */
        .tour-block, .card.tour-block {
            background: #18181c !important;
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 18px #0004;
            color: #fff;
        }
        .badge-tour-date {
            background: #FFD600;
            color: #222;
            font-size: 1.1em;
            font-weight: bold;
            border-radius: 7px;
            padding: 4px 15px;
        }
        .tour-location {
            font-size: 1.08em;
            margin-bottom: 7px;
            color: #fff;
        }
        .tour-ticket a {
            font-size: .95em;
            margin-right: 6px;
        }
        .tour-socials { margin-top: 16px; }

        /* Responsive fix */
        .cover-artist-content,
        .row.align-items-center {
            justify-content: center !important;
            align-items: center !important;
            text-align: center;
        }
        .artist-avatar {
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        @media (max-width: 1350px) { .cover-artist { min-height: 200px; } }
        @media (max-width: 1080px) { .cover-artist { min-height: 180px; } }
        @media (max-width: 991.98px) {
            nav.col-auto {
                min-width: 64px !important;
                max-width: 38px !important;
                z-index: 20;
            }
            .cover-artist { min-height: 150px; }
            .cover-artist-content { padding-left: 0 !important; }
            .artist-avatar { width:64px !important; height:64px !important; }
        }
        @media (max-width: 933px) {
            .cover-artist { min-height: 120px; }
            .artist-avatar { width:56px !important; height:56px !important; }
        }
        @media (max-width: 890px) {
            .cover-artist { min-height: 100px; }
            .artist-avatar { width:48px !important; height:48px !important; }
            .tour-block { padding: 10px !important; }
        }
        @media (max-width: 768px) {
            .cover-artist { min-height: 90px; }
            .artist-avatar { width:42px !important; height:42px !important; }
            .tour-block { padding: 8px !important; }
            .cover-artist-content, .row.align-items-center {
                flex-direction: column !important;
                gap: 8px;
                min-height: unset !important;
                align-items: center !important;
                justify-content: center !important;
            }
        }
        @media (max-width: 667px) {
            .cover-artist { min-height: 60px; }
            .artist-avatar { width:38px !important; height:38px !important; }
            .container, .container-fluid {
                padding-left: 2px !important;
                padding-right: 2px !important;
            }
            .tour-block { padding: 5px !important; }
            .cover-artist-content h1 { font-size: 1.1em; }
            .fw-bold.mb-2.fs-2 { font-size: 1.1em !important; }
        }
        @media (max-width: 991.98px) {
            nav.col-auto {
                position: fixed !important;
                left: 0; top: 0; 
                width: 60px !important;
                background: #000 !important;
                z-index: 9999 !important;
                box-shadow: 2px 0 8px #0004;
            }
            .col.px-0 {
                margin-left: 60px !important;
                width: calc(100% - 60px) !important;
            }
        }
        @media (min-width: 992px) {
            nav.col-auto {
                position: sticky !important;
                top: 0;
                height: 100vh !important;
                min-width: 190px !important;
                max-width: 220px !important;
                background: #000 !important;
            }
            .col.px-0 {
                margin-left: 0 !important;
                width: 100% !important;
            }
        }
        .tour-block, .card.tour-block, .row.align-items-center {
            margin-left: auto;
            margin-right: auto;
        }
        .row.g-3 { justify-content: center !important; }
        .tour-socials, .fw-bold.mb-2 {
            text-align: center !important;
            width: 100%;
            display: flex;
            flex-wrap: wrap;
        }
        .tour-ticket { text-align: center; }
        body, html, .container, .container-fluid {
            overflow-x: unset !important;
        }
        @media (max-width: 667px) {
            .row.align-items-center {
                font-size: .95em;
                padding: 2px 0 !important;
            }
            .col-1.col-md-1 { width: 35px !important; padding-right: 0 !important; }
            .col-4.col-md-3 { font-size: .92em !important; }
        }
        .cover-artist .col-8.col-sm-9.col-md-8.ps-3.ps-md-5 {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            justify-content: center !important;
            text-align: left !important;
            gap: 10px;
        }
        .cover-artist .d-flex.flex-wrap.gap-2.mb-2 {
            justify-content: flex-start !important;
            width: 100%;
        }
        .cover-artist .fw-bold.mb-2.fs-2 {
            width: 100%;
            text-align: left !important;
        }
        .cover-artist .col-8.col-sm-9.col-md-8.ps-3.ps-md-5 > div:last-child {
            width: 100%;
            text-align: left !important;
        }
        /* Footer : plus de padding-left, décalage par grille Bootstrap ! */
        .footer-artist {
            background: #191b1e;
            color: #eee;
            border-top: 1.5px solid #232528;
            font-size: 1em;
            margin-top: auto;
            width: 100%;
        }
        .footer-artist a {
            color: #ffbe3e;
            transition: color 0.18s;
        }
        .footer-artist a.text-light:hover,
        .footer-artist a.text-warning:hover {
            color: #25c56e;
            text-decoration: underline;
        }
        .footer-artist .me-2 { margin-right: 18px !important; }
        .footer-artist a:last-child { margin-right: 0 !important; }
        @media (max-width: 600px) {
            .footer-artist { font-size: 0.95em; }
            .footer-artist .me-2 { margin-right: 11px !important; }
        }
    </style>
</head>
<body class="bg-dark text-white">
<div class="container-fluid p-0">
    <div class="row g-0" style="background:#000;">
        <!-- Menu latéral -->
        <nav class="col-auto col-md-2 bg-black d-flex flex-column min-vh-100 p-0">
            <?php include 'menu_artist.php'; ?>
        </nav>
        <!-- Partie principale -->
        <div class="col px-0">
            <!-- COVER AVEC OVERLAY -->
            <div class="cover-artist mb-0 w-100">
                <div class="container cover-artist-content h-100">
                    <div class="row align-items-center h-100" style="min-height: 270px;">
                        <div class="col-4 col-sm-3 col-md-2 d-flex justify-content-center">
                            <img src="<?= htmlspecialchars($avatar) ?>" class="artist-avatar rounded-circle border border-3 border-white shadow" style="width:110px;height:110px;object-fit:cover;">
                        </div>
                        <div class="col-8 col-sm-9 col-md-8 ps-3 ps-md-5">
                            <h1 class="fw-bold mb-2 fs-2"><?= htmlspecialchars($artist['name']) ?></h1>
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <button class="btn btn-success btn-sm d-flex align-items-center"><i class="fa fa-play me-1"></i>Lecture</button>
                                <button class="btn btn-primary btn-sm d-flex align-items-center"><i class="fa fa-plus me-1"></i>Suivre</button>
                            </div>
                            <div>
                                <span class="fw-bold">BIO&nbsp;:</span> <?= htmlspecialchars($artist['bio'] ?? '') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- SECTION TOURNÉES À VENIR -->
            <div class="container pt-4" style="background: #000;">
                <h2 class="fw-bold mb-4">Tournées à venir</h2>
                <div class="row g-3">
                    <?php if ($tours && count($tours)): foreach($tours as $t): ?>
                    <div class="col-12 col-md-4">
                        <div class="card tour-block text-white shadow-sm border-0 h-100 p-3">
                            <div class="mb-2">
                                <span class="badge badge-tour-date">
                                    <?= !empty($t['date']) ? htmlspecialchars(date('d M Y', strtotime($t['date']))) : 'Date à venir' ?>
                                </span>
                            </div>
                            <div class="tour-location">
                                <i class="fa fa-map-marker-alt text-danger me-1"></i>
                                <?= htmlspecialchars($t['place'] ?? '—') ?>
                            </div>
                            <?php if (!empty($t['ticket'])): ?>
                            <div class="tour-ticket mb-2">
                                <?php foreach(explode(',', $t['ticket']) as $tk): $tk=trim($tk); if($tk): ?>
                                <a href="<?= htmlspecialchars($tk) ?>" target="_blank" class="btn btn-sm btn-success">
                                    <i class="fa fa-ticket-alt"></i> Acheter ticket
                                </a>
                                <?php endif; endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                        <div class="col-12">
                            <div class="alert alert-dark text-center">Aucune tournée à venir pour le moment.</div>
                        </div>
                    <?php endif; ?>
                </div>
                <!-- Liens Sociaux sous les tournées -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="fw-bold mb-2">Liens Sociaux :</div>
                        <?php
                        foreach ($socials as $field => $s) {
                            if (!empty($artist[$field])) {
                                $link = $artist[$field];
                                if (!preg_match('#^https?://#', $link)) {
                                    switch($field){
                                        case 'facebook':   $link = 'https://facebook.com/'.$link; break;
                                        case 'instagram':  $link = 'https://instagram.com/'.$link; break;
                                        case 'tiktok':     $link = 'https://tiktok.com/@'.$link; break;
                                        case 'twitter':    $link = 'https://twitter.com/'.$link; break;
                                        case 'youtube':    $link = 'https://youtube.com/'.$link; break;
                                        case 'thread':     $link = 'https://threads.net/@'.$link; break;
                                    }
                                }
                                echo '<a href="'.htmlspecialchars($link).'" target="_blank" class="text-decoration-none me-3" style="color:'.$s['color'].';"><i class="fab '.$s['icon'].' fs-4"></i></a>';
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
            <!-- TOP TITRES -->
            <div class="container pt-4" style="background: #000;">
                <div class="row mb-3">
                    <div class="col-12">
                        <h3 class="fw-bold mb-3">Top Titres</h3>
                    </div>
                </div>
                <?php foreach($top_tracks as $t): ?>
                <div class="row align-items-center border-bottom border-secondary py-2">
                    <div class="col-1 col-md-1">
                        <img src="<?= htmlspecialchars($t['cover']) ?>" class="img-fluid rounded" style="width:48px; height:48px; object-fit:cover;">
                    </div>
                    <div class="col-7 col-md-8">
                        <?= htmlspecialchars($t['title']) ?>
                    </div>
                    <div class="col-4 col-md-3 text-end text-secondary">
                        <?= gmdate('i:s', $t['duration']) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php include 'footer_artiste.html'; ?>
</body>
</html>
