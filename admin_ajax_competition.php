<?php
require_once __DIR__.'/config.php';

// Charger les artistes déjà sélectionnés (limiter à 20)
$artists_selected = [];
$res = $pdo->query("SELECT ca.artist_id, a.name, a.img_url 
    FROM competition_artists ca 
    LEFT JOIN artists a ON ca.artist_id = a.id LIMIT 20");
while($row = $res->fetch()) {
    $artists_selected[] = [
        "id" => (int)$row['artist_id'],
        "name" => $row['name'],
        "img_url" => $row['img_url']
    ];
}

// Dates de début/fin actuelles
$start = '';
$end = '';
$dateRes = $pdo->query("SELECT start_time, end_time FROM competition_config LIMIT 1");
if($row = $dateRes->fetch()) {
    $start = date('Y-m-d\TH:i', strtotime($row['start_time']));
    $end   = date('Y-m-d\TH:i', strtotime($row['end_time']));
}
?>
<div class="container" style="max-width:800px;">
  <h2 class="mb-4" style="color:#fff;">Compétition – Gestion</h2>
  
  <div class="row mb-4">
    <div class="col-md-6">
      <label class="form-label text-light">Début de la compétition :</label>
      <input type="datetime-local" class="form-control mb-3" id="start_compet" name="start_compet" value="<?= htmlspecialchars($start) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label text-light">Fin de la compétition :</label>
      <input type="datetime-local" class="form-control mb-3" id="end_compet" name="end_compet" value="<?= htmlspecialchars($end) ?>">
    </div>
  </div>

  <label class="form-label text-light">Artistes en compétition (max 20) :</label>
  
  <input type="text" id="searchArtist" class="form-control mb-3" placeholder="Rechercher un artiste...">
  
  <div id="searchResults" style="background:#232328;padding:8px;border-radius:10px;margin-bottom:10px;"></div>

  <!-- Tableau pour afficher les artistes sélectionnés -->
  <table class="table table-dark table-striped">
    <thead>
      <tr>
        <th>#</th>
        <th>Nom de l'Artiste</th>
        <th>Image</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody id="artistTableBody">
      <!-- Les artistes déjà sélectionnés seront ajoutés ici dynamiquement -->
      <?php foreach ($artists_selected as $index => $artist): ?>
        <tr id="selected-row-<?= $artist['id'] ?>">
          <td><?= $index + 1 ?></td>
          <td><?= $artist['name'] ?></td>
          <td><img src="<?= $artist['img_url'] ?>" width="32" height="32" style="border-radius:50%;"></td>
          <td><button type="button" class="btn btn-sm btn-danger" onclick="removeArtist(<?= $artist['id'] ?>)">Retirer</button></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div id="selectedArtists" class="mb-2"></div>
  <input type="hidden" id="artists_ids">
  <button class="btn btn-warning" id="btnSaveComp">Mettre à jour</button>
  <button class="btn btn-danger" id="btnReset">Réinitialiser</button>
  <div id="msgComp" class="mt-3"></div>
  <div id="maxLimitMsg" style="color:red; display:none;">La sélection est pleine. Vous ne pouvez ajouter que 20 artistes.</div>
</div>

<style>
#selectedArtists { min-height:48px; }
#selectedArtists .selected-artist-badge {
    background: #fff;
    border-radius: 2em;
    padding: 5px 18px 5px 6px;
    display: inline-flex;
    align-items: center;
    margin: 2px 6px 2px 0;
    font-size: 1.08em;
    color: #191919;
    box-shadow: 0 2px 8px rgba(0,0,0,0.12);
}
#selectedArtists img {
    width: 34px; height: 34px; border-radius: 50%; object-fit: cover; margin-right: 9px; border:2px solid #ffbe3e;
}
#selectedArtists .btn {
    margin-left: 5px;
    padding: 2px 8px;
}
</style>

<script>
let selectedArtists = <?= json_encode($artists_selected) ?>;

