<?php
require_once __DIR__ . '/config.php';

// Récupérer la date de fin du vote depuis la BDD (compétition)
$row = $pdo->query("SELECT end_time FROM competition_config LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$voteEndTime = $row && !empty($row['end_time'])
    ? date('Y-m-d\TH:i', strtotime($row['end_time']))
    : date('Y-m-d\TH:i', time() + 2*86400);


// PUBS : on récupère jusqu'à 4 pubs pour les colonnes latérales (exactement comme actualité)
$collabAds = [];
$q = $pdo->query("SELECT * FROM publicites ORDER BY FIELD(emplacement,'gauche_haut','gauche_bas','droite_haut','droite_bas')");
while ($row = $q->fetch(PDO::FETCH_ASSOC)) $collabAds[] = $row;

// 1) Classement artistes
$sql = "
    SELECT
        a.id,
        a.name,
        a.img_url,
        COALESCE(a.instagram, '') AS instagram,
        COALESCE(a.twitter, '')   AS twitter,
        COALESCE(a.facebook, '')  AS facebook,
        COALESCE(a.youtube, '')   AS youtube,
        COALESCE(a.tiktok, '')    AS tiktok,
        COALESCE(a.spotify, '')   AS spotify,
        COALESCE(a.apple, '')     AS apple,
        COALESCE(a.bio, '')       AS bio,
        COALESCE(a.tour, '')      AS tour,
        COUNT(v.id)               AS vote_count
    FROM artists a
    INNER JOIN competition_artists c ON a.id = c.artist_id
    LEFT JOIN votes v ON v.artist_id = a.id
    GROUP BY a.id
    ORDER BY vote_count DESC, a.name ASC
";

$stmt    = $pdo->query($sql);
$ranking = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['api'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($ranking, JSON_UNESCAPED_UNICODE);
    exit;
}

$totalVotes = array_sum(array_column($ranking, 'vote_count'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Classement – Ivoire Zik</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="ajax/all.min.css">
    <style>
        html, body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background: #000000 !important;
            min-height: 100vh;
            overflow-x: hidden;
        }
        body {
            padding-top: 56px;
        }
        .logo-calendar{
            height: 17px;
            max-width: 17px;
        }
        .page-header {
            color: #fff;
            text-align: center;
            padding: 2rem 0;
            position: relative;
            overflow: hidden;
            margin-top: 50px;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: -20%; left: -20%;
            width: 140%; height: 140%;
            z-index: 0;
        }
        .page-header h1 {
            position: relative; z-index: 1;
            margin: 0; font-size: 2rem;
        }
        .ranking-grid {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            gap: 2.2rem;
            max-width: 1350px;
            margin: 0 auto 2.8rem auto;
            flex-wrap: wrap;
        }
        .pub-col {
            flex: 0 0 14%;
            min-width: 160px;
            max-width: 180px;
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            margin-top: 40px;
        }
        .pub-card {
            border: none; border-radius: 8px;
            overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: transform .1s, box-shadow .1s;
            background: #fff; display: flex; flex-direction: column;
            height: 100%; min-height: 210px;
        }
        .pub-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.15);
        }
        .pub-card img { width: 100%; height: 110px; object-fit: cover; }
        .pub-card-body { padding: 12px; flex: 1; display: flex; flex-direction: column; }
        .pub-card-title { font-size: 1.07rem; margin-bottom: .3rem; flex: 1; }
        .pub-card-cta { margin-top: auto; font-size: .97rem; }

        main.container-main {
            flex: 1;
            width: 70vw;
            max-width: 700px;
            min-width: 300px;
            margin: 1rem auto 2rem;
            padding: 0;
            border-radius: 15px;
            box-shadow: 0 8px 22px #0005;
            padding-bottom: 1rem;
        }
        .list-group-item {
            display: flex !important;
            align-items: center; justify-content: space-between;
            background: #fff; margin: 0.5rem 0;
            border-radius: 8px; padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: background .1s, color .1s;
            cursor: pointer;
        }
        .list-group-item:hover {
            background: #ff8c00;
            color: #fff;
        }
        .item-left {
            display: flex; align-items: center; gap: 15px;
        }
        .item-left img {
            width: 40px; height: 40px; border-radius: 50%;
            object-fit: cover; transition: transform .1s;
        }
        .item-left img:hover { transform: scale(1.05); }
        .box-countdown {
            color: #fff;
            background: #21232c;
            font-size: 1.11rem;
            font-weight: bold;
            border-radius: 7px;
            padding: 0.7em 1.3em;
            margin-bottom: 1.09rem;
            letter-spacing: 1px;
            box-shadow: 0 2px 10px #0003;
            min-width: 180px; max-width: 500px;
            width: 40%;
            text-align: center;
            border: 1.3px solid #232325;
            margin-left: auto;
            margin-right: auto;
            display: block;
            margin-top: 50px;
        }
        @media (max-width: 1200px) {
            .ranking-grid { gap: 1rem; }
            .pub-col { flex-basis: 18%; }
            main.container-main { width: 93vw; }
        }
        @media (max-width: 900px) {
            .ranking-grid { flex-direction: column; }
            .pub-col { flex-direction: row; flex-basis: 100%; min-width: 0; max-width: none; justify-content: center; gap:1rem;}
            main.container-main { width: 99vw; }
        }
        @media (max-width: 600px) {
            .box-countdown { width: 95%; font-size: 1rem; margin-top: 30px;}
            .pub-card img { height: 70px;}
        }
        footer {
            background: #222; color: #ccc;
            padding: 1rem 0; text-align: center;
            margin-top: auto;
        }
        footer a { color: #ff8c00; text-decoration: none; }
        footer a:hover { text-decoration: underline; }

        /* POPUP VAINQUEUR */
        .popup-vainqueur-overlay {
          position: fixed; top: 0; left: 0;
          width: 100vw; height: 100vh;
          background: rgba(0,0,0,0.78);
          display: flex; align-items: center; justify-content: center;
          z-index: 9999;
        }
        .popup-vainqueur-box {
          position: relative;
          background: #fff;
          color: #191919;
          border-radius: 22px;
          box-shadow: 0 10px 60px #000c;
          padding: 3.3rem 2.2rem 2.3rem 2.2rem;
          text-align: center;
          min-width: 330px;
          max-width: 420px;
          animation: popup-show 0.4s cubic-bezier(.35,1.6,.65,1.1);
        }
        .vainqueur-img {
          width: 110px;
          height: 110px;
          border-radius: 18px;
          object-fit: cover;
          margin-bottom: 1.2rem;
          box-shadow: 0 2px 12px #0004;
        }
        .vainqueur-nom {
          font-size: 1.3rem; font-weight: bold; margin-bottom: 0.55rem;
        }
        .vainqueur-votes {
          color: #24a94c; font-size: 1.16rem; font-weight: 700; margin-bottom: 1.1rem;
        }
        .vainqueur-titre {
          margin-top: 0.7rem;
          color: #ff8c00; font-size: 1.15rem; font-weight: 700;
        }
        @keyframes popup-show {
          from { transform: scale(0.8); opacity: 0; }
          to   { transform: scale(1); opacity: 1; }
        }
        .popup-close {
          position: absolute;
          top: 18px;
          right: 18px;
          font-size: 2.2rem;
          color: #ff8c00;
          cursor: pointer;
          font-weight: bold;
          background: transparent;
          border: none;
          transition: color 0.13s, background 0.13s;
          padding: 0;
          line-height: 1;
          z-index: 2;
        }
        .popup-close:hover { color: #e24d06; background: transparent; }
        @media (max-width:900px) {
          .popup-vainqueur-box {
            min-width: 0;
            max-width: 96vw;
            padding: 2.2rem 0.5rem 1.3rem 0.5rem;
          }
          .vainqueur-img { width: 130px; height: 130px; }
        }
        @media (max-width:600px) {
          .popup-vainqueur-box {
            min-width: 0;
            max-width: 99vw;
            padding: 1.5rem 0.1rem 1.1rem 0.1rem;
          }
          .popup-close { top: 10px; right: 12px; font-size: 2rem;}
          .vainqueur-img { width: 95vw; max-width: 230px; height: auto; }
          .vainqueur-nom { font-size: 1.25rem; }
          .vainqueur-titre { font-size: 1.05rem; }
        }
    </style>
</head>
<body>

<?php include'menu.html'; ?>

<?php
// On récupère le vainqueur (premier du classement déjà récupéré)
$vainqueur = $ranking[0];
?>
<div id="popupVainqueur" class="popup-vainqueur-overlay" style="display:none;">
  <div class="popup-vainqueur-box" onclick="event.stopPropagation();">
    <span class="popup-close" onclick="fermerVainqueur()">×</span>
    <img src="<?= htmlspecialchars($vainqueur['img_url']) ?>" alt="Vainqueur" class="vainqueur-img">
    <div class="vainqueur-nom"><?= htmlspecialchars($vainqueur['name']) ?></div>
    <div class="vainqueur-votes"><?= number_format($vainqueur['vote_count'],0,' ',' ') ?> votes</div>
    <div class="vainqueur-titre">🏆WINNER</div>
  </div>
</div>

<header class="page-header">
    <h1> Top 10 des artistes</h1>
</header>
<div class="box-countdown" id="countdownVote">Chargement…</div>
<div class="ranking-grid">
    <!-- PUBS GAUCHE -->
    <div class="pub-col">
        <?php foreach ($collabAds as $i=>$ad) if($i<2): ?>
            <div class="pub-card mb-2">
                <img src="<?= htmlspecialchars($ad['image']) ?>" alt="<?= htmlspecialchars($ad['titre']) ?>">
                <div class="pub-card-body">
                    <div class="pub-card-title"><?= htmlspecialchars($ad['titre']) ?></div>
                    <a href="<?= htmlspecialchars($ad['url']) ?>" class="btn btn-warning pub-card-cta" target="_blank">
                        <?= htmlspecialchars($ad['cta']) ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <!-- CLASSEMENT CENTRAL -->
    <main class="container-main">
        <div class="list-group" id="rankingList">
            <?php foreach ($ranking as $i => $art):
                $pct = $totalVotes ? round($art['vote_count'] / $totalVotes * 100) : 0;
            ?>
            <a href="javascript:void(0)"
               class="list-group-item"
               data-bs-toggle="modal"
               data-bs-target="#profileModal"
               data-id="<?= $art['id'] ?>"
               data-index="<?= $i ?>">
                <div class="item-left">
                    <span>#<?= $i + 1 ?></span>
                    <img src="<?= htmlspecialchars($art['img_url']) ?>" alt="<?= htmlspecialchars($art['name']) ?>">
                    <span><?= htmlspecialchars($art['name']) ?></span>
                </div>
                <div>
                    <strong><?= $pct ?>%</strong>
                    <small class="text-muted">(<?= $art['vote_count'] ?> vote<?= $art['vote_count']>1?'s':'' ?>)</small>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </main>
    <!-- PUBS DROITE -->
    <div class="pub-col">
        <?php foreach ($collabAds as $i=>$ad) if($i>=2): ?>
            <div class="pub-card mb-2">
                <img src="<?= htmlspecialchars($ad['image']) ?>" alt="<?= htmlspecialchars($ad['titre']) ?>">
                <div class="pub-card-body">
                    <div class="pub-card-title"><?= htmlspecialchars($ad['titre']) ?></div>
                    <a href="<?= htmlspecialchars($ad['url']) ?>" class="btn btn-warning pub-card-cta" target="_blank">
                        <?= htmlspecialchars($ad['cta']) ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- Modal Profil Artiste -->
<div class="modal fade" id="profileModal" tabindex="-1" aria-labelledby="profileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="profileModalLabel">Profil Artiste</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <!-- Colonne image et votes -->
                    <div class="col-md-4 text-center">
                        <img id="modalArtistImage" src="" alt="" class="img-fluid rounded mb-3" style="max-height:200px;box-shadow: 1px 0 5px rgba(0, 0, 0, 0.2), /* Ombre à droite */
                                3px 1px 5px rgba(0, 0, 0, 0.2), /* Ombre en bas */
                                -1px 0 5px rgba(0, 0, 0, 0.2), /* Ombre à gauche */
                                0 -1px 5px rgba(0, 0, 0, 0.2); /* Ombre en haut */;">
                        <p>
                            <span id="modalPosition">#–</span> avec
                            <span id="modalArtistVotes">0</span> vote<span id="modalArtistVotesPlural">s</span>
                        </p>
                    </div>
                    <!-- Colonne bio et liens -->
                    <div class="col-md-8">
                        <h5 id="profileModalLabelName"></h5>
                        <p id="modalBio">Pas de bio disponible.</p>
                        <h6>🔗 Réseaux sociaux & Streaming</h6>
                        <div id="modalNetworks" class="mb-3"></div>
                        <h6><img src="calendrier.png" alt="Calendrier" class="logo-calendar"> Tournée</h6>
                        <p id="modalTour" style="border-radius: 5px; border: solid 1px;padding-left: 5px;">Pas de détails sur la tournée disponibles.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.html'; ?>
<script src="js/script.js"></script>
<script>
    // Décompte vote
    const voteEndDateStr  = "<?= htmlspecialchars($voteEndTime) ?>";
    function countdown(el, dateStr, label) {
        function update() {
            const endDate = new Date(dateStr.replace(" ", "T"));
            const now = new Date();
            let diff = Math.floor((endDate - now) / 1000);
            if (diff <= 0) {
                el.textContent = (label || "Fin du vote dans") + " 0j 00:00:00";
                return;
            }
            const j = Math.floor(diff/86400);
            const h = Math.floor((diff%86400)/3600);
            const m = Math.floor((diff%3600)/60);
            const s = Math.floor(diff%60);
            el.textContent =
                (label || "Fin du vote dans") + " " +
                j + "j " +
                (h<10?"0":"") + h + ":" +
                (m<10?"0":"") + m + ":" +
                (s<10?"0":"") + s;
            setTimeout(update, 1000);
        }
        update();
    }
    countdown(document.getElementById("countdownVote"), voteEndDateStr, "Fin du vote dans");
    // On encode le classement PHP en JS
    const ranking = <?= json_encode($ranking, JSON_UNESCAPED_UNICODE) ?>;
    // À l’ouverture du modal, on remplit avec données de l’artiste cliqué
    document.getElementById('profileModal').addEventListener('show.bs.modal', e => {
        const trigger = e.relatedTarget;
        const artistId = parseInt(trigger.getAttribute('data-id'), 10);
        const index = parseInt(trigger.getAttribute('data-index'), 10);
        const art = ranking.find(a => a.id == artistId);
        if (!art) return;
        document.getElementById('profileModalLabel').textContent = art.name;
        document.getElementById('profileModalLabelName').textContent = art.name;
        document.getElementById('modalArtistImage').src = art.img_url;
        document.getElementById('modalArtistImage').alt = art.name;
        document.getElementById('modalPosition').textContent = '#' + (index + 1);
        document.getElementById('modalArtistVotes').textContent = art.vote_count;
        document.getElementById('modalArtistVotesPlural').textContent = art.vote_count > 1 ? 's' : '';
        document.getElementById('modalBio').textContent = art.bio || 'Pas de bio disponible.';
        const netsEl = document.getElementById('modalNetworks');
        netsEl.innerHTML = '';
        const socials = [
            { key: 'instagram', icon: 'instagram' },
            { key: 'twitter', icon: 'twitter' },
            { key: 'facebook', icon: 'facebook' },
            { key: 'youtube', icon: 'youtube' },
            { key: 'tiktok', icon: 'tiktok' }, // AJOUT TIKTOK
            { key: 'spotify', icon: 'spotify' },
            { key: 'apple', icon: 'apple' }
        ];
        socials.forEach(s => {
            if (art[s.key] && art[s.key].trim() !== '') {
                const a = document.createElement('a');
                a.href = art[s.key];
                a.target = '_blank';
                a.className = 'd-inline-block me-3';
                a.innerHTML = `<i class="fab fa-${s.icon} fa-lg"></i> ${s.key.charAt(0).toUpperCase() + s.key.slice(1)}`;
                netsEl.appendChild(a);
            }
        });
        const tourEl = document.getElementById('modalTour');
        tourEl.textContent = art.tour || 'Pas de détails sur la tournée disponibles.';
    });

    // POPUP VAINQUEUR logiques
    function fermerVainqueur() {
      document.getElementById('popupVainqueur').style.display = 'none';
    }
    function showWinnerPopup() {
      document.getElementById('popupVainqueur').style.display = 'flex';
      const overlay = document.getElementById('popupVainqueur');
      overlay.onclick = fermerVainqueur;
      document.querySelector('.popup-vainqueur-box').onclick = function(e) {
        e.stopPropagation();
      };
    }
    // Lance le timer JS
    (function(){
      const endDate = new Date(voteEndDateStr.replace(" ", "T"));
      function checkPopup() {
        const now = new Date();
        if ((endDate - now) <= 0) {
          showWinnerPopup();
        } else {
          setTimeout(checkPopup, 700);
        }
      }
      checkPopup();
    })();
</script>
</body>
</html>
