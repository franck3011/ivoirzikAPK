<?php
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php
require_once __DIR__.'/config.php';

// Musiques
$q = $pdo->query("SELECT id FROM musics");
while($r = $q->fetch(PDO::FETCH_ASSOC)){
    echo "<url><loc>http://localhost/projet/ivoirezik/musique.php={$r['id']}</loc></url>\n";
}

// Articles (adapte le nom de la table si besoin)
$q = $pdo->query("SELECT id FROM actualites");
while($r = $q->fetch(PDO::FETCH_ASSOC)){
    echo "<url><loc>http://localhost/projet/ivoirezik/actualite.php={$r['id']}</loc></url>\n";
}

// Tu peux ajouter d’autres sections (actu, playlists, pages statiques, etc.)
?>
</urlset>
