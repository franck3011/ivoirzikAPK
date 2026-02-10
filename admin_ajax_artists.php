<?php
require_once __DIR__ . '/config.php';

// Gestion robuste du paramètre 'page'
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 8;
$offset = ($current_page - 1) * $per_page;

// Requête paginée sécurisée
$stmt = $pdo->prepare("SELECT * FROM artists ORDER BY name LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$artists = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Comptage total
$total_artists = $pdo->query("SELECT COUNT(*) FROM artists")->fetchColumn();
$total_pages = max(1, ceil($total_artists / $per_page));
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Gestion des artistes</h2>
    <!-- Bouton pour ajouter un artiste -->
</div>

<table class="table table-dark table-striped table-bordered align-middle">
    <thead>
        <tr>
            <th>N°</th>
            <th>Photo</th>
            <th>Nom</th>
            <th>Bio</th>
            <th>Votes</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if(empty($artists)): ?>
        <tr>
            <td colspan="6" class="text-center text-muted">Aucun artiste trouvé.</td>
        </tr>
    <?php else: 
        $start_number = ($current_page - 1) * $per_page + 1;
        foreach($artists as $index => $artist): 
            $current_number = $start_number + $index;
            
            // Préparation de la bio courte (2 lignes)
            $short_bio = $artist['bio'];
            $show_read_more = false;
            if (strlen($short_bio) > 120) {
                $short_bio = substr($short_bio, 0, 120) . '...';
                $show_read_more = true;
            }
    ?>
        <tr>
            <td><?= $current_number ?></td>
            <td>
                <?php if (!empty($artist['img_url'])): ?>
                    <img src="<?= htmlspecialchars($artist['img_url']) ?>" style="width:44px;height:44px;border-radius:8px;object-fit:cover;border:2px solid #ffbe3e;">
                <?php else: ?>
                    <span style="color:#888;">—</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($artist['name']) ?></td>
            <td style="max-width:180px;">
                <div style="max-height: 3em; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                    <?= htmlspecialchars($short_bio) ?>
                </div>
                <?php if ($show_read_more): ?>
                    <button class="btn btn-link btn-sm p-0 text-warning read-more-btn" 
                            data-artist-id="<?= $artist['id'] ?>"
                            data-artist-name="<?= htmlspecialchars($artist['name']) ?>"
                            data-bio="<?= htmlspecialchars($artist['bio']) ?>">
                        Lire plus
                    </button>
                <?php endif; ?>
            </td>
            <td><b><?= (int)$artist['vote_count'] ?></b></td>
            <td>
                <button class="btn btn-info btn-sm edit-artist-btn" data-id="<?= $artist['id'] ?>">Modifier</button>
                <button class="btn btn-danger btn-sm delete-artist-btn" data-id="<?= $artist['id'] ?>">Supprimer</button>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>

<?php if($total_pages > 1): ?>
<nav aria-label="Page navigation">
    <ul class="pagination justify-content-center">
        <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page - 1])) ?>" aria-label="Précédent">
                <span aria-hidden="true">&laquo;</span>
            </a>
        </li>
        
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?= $i === $current_page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                    <?= $i ?>
                </a>
            </li>
        <?php endfor; ?>
        
        <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page + 1])) ?>" aria-label="Suivant">
                <span aria-hidden="true">&raquo;</span>
            </a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<!-- Remplacez le modal Bootstrap par ceci -->
<div id="bioPopup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:10000; padding:20px; overflow:auto;">
    <div style="max-width:800px; margin:50px auto; background:#222; padding:20px; border-radius:10px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3>Biographie complète</h3>
            <button id="closePopup" style="background:#ff3333; border:none; color:white; padding:5px 10px; border-radius:5px; cursor:pointer;">Fermer</button>
        </div>
        <h4 id="artistName" style="color:#ffbe3e;"></h4>
        <p id="fullBioContent" style="white-space:pre-wrap;"></p>
    </div>
</div>

<script>
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('read-more-btn')) {
        const artistName = e.target.getAttribute('data-artist-name');
        const fullBio = e.target.getAttribute('data-bio');
        
        document.getElementById('artistName').textContent = artistName;
        document.getElementById('fullBioContent').textContent = fullBio;
        document.getElementById('bioPopup').style.display = 'block';
    }
    
    if (e.target.id === 'closePopup') {
        document.getElementById('bioPopup').style.display = 'none';
    }
});
</script>



 <!-- Debug: décommentez pour vérifier les valeurs -->
<div class="text-center text-muted small mt-3" style="color: #fff !important;">
    Page: <?= $current_page ?>/<?= $total_pages ?> | 
    Artistes: <?= $total_artists ?> | 
    Début: <?= $start_number ?>
</div>
