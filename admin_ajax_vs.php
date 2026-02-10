<?php
require_once __DIR__ . '/config.php';

// Traitement modification du duel (POST AJAX)
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $artist1 = intval($_POST['artist1'] ?? 0);
    $artist2 = intval($_POST['artist2'] ?? 0);
    $date_start = $_POST['date_start'] ?? '';
    $date_end = $_POST['date_end'] ?? '';

    if ($artist1 && $artist2 && $artist1 !== $artist2 && $date_start && $date_end) {
        // Duel actuel
        $q = $pdo->query("SELECT * FROM vs_duel LIMIT 1");
        $vs = $q->fetch(PDO::FETCH_ASSOC);
        if ($vs) {
            $stmt = $pdo->prepare("UPDATE vs_duel SET artist1_id=?, artist2_id=?, date_start=?, date_end=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$artist1, $artist2, $date_start, $date_end, $vs['id']]);
            $msg = "Duel mis à jour !";
        } else {
            $stmt = $pdo->prepare("INSERT INTO vs_duel (artist1_id, artist2_id, date_start, date_end, updated_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$artist1, $artist2, $date_start, $date_end]);
            $msg = "Duel créé !";
        }
    } else {
        $msg = "Erreur : Veuillez remplir tous les champs et choisir deux artistes différents.";
    }
}

// Actualiser les données après update
$duel = $pdo->query("SELECT * FROM vs_duel LIMIT 1")->fetch(PDO::FETCH_ASSOC);

// Liste artistes pour le select
$artists = $pdo->query("SELECT id, name, img_url FROM artists ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$alist = [];
foreach ($artists as $a) $alist[$a['id']] = $a;

// Nombre de votes pour chaque artiste du duel
$votes1 = $votes2 = 0;
if ($duel) {
    $stmtv = $pdo->prepare("SELECT COUNT(*) FROM votes_vs WHERE left_artist_id = ? AND right_artist_id = ? AND winner_id = ?");
    $stmtv->execute([$duel['artist1_id'], $duel['artist2_id'], $duel['artist1_id']]);
    $votes1 = (int)$stmtv->fetchColumn();
    $stmtv->execute([$duel['artist1_id'], $duel['artist2_id'], $duel['artist2_id']]);
    $votes2 = (int)$stmtv->fetchColumn();
}

// Préparer les données artistes pour le JS
$artists_js = json_encode(array_values($artists));
?>

<style>
    .vs-admin-bloc {background:#232328;border-radius:14px;padding:32px 18px 16px 18px;box-shadow:0 4px 18px #0007;max-width:680px;margin:40px auto;}
    .vs-admin-title {color:#ff8c00;font-weight:bold;font-size:1.35em;margin-bottom:24px;}
    .duel-row-admin {display:flex;align-items:center;justify-content:center;gap:2.2rem;margin-bottom:20px;}
    .artist-admin-card {background:#fff;border-radius:14px;padding:13px 18px;text-align:center;min-width:160px;}
    .artist-admin-card img {width:75px;height:75px;object-fit:cover;border-radius:12px;background:#f0f0f0;margin-bottom:7px;}
    .artist-admin-card .votes {color:#25c56e;font-weight:bold;}
    .vs-admin-label {font-size:2.3em;font-weight:700;color:#ffbe3e;}
    .admin-form-label {color:#eee;}
    .vs-form-row {margin-bottom:16px;}
    .search-container {position:relative;}
    .artist-results {position:absolute;width:100%;max-height:300px;overflow-y:auto;background:#333;border-radius:5px;z-index:10;display:none;}
    .artist-option {padding:10px;cursor:pointer;border-bottom:1px solid #444;}
    .artist-option:hover {background:#444;}
    .artist-option img {width:30px;height:30px;object-fit:cover;border-radius:50%;margin-right:10px;}
    @media (max-width:650px){ .duel-row-admin{flex-direction:column;gap:1.4rem;} .vs-admin-bloc{padding:18px 2vw;} }
</style>

<div class="vs-admin-bloc">
    <div class="vs-admin-title">Duel VS de la semaine</div>

    <?php if (!empty($msg)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <?php if ($duel && isset($alist[$duel['artist1_id']]) && isset($alist[$duel['artist2_id']])): ?>
    <div class="duel-row-admin mb-4">
        <div class="artist-admin-card">
            <img src="<?= htmlspecialchars($alist[$duel['artist1_id']]['img_url']) ?>" alt="">
            <div><?= htmlspecialchars($alist[$duel['artist1_id']]['name']) ?></div>
            <div class="votes"><?= $votes1 ?> vote<?= $votes1>1?'s':'' ?></div>
        </div>
        <div class="vs-admin-label">VS</div>
        <div class="artist-admin-card">
            <img src="<?= htmlspecialchars($alist[$duel['artist2_id']]['img_url']) ?>" alt="">
            <div><?= htmlspecialchars($alist[$duel['artist2_id']]['name']) ?></div>
            <div class="votes" style="color:#ff8c00;"><?= $votes2 ?> vote<?= $votes2>1?'s':'' ?></div>
        </div>
    </div>
    <div style="margin-bottom:26px;text-align:center;font-size:1.01em;">
        <span style="color:#fff;"><b>Début :</b> <?= htmlspecialchars($duel['date_start']??'-') ?></span>
        &nbsp;|&nbsp;
        <span style="color:#fff;"><b>Fin :</b> <?= htmlspecialchars($duel['date_end']??'-') ?></span>
    </div>
    <?php else: ?>
        <div class="alert alert-warning">Aucun duel VS configuré.</div>
    <?php endif; ?>

    <!-- Formulaire de modification -->
    <form method="post" id="vsAdminForm">
        <div class="row">
            <!-- Artiste 1 avec barre de recherche -->
            <div class="col-md-5 vs-form-row">
                <label class="admin-form-label" for="artist1_search">Artiste 1</label>
                <div class="search-container">
                    <input type="text" 
                           class="form-control" 
                           id="artist1_search" 
                           placeholder="Rechercher un artiste..."
                           autocomplete="off"
                           value="<?= $duel && isset($alist[$duel['artist1_id']]) ? htmlspecialchars($alist[$duel['artist1_id']]['name']) : '' ?>">
                    <input type="hidden" name="artist1" id="artist1" value="<?= $duel ? $duel['artist1_id'] : '' ?>">
                    <div class="artist-results" id="artist1_results"></div>
                </div>
            </div>
            
            <div class="col-md-2 vs-form-row" style="display:flex;align-items:end;justify-content:center;">
                <span class="vs-admin-label">VS</span>
            </div>
            
            <!-- Artiste 2 avec barre de recherche -->
            <div class="col-md-5 vs-form-row">
                <label class="admin-form-label" for="artist2_search">Artiste 2</label>
                <div class="search-container">
                    <input type="text" 
                           class="form-control" 
                           id="artist2_search" 
                           placeholder="Rechercher un artiste..."
                           autocomplete="off"
                           value="<?= $duel && isset($alist[$duel['artist2_id']]) ? htmlspecialchars($alist[$duel['artist2_id']]['name']) : '' ?>">
                    <input type="hidden" name="artist2" id="artist2" value="<?= $duel ? $duel['artist2_id'] : '' ?>">
                    <div class="artist-results" id="artist2_results"></div>
                </div>
            </div>
        </div>
        <div class="row mt-3 mb-2">
            <div class="col-6">
                <label class="admin-form-label" for="date_start">Date début</label>
                <input type="datetime-local" class="form-control" name="date_start" id="date_start"
                       value="<?= isset($duel['date_start']) ? date('Y-m-d\TH:i', strtotime($duel['date_start'])) : '' ?>" required>
            </div>
            <div class="col-6">
                <label class="admin-form-label" for="date_end">Date fin</label>
                <input type="datetime-local" class="form-control" name="date_end" id="date_end"
                       value="<?= isset($duel['date_end']) ? date('Y-m-d\TH:i', strtotime($duel['date_end'])) : '' ?>" required>
            </div>
        </div>
        <div class="d-grid gap-2 mt-3">
            <button class="btn btn-warning" type="submit">Mettre à jour le duel</button>
        </div>
    </form>
</div>

<script>
    // Données des artistes
    const artists = <?= $artists_js ?>;
    
    // Fonction de recherche
    function searchArtists(term, resultsContainer) {
        term = term.toLowerCase().trim();
        resultsContainer.innerHTML = '';
        
        if (!term) {
            resultsContainer.style.display = 'none';
            return;
        }
        
        const filtered = artists.filter(artist => 
            artist.name.toLowerCase().includes(term)
        );
        
        if (filtered.length === 0) {
            resultsContainer.innerHTML = '<div class="artist-option">Aucun résultat</div>';
            resultsContainer.style.display = 'block';
            return;
        }
        
        filtered.forEach(artist => {
            const option = document.createElement('div');
            option.className = 'artist-option';
            option.dataset.id = artist.id;
            option.innerHTML = `
                <img src="${artist.img_url}" alt="${artist.name}">
                ${artist.name}
            `;
            resultsContainer.appendChild(option);
        });
        
        resultsContainer.style.display = 'block';
    }
    
    // Initialisation des barres de recherche
    function initSearch(inputId, resultsId, hiddenId) {
        const searchInput = document.getElementById(inputId);
        const resultsContainer = document.getElementById(resultsId);
        const hiddenInput = document.getElementById(hiddenId);
        
        searchInput.addEventListener('input', () => {
            searchArtists(searchInput.value, resultsContainer);
        });
        
        resultsContainer.addEventListener('click', (e) => {
            if (e.target.classList.contains('artist-option')) {
                const artist = artists.find(a => a.id == e.target.dataset.id);
                if (artist) {
                    searchInput.value = artist.name;
                    hiddenInput.value = artist.id;
                    resultsContainer.style.display = 'none';
                }
            }
        });
        
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
                resultsContainer.style.display = 'none';
            }
        });
    }
    
    // Initialisation des deux barres de recherche
    document.addEventListener('DOMContentLoaded', () => {
        initSearch('artist1_search', 'artist1_results', 'artist1');
        initSearch('artist2_search', 'artist2_results', 'artist2');
    });
    
    // Ajax reload après update sans recharger la page principale
    document.getElementById('vsAdminForm').onsubmit = function(e){
        e.preventDefault();
        var form = this;
        var data = new FormData(form);
        fetch('admin_ajax_vs.php', { method:'POST', body:data })
          .then(r=>r.text())
          .then(html=>{
            document.querySelector('.vs-admin-bloc').outerHTML = html;
          });
    };
</script>