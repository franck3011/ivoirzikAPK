<?php
require_once __DIR__ . '/config.php';

// Récupération du duel actif (le dernier inséré)
$q = $pdo->query("SELECT * FROM vs_duel ORDER BY updated_at DESC LIMIT 1");
$vs = $q->fetch(PDO::FETCH_ASSOC);

if (!$vs) {
    die('<div style="color:red;font-weight:bold;text-align:center;margin-top:70px">Aucun duel n\'est programmé pour le moment !</div>');
}
$artistIds = [$vs['artist1_id'], $vs['artist2_id']];
$leftId = $artistIds[0];
$rightId = $artistIds[1];

// Récup info artistes (dans l’ordre choisi par l’admin)
$in = implode(',', array_map('intval', $artistIds));
$stmt = $pdo->query("SELECT * FROM artists WHERE id IN ($in) ORDER BY FIELD(id, $in)");

$duel_vs = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (count($duel_vs) < 2) die('<div style="color:red;text-align:center;margin-top:70px">Erreur : artistes VS non trouvés.</div>');

// Date de fin
$vsEndTime = $vs['date_end'] ?? date('Y-m-d\TH:i', time() + 3*86400);

// Votes actuels
$votes = [];
foreach ($artistIds as $id) {
    $votesStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM votes_vs
         WHERE (left_artist_id = :left AND right_artist_id = :right)
           AND winner_id = :winner"
    );
    $votesStmt->execute([
        'left'   => $leftId,
        'right'  => $rightId,
        'winner' => $id
    ]);
    $votes[$id] = (int)$votesStmt->fetchColumn();
}

// Ajax: envoyer vote
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $data      = json_decode(file_get_contents('php://input'), true);
    $artistId  = intval($data['artist_id'] ?? 0);
    $voteCount = max(1, intval($data['vote_count'] ?? 1));

    if (!in_array($artistId, $artistIds)) {
        echo json_encode(['success' => false, 'error' => "Artiste invalide"]);
        exit;
    }
    $ok = true;
    for ($i = 0; $i < $voteCount; $i++) {
        $ins = $pdo->prepare(
            "INSERT INTO votes_vs (left_artist_id, right_artist_id, winner_id, ip_address, voted_at)
             VALUES (?, ?, ?, ?, NOW())"
        );
        $ok = $ok && $ins->execute([$leftId, $rightId, $artistId, $_SERVER['REMOTE_ADDR']]);
    }
    echo json_encode(['success' => $ok]);
    exit;
}

