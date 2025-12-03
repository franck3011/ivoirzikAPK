<?php
require_once __DIR__ . '/config.php';

// Charger la date de fin depuis la BDD
$row = $pdo->query("SELECT end_time FROM competition_config LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$voteEndTime = $row && !empty($row['end_time'])
    ? date('Y-m-d\TH:i', strtotime($row['end_time']))
    : date('Y-m-d\TH:i', time() + 2*86400);

// Charger uniquement les artistes en compétition
$stmt = $pdo->query("
    SELECT a.id, a.name, a.img_url
    FROM artists a
    INNER JOIN competition_artists c ON a.id = c.artist_id
    ORDER BY a.name
");
$competition_artists = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Gestion du vote AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json; charset=UTF-8');
    $data = json_decode(file_get_contents('php://input'), true);
    $artistId = intval($data['artist_id'] ?? 0);

    if ($artistId <= 0) {
        echo json_encode(['success' => false, 'error' => "ID d'artiste invalide."]);
        exit;
    }
    $ins = $pdo->prepare("
      INSERT INTO votes (artist_id, ip_address, created_at)
      VALUES (?, ?, NOW())
    ");
    $ok = $ins->execute([$artistId, $_SERVER['REMOTE_ADDR']]);
    if ($ok) {
        $total = (int)$pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();
        $youStmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE artist_id = ?");
        $youStmt->execute([$artistId]);
        $you = (int)$youStmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'total'   => $total,
            'you'     => $you
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erreur en base.']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vote – Ivoire Zik</title>
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #000 !important; color: #fff; font-family: 'Segoe UI',sans-serif;}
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
      min-width: 180px;
      max-width: 500px;
      width: 40%;
      text-align: center;
      border: 1.3px solid #232325;
      margin-left: auto;
      margin-right: auto;
      display: block;
      margin-top: 50px;
    }
    .vote-container {
      width: 70%;
      max-width: 820px;
      min-width: 320px;
      margin: 2rem auto;
      background: rgba(0,0,0,0.5);
      border-radius: 12px;
      padding: 22px 18px 32px 18px;
    }
    .list-group-item { 
      cursor:pointer; 
      transition:background .2s,color .2s;
      margin: 0.5rem 0; 
      border-radius:10px;
      padding: 0.7rem 1.1rem;
      font-size:1.11rem;
      display: flex;
      align-items: center;
      background: #191919;
      color: #fff;
      border: 1px solid #292929;
    }
    .list-group-item.selected { 
      background:#ff8c00 !important; 
      color:#fff!important; 
      border-color: #ff8c00 !important;
    }
    .list-group-item:hover:not(.selected){
      background:#25c56e !important; 
      color:#fff!important;
      border-color: #25c56e !important;
    }
    .btn-lg{ min-width:120px; }
    .confirmation {
      display:none;
      background:#fff;
      padding:1.5rem;
      border-radius:8px;
      box-shadow:0 4px 12px rgba(0,0,0,0.13);
      margin-top:2.5rem;
      color: #191919;
    }
    .confirmation .info {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .confirmation img {
      width:80px; 
      height:80px;
      border-radius:50%;
      margin-right:1rem;
      border:2px solid #ff8c00;
    }
    .confirmation h3 { margin:0; }
    .confirmation .btn { min-width:140px; }
    @media (max-width: 900px) {
      .vote-container { width: 98vw; min-width: 0; }
      .box-countdown { width: 98vw; min-width: 0; font-size: 1rem; margin-top: 38px;}
    }
  </style>
</head>
<body>
  <?php if (file_exists('menu.html')) include 'menu.html'; ?>
  <div class="box-countdown" id="countdownVote">Chargement…</div>
  <main class="vote-container">
    <h2 class="text-center mb-4">🗳️ <span style="color: white;">Vote du Jour</span></h2>

    <!-- SECTION VOTE -->
    <div id="voteSection">
      <p id="voteInstruction">
        <span style="color: white;">Sélectionnez votre artiste préféré puis cliquez sur</span>
        <strong style="color: white;">Voter</strong>.
      </p>
      <div class="list-group mb-3" id="artistList"></div>
      <div class="d-flex justify-content-center">
        <button id="voteButton" class="btn btn-primary btn-lg" disabled style="background: #ff8c00;border:1px solid #ff8c00;"><strong>Voter</strong></button>
      </div>
      <div id="infoMessage" class="alert alert-info mt-3 d-none"></div>
    </div>

    <!-- SECTION CONFIRMATION -->
    <div id="confirmationSection" class="confirmation">
      <div class="info mb-3">
        <div class="d-flex align-items-center">
          <img id="confirmImg" src="" alt="Artiste choisi">
          <h3 id="confirmName"></h3>
        </div>
        <div>
          <span id="confirmPercent" class="fs-4 fw-bold"></span>
        </div>
      </div>
      <div class="d-flex justify-content-center gap-3 mt-3">
        <button id="modifyVote" class="btn btn-secondary">Modifier mon vote</button>
        <a href="classement.php" class="btn btn-success">Voir le classement complet</a>
      </div>
    </div>
  </main>
  <?php if (file_exists('footer.html')) include 'footer.html'; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Compte à rebours vote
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

    document.addEventListener('DOMContentLoaded', () => {
      const artistsForVote = <?= json_encode($competition_artists, JSON_UNESCAPED_UNICODE) ?>;
      let selectedId = null;

      const voteSectionEl  = document.getElementById('voteSection');
      const artistListEl   = document.getElementById('artistList');
      const voteButton     = document.getElementById('voteButton');
      const infoMessageEl  = document.getElementById('infoMessage');
      const confirmationEl = document.getElementById('confirmationSection');
      const confirmImg     = document.getElementById('confirmImg');
      const confirmName    = document.getElementById('confirmName');
      const confirmPercent = document.getElementById('confirmPercent');
      const modifyVoteBtn  = document.getElementById('modifyVote');

      // Affichage de la liste
      artistListEl.innerHTML = '';
      artistsForVote.forEach(({id,name,img_url}) => {
        const a = document.createElement('a');
        a.href = 'javascript:void(0);';
        a.className = 'list-group-item list-group-item-action d-flex align-items-center';
        a.innerHTML = `
          <img src="${img_url || 'uploads/default-avatar.png'}" alt="${name}"
               style="width:50px;height:50px;border-radius:50%;margin-right:1rem;">
          <span>${name}</span>`;
        a.onclick = () => {
          document.querySelectorAll('.list-group-item.selected')
                  .forEach(el => el.classList.remove('selected'));
          a.classList.add('selected');
          selectedId = id;
          voteButton.disabled = false;
        };
        artistListEl.appendChild(a);
      });

      // Envoi du vote & calcul %
      voteButton.onclick = () => {
        voteButton.disabled = true;
        infoMessageEl.classList.add('d-none');
        fetch('vote.php', {
          method: 'POST',
          headers: {'Content-Type':'application/json'},
          body: JSON.stringify({ artist_id: selectedId })
        })
        .then(r => r.json())
        .then(json => {
          if (!json.success) {
            infoMessageEl.textContent = '❌ ' + (json.error||'Erreur');
            infoMessageEl.classList.remove('d-none');
            voteButton.disabled = false;
            return;
          }
          // Affiche confirmation
          const artist = artistsForVote.find(a => a.id == selectedId);
          confirmImg.src          = artist.img_url || 'uploads/default-avatar.png';
          confirmName.textContent = artist.name;
          voteSectionEl.style.display    = 'none';
          confirmationEl.style.display   = 'block';
          // % immédiat
          const pct = json.total
                    ? Math.round(json.you / json.total * 100)
                    : 0;
          confirmPercent.textContent = `${pct}%`;
        })
        .catch(() => {
          infoMessageEl.textContent = '❌ Impossible de contacter le serveur.';
          infoMessageEl.classList.remove('d-none');
          voteButton.disabled = false;
        });
      };

      // Modifier mon vote
      modifyVoteBtn.onclick = () => {
        confirmationEl.style.display = 'none';
        voteSectionEl.style.display  = 'block';
        voteButton.disabled          = true;
        selectedId = null;
        document.querySelectorAll('.list-group-item.selected')
                .forEach(el => el.classList.remove('selected'));
      };
    });
  </script>
</body>
</html>