// Fonction pour mettre à jour la liste des artistes sélectionnés dans le tableau
function updateSelectedArtists() {
  let html = '';
  selectedArtists.forEach((a, index) => {
    html += `<tr id="selected-row-${a.id}">
        <td>${index + 1}</td>
        <td>${a.name}</td>
        <td><img src="${a.img_url || 'https://via.placeholder.com/34x34'}" width="32" height="32" style="border-radius:50%;"></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeArtist(${a.id})">Retirer</button></td>
      </tr>`;
  });

  // Ajouter ceci après la mise à jour du tableau :
console.log("Artistes sélectionnés :", selectedArtists);

  document.getElementById('artistTableBody').innerHTML = html;
  document.getElementById('artists_ids').value = selectedArtists.map(a => a.id).join(',');
  // Si le nombre d'artistes sélectionnés atteint 20, bloquer l'ajout
  if (selectedArtists.length >= 20) {
    document.getElementById('searchArtist').disabled = true;
    document.getElementById('maxLimitMsg').style.display = 'block';
  } else {
    document.getElementById('searchArtist').disabled = false;
    document.getElementById('maxLimitMsg').style.display = 'none';
  }
}

// Fonction pour ajouter un artiste à la sélection
window.addArtist = function(id, name, img_url) {
  if (selectedArtists.length >= 20) return alert("Tu ne peux choisir que 20 artistes maximum !");
  if (!selectedArtists.some(a => a.id == id)) {
    selectedArtists.push({id:id, name:name, img_url:img_url});
    updateSelectedArtists();
  }
  document.getElementById('searchResults').innerHTML = '';
  document.getElementById('searchArtist').value = '';
};

// Fonction pour retirer un artiste de la sélection
window.removeArtist = function(id) {
  selectedArtists = selectedArtists.filter(a => a.id != id);
  updateSelectedArtists();
};

// Recherche AJAX d’artistes et affichage dans la liste (insensible à la casse)
document.getElementById('searchArtist').onkeyup = function() {
  let q = this.value.trim().toLowerCase();  // Convertir la recherche en minuscules
  if (q.length < 2) {
    document.getElementById('searchResults').innerHTML = '';
    return;
  }
  fetch('ajax_search_artists.php?q=' + encodeURIComponent(q))
    .then(r => r.json())
    .then(res => {
      let html = '';
      res.forEach(a => {
        // Comparer le nom en minuscules pour rendre la recherche insensible à la casse
        if (!selectedArtists.some(x => x.id == a.id)) {
          let artistNameLower = a.name.toLowerCase();
          if (artistNameLower.includes(q)) {
            html += `<div style="padding:5px 0;border-bottom:1px solid #393939;">
              <img src="${a.img_url || 'https://via.placeholder.com/32x32'}" width="32" style="border-radius:7px;vertical-align:middle;">
              <span style="color:#fff;font-weight:500;margin-left:8px;">${a.name}</span>
              <button type="button" class="btn btn-sm btn-success ms-3" onclick="addArtist(${a.id}, '${a.name.replace(/'/g,"\\'")}', '${a.img_url || ''}')">+ Ajouter</button>
            </div>`;
          }
        }
      });
      document.getElementById('searchResults').innerHTML = html || '<div class="text-muted">Aucun résultat.</div>';
    });
};

// Sauvegarde des artistes sélectionnés
document.getElementById('btnSaveComp').onclick = function() {
  let debut = document.getElementById('start_compet').value;
  let fin = document.getElementById('end_compet').value;
  let artists = selectedArtists.map(a=>a.id).join(',');
  if (!debut || !fin || !artists) {
    document.getElementById('msgComp').innerHTML = '<div class="alert alert-danger">Remplis toutes les infos et choisis au moins 1 artiste.</div>';
    return;
  }
  fetch('admin_ajax_competition_save.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
  start_compet: debut,
  end_compet: fin,
  artists_ids: artists
})
  }).then(r => r.text())
    .then(txt => {
      document.getElementById('msgComp').innerHTML = '<div class="alert alert-success">Compétition enregistrée !</div>';
    });
};

// Réinitialiser la sélection
document.getElementById('btnReset').onclick = function() {
  selectedArtists = [];
  updateSelectedArtists();
  // Effacer la recherche et les résultats
  document.getElementById('searchArtist').value = '';
  document.getElementById('searchResults').innerHTML = '';
  // Réactiver la recherche si elle a été désactivée
  document.getElementById('searchArtist').disabled = false;
  document.getElementById('maxLimitMsg').style.display = 'none';
};
</script>