// Fallback image
function fallback_img($img_url) {
    return $img_url && file_exists($img_url) ? $img_url : 'uploads/default-avatar.png';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Duel VS – Ivoire Zik</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    html, body { min-height: 100vh; margin:0; padding:0; font-family: 'Segoe UI',sans-serif; background: #000 !important; }
    #vsRoot { min-height: 60vh; display: flex; flex-direction: column; }
    .footer, footer { background: #171819; color: #ccc; text-align: center; font-size: .96rem; padding: 1.5rem 0 .5rem 0; border-top: 1px solid #252525; }
    .vs-container { border-radius: 22px; box-shadow: 0 8px 40px #0009; padding: 2.5rem 1rem 2rem; display: flex; flex-direction: column; align-items: center; max-width: 660px; width: 98vw; margin: 3.5rem auto 2rem auto; background: transparent; }
    .vs-title { text-align: center; font-weight: bold; color: #fff; font-size: 2rem; margin-bottom: 2rem; }
    .countdown-blanc { font-weight:bold; color:#fff !important; font-size:1.3rem; margin-bottom:1.1rem; text-align:center; }
    .duel-row { display: flex; align-items: center; justify-content: space-between; width: 100%; gap: 1rem; margin-bottom: 2rem; }
    .artist-card { background: #fff; border-radius: 20px; box-shadow: 0 4px 24px #3aa83922; padding: 1.3rem 0.7rem 1rem 0.7rem; display: flex; flex-direction: column; align-items: center; border: 2px solid transparent; transition: border 0.19s, box-shadow .18s; min-width: 180px; max-width: 260px; margin: 0 auto; }
    .artist-card.selected { border: 2px solid #ff8c00; box-shadow: 0 4px 24px #ff8c0044; }
    .artist-img { width: 160px; height: 180px; object-fit: cover; border-radius: 12px; background: #e8e8e8; box-shadow: 0 2px 10px #0002; margin-bottom: 0.9rem; border: 3px solid #fff; }
    .artist-name { color: #333; font-weight: bold; margin-bottom: 0.5rem; font-size: 1.22rem; text-align: center; }
    .artist-votes { font-size: 1.01rem; color: #24a94c; background: #e6fff1; border-radius: 1.2em; padding: 0.22em 1.2em; font-weight: 500; display: inline-block; margin-top: 0.1rem; margin-bottom: 0.2rem; }
    .vs-label { font-size: 2.7rem; font-weight: 700; color: #fff; letter-spacing: 3px; margin: 0 1.2rem; line-height: 1; text-shadow: 0 2px 8px #0003; }
    .vote-btn { margin-top: 1.5rem; min-width: 170px; font-size: 1.13rem; font-weight: 700; background: #ff8c00; color: #fff; border: none; border-radius: 8px; padding: 0.7rem 1.2rem; box-shadow: 0 2px 10px #0002; transition: background .18s; }
    .vote-btn:disabled { opacity: 0.5; background: #ffbe80; cursor: not-allowed; }
    .msg-success, .msg-error { margin-top: 1.5rem; text-align: center; font-weight: bold; font-size: 1.08rem; }
    .msg-success { color: #25c56e !important; }
    .msg-error   { color: #f02424 !important; }
    .votes-restants { margin: 1.1rem 0 0.1rem 0; font-weight: bold; color: #ff8c00; font-size: 1.18rem; letter-spacing: 1px; text-align: center; }
    #modalPack { display:none; position:fixed; z-index:20; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.35); align-items:center; justify-content:center; }
    .packs-choices { display: flex; flex-direction: column; gap: 0.8rem; margin-top:1.2rem; }
    .pack-btn { padding: 0.9rem 2.5rem; border-radius: 14px; border:none; font-weight:600; font-size:1.12rem; background: #25c56e; color:#fff; cursor:pointer; margin-bottom:0.6rem; box-shadow: 0 2px 10px #0002; transition: background .14s; }
    .pack-btn.selected, .pack-btn:focus { background: #ff8c00; }
    .winner-box { max-width: 350px; width: 100%; background: #fff; color: #191919; border-radius: 28px; margin: 50px auto 0 auto; text-align: center; box-shadow: 0 8px 40px #0002; position: relative; z-index: 11; padding: 2.5rem 1rem 2.5rem 1rem; display: flex; flex-direction: column; align-items: center; }
    .winner-box img { width: 140px; height: 140px; border-radius: 17px; object-fit: cover; margin-bottom: 1.3rem; box-shadow: 0 2px 20px #0002; }
    .winner-name { font-weight: bold; font-size: 1.42rem; margin-bottom: 0.8rem; }
    .winner-votes { color: #24a94c; font-weight: 700; font-size: 1.08rem; margin-bottom: 2rem; }
    .winner-title { font-size: 2.1rem; font-weight: 900; color: #ff8c00; letter-spacing: 2px; margin-top: 0.6rem; margin-bottom: 0.9rem; display: flex; justify-content: center; align-items: center; }
    .star { color: #ffcc00; margin: 0 7px; font-size: 2.2rem; text-shadow: 0 2px 10px #ffda70; }
    .winner-menu { margin-top: 1.8rem; display: flex; justify-content: center; width: 100%; }
    .winner-menu a { color: #fff; background: #ff8c00; padding: 0.9rem 2.1rem; font-weight: 700; font-size: 1.1rem; border-radius: 1em; text-decoration: none; box-shadow: 0 2px 16px #0002; transition: background .16s; }
    .winner-menu a:hover { background: #e36d00; color: #fff; }
    @media (max-width: 600px) {
      .vs-container, .winner-box { border-radius: 16px; }
      .winner-box img { width: 80vw; max-width:150px; height: auto; }
      .duel-row { flex-direction: column !important; gap: 1.2rem !important; align-items: center !important; justify-content: center !important; }
      .artist-card { min-width: 85vw !important; max-width: 98vw !important; margin: 0.6rem auto !important; padding: 1.1rem 0.2rem !important; }
      .artist-img { width: 64vw !important; max-width: 210px !important; height: 120px !important; margin-bottom: 0.7rem !important; }
      .vs-label { margin: 1.1rem 0 !important; font-size: 2.1rem !important; }
      .vs-container { max-width: 99vw !important; padding: 1.2rem 0.2rem !important; }
    }
    .firework-canvas {
  position: fixed;
  top: 0; left: 0;
  width: 100vw;
  height: 80vh;
  pointer-events: none;
  background: #000000 !important;
  z-index: 10;

}

  </style>
</head>
<body>
  <?php if (file_exists('menu.html')) include 'menu.html'; ?>

  <div id="vsRoot">
    <div class="vs-container" id="voteBlock">
      <div class="vs-title">LE DUEL <br> Votez pour votre favori</div>
      <div id="countdown" class="countdown-blanc"></div>
      <div id="votesRestants" class="votes-restants d-none"></div>
      <button id="acheterVotes" class="btn btn-warning mb-3">Acheter un pack de votes</button><br><br>
      <div class="duel-row">
        <?php foreach ($duel_vs as $idx => $a): ?>
          <div class="artist-card" tabindex="0" data-id="<?= $a['id'] ?>">
            <img class="artist-img" src="<?= htmlspecialchars($a['img_url'] ?: 'uploads/default-avatar.png') ?>" alt="<?= htmlspecialchars($a['name']) ?>">
            <div class="artist-name"><?= htmlspecialchars($a['name']) ?></div>
            <div class="artist-votes" id="votes-<?= $a['id'] ?>"><?= $votes[$a['id']] ?> vote<?= $votes[$a['id']] > 1 ? 's' : '' ?></div>
          </div>
          <?php if ($idx === 0): ?>
            <div class="vs-label">VS</div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <button id="voteBtn" class="vote-btn" disabled>Valider mon vote</button>
      <div id="msg" class=""></div>
    </div>
  </div>

  <!-- MODALE PACK -->
  <div id="modalPack">
    <div style="background:#fff;border-radius:18px;box-shadow:0 8px 30px #0002;max-width:370px;padding:2.3rem 1.2rem 1.4rem 1.2rem;text-align:center;position:relative;">
      <span style="font-size:2.3rem;color:#25c56e;display:block;margin-bottom:1.1rem;">🎫</span>
      <h4 style="font-weight:bold;color:#222;">Acheter des votes</h4>
      <div class="packs-choices">
        <button class="pack-btn" data-count="10"   data-prix="100">10 votes – 100 F CFA</button>
        <button class="pack-btn" data-count="50"  data-prix="500">50 votes – 500 F CFA</button>
        <button class="pack-btn" data-count="150"  data-prix="1000">150 votes – 1000 F CFA</button>
        <button class="pack-btn" data-count="500" data-prix="2000">500 votes – 2000 F CFA</button>
        <button class="pack-btn" data-count="1000" data-prix="3000">1000 votes – 3000 F CFA</button>
      </div>
      <button id="closePack" class="btn btn-link mt-2" style="color:#888;">Annuler</button>
    </div>
  </div>

  <!-- Applause et feu d’artifice -->
  <audio id="applause" src="applause.mp3" loop preload="auto"></audio>
  <canvas id="fireworks" class="firework-canvas" style="display:none"></canvas>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    // --------- Compte à rebours + passage winner automatique ---------
    (function(){
      var countdownElem = document.getElementById('countdown');
      var endDate = new Date("<?= htmlspecialchars($vsEndTime) ?>".replace('T', ' ') + ":00");
      var duelData = <?= json_encode($duel_vs, JSON_UNESCAPED_UNICODE) ?>;
      var votesData = <?= json_encode($votes) ?>;

      function showWinnerBox() {
        let winnerIdx = votesData[duelData[0].id] >= votesData[duelData[1].id] ? 0 : 1;
        let winner = duelData[winnerIdx];
        let votes = votesData[winner.id];
        let box = `
          <canvas id="fireworks" class="firework-canvas"></canvas>
          <div class="winner-box">
            <img src="${winner.img_url || 'uploads/default-avatar.png'}" alt="${winner.name}">
            <div class="winner-name">${winner.name}</div>
            <div class="winner-votes">${votes} vote${votes>1?'s':''}</div>
            <div class="winner-title"><span class="star">★</span> WINNER <span class="star">★</span></div>
            <div class="winner-menu">
              <a href="./" id="backHome">Retour Accueil</a>
            </div>
          </div>
        `;
        document.getElementById('vsRoot').innerHTML = box;

        var applause = document.getElementById('applause');
        if (applause) {
          applause.currentTime = 0;
          applause.loop = true;
          applause.play().catch(() => {
            let btn = document.getElementById('backHome');
            if (btn) btn.onclick = () => applause.play();
          });
        }
        launchFireworks();
      }

      function updateCountdown() {
        var now = new Date();
        var diff = (endDate - now) / 1000;
        if (diff <= 0) {
          showWinnerBox();
          return;
        }
        var days = Math.floor(diff / 86400);
        var h = Math.floor((diff % 86400) / 3600);
        var m = Math.floor((diff % 3600) / 60);
        var s = Math.floor(diff % 60);

        let txt = '⏳ <b>Temps restant :</b> ';
        if(days > 0) txt += days+'j ';
        txt += (h<10?"0":"")+h+":"+(m<10?"0":"")+m+":"+(s<10?"0":"")+s;

        countdownElem.innerHTML = txt;
        setTimeout(updateCountdown, 1000);
      }
      updateCountdown();
    })();

    // --------- Fireworks (canvas animation) ---------
    function launchFireworks() {
      var canvas = document.getElementById('fireworks');
      var ctx = canvas.getContext('2d');
      canvas.style.display = 'block';
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;

      var particles = [];
      function randomColor() {
        const colors = ["#ffbe00", "#ff38b0", "#24a94c", "#409cff", "#f54f00", "#fff"];
        return colors[Math.floor(Math.random()*colors.length)];
      }
      function createFirework() {
        let x = Math.random() * canvas.width * 0.8 + canvas.width * 0.1;
        let y = Math.random() * canvas.height * 0.3 + canvas.height * 0.1;
        let count = Math.random()*50+50;
        for(let i=0;i<count;i++){
          let angle = Math.PI*2*i/count;
          let speed = Math.random()*6+2;
          particles.push({
            x, y,
            dx: Math.cos(angle)*speed,
            dy: Math.sin(angle)*speed,
            alpha: 1,
            color: randomColor()
          });
        }
      }
      setInterval(createFirework, 600);
      function animate() {
        ctx.clearRect(0,0,canvas.width,canvas.height);
        particles.forEach((p,i) => {
          p.x += p.dx;
          p.y += p.dy;
          p.dy += 0.06;
          p.alpha -= 0.012;
          ctx.globalAlpha = p.alpha;
          ctx.beginPath();
          ctx.arc(p.x,p.y,2.6,0,2*Math.PI);
          ctx.fillStyle = p.color;
          ctx.fill();
          if(p.alpha<=0) particles.splice(i,1);
        });
        ctx.globalAlpha = 1;
        requestAnimationFrame(animate);
      }
      animate();
    }

    // --------- Gestion votes packs et sélection ----------
    let selectedId = null;
    let votesRestants = 0;
    function updateVotesRestants() {
      const el = document.getElementById('votesRestants');
      if (votesRestants > 0) {
        el.textContent = "Votes restants : " + votesRestants;
        el.classList.remove("d-none");
      } else {
        el.textContent = "";
        el.classList.add("d-none");
      }
      document.getElementById('voteBtn').disabled = !selectedId || votesRestants <= 0;
    }
    document.getElementById('acheterVotes').onclick = function() {
      document.getElementById('modalPack').style.display = "flex";
    };
    document.getElementById('closePack').onclick = function() {
      document.getElementById('modalPack').style.display = "none";
    };
    document.querySelectorAll('.pack-btn').forEach(btn => {
      btn.onclick = function() {
        votesRestants = parseInt(this.getAttribute('data-count'));
        document.getElementById('modalPack').style.display = "none";
        updateVotesRestants();
        document.getElementById('msg').textContent = "✅ Pack de " + votesRestants + " vote(s) acheté !";
        document.getElementById('msg').className = "msg-success";
      };
    });
    document.querySelectorAll('.artist-card').forEach(card => {
      card.addEventListener('click', function() {
        document.querySelectorAll('.artist-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        selectedId = this.getAttribute('data-id');
        updateVotesRestants();
      });
    });
    document.getElementById('voteBtn').onclick = function() {
      if (!selectedId || votesRestants <= 0) return;
      this.disabled = true;
      fetch('vs.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({artist_id: selectedId, vote_count: votesRestants})
      })
      .then(r => r.json())
      .then(json => {
        const msgEl = document.getElementById('msg');
        if (json.success) {
          msgEl.textContent = "✅ Votre vote a été pris en compte !";
          msgEl.className = "msg-success";
          let voteSpan = document.getElementById('votes-' + selectedId);
          let curr = parseInt((voteSpan.textContent||"").replace(/\D/g,'')) || 0;
          voteSpan.textContent = (curr + votesRestants) + " vote" + (curr + votesRestants > 1 ? "s" : "");
          votesRestants = 0;
          updateVotesRestants();
        } else {
          msgEl.textContent = "❌ " + (json.error || "Erreur lors du vote");
          msgEl.className = "msg-error";
        }
      })
      .catch(() => {
        document.getElementById('msg').textContent = "❌ Problème de connexion serveur.";
        document.getElementById('msg').className = "msg-error";
      });
    };
    updateVotesRestants();
  </script>
  <?php if (file_exists('footer.html')) include 'footer.html'; ?>
</body>
</html>
