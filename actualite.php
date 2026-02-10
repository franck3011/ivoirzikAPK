<?php
require_once __DIR__.'/config.php';
$collabAds = [];
$q = $pdo->query("SELECT * FROM publicites ORDER BY FIELD(emplacement,'gauche_haut','gauche_bas','droite_haut','droite_bas')");
while ($row = $q->fetch(PDO::FETCH_ASSOC)) $collabAds[] = $row;

// Chemin de la photo détourée
$artistImage = 'img actualite/mix.png';

// AJOUT ICI : on charge les blocs depuis le fichier JSON géré par admin_blog.php
$blogFile = __DIR__.'/blog_data.json';
if (file_exists($blogFile)) {
    $blogArticles = json_decode(file_get_contents($blogFile), true);
    if (!is_array($blogArticles)) $blogArticles = [];
} else {
    // Fallback (jamais utilisé si admin_blog.php fonctionne)
    $blogArticles = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Blog Musique ivoirienne – Ivoire Zik</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="ajax/all.min.css" rel="stylesheet"/>
    <style>
        html, body { margin:0; padding:0; font-family: 'Segoe UI',sans-serif; background: #000 !important; }
        body { padding-top: 28px; background: #000 !important; }
        .navbar-custom { background: linear-gradient(90deg, #ff8c00, #25c56e); position: fixed; top:0; left:0; right:0; z-index:1030; }
        .blog-mosaic {
            display: grid; grid-template-columns: 1fr 1fr; gap: 30px; max-width: 1100px; margin: 0 auto 42px auto;
        }
        @media (max-width:900px){ .blog-mosaic{ grid-template-columns:1fr; gap:18px;} }
        .blog-card {
            background: #fff !important; border-radius: 13px; box-shadow: 0 3px 16px #0001;
            padding: 22px 25px; position:relative; transition: box-shadow .11s, transform .11s;
            display: flex; flex-direction: column; min-height: 240px;
        }
        .blog-card:hover { box-shadow:0 6px 28px #0002; transform:translateY(-2px);}
        .blog-top-row {
            display: flex; align-items: flex-start; position: relative; min-height: 60px;
        }
        .blog-artist-img {
            width:50px; height:50px;
            object-fit: contain;
            margin-left: auto;
            margin-top: -6px;
            display: block;
            background: none !important;
            border: none !important;
            box-shadow: none !important;
        }
        @media (max-width:700px){
            .blog-artist-img{ width:48px; height:48px; margin-top:-3px;}
        }
        .blog-meta { color:#888; font-size: .98rem; margin-bottom:7px; }
        .blog-title { font-size:1.16rem; font-weight:600; color:#191919; margin-bottom:7px;}
        .blog-summary { color: #2b2b2b; font-size:.97rem; margin-bottom: 11px; flex:1;}
        .blog-tags { margin-bottom:9px;}
        .blog-tag {
            display: inline-block; background: #e4f8e8; color: #25c56e;
            font-size: 0.87em; padding: 2px 12px; border-radius: 9px; margin-right:7px; font-weight:600;
        }
        .blog-tag.Coupé-décalé { background: #fff3e2; color: #ff8c00;}
        .blog-tag.Rap { background: #fff0ef; color: #e24d06;}
        .blog-tag.Afrobeat { background: #e8f4ff; color: #4079e2;}
        .blog-tag.Culture { background: #fff4df; color: #ffbe2e;}
        .blog-tag.Urbain { background: #efebfa; color: #8045e4;}
        .blog-tag.Tradition { background: #f3f3f3; color: #888;}
        .blog-tag.Jeunesse { background: #f9eefb; color: #c04ee6;}
        .blog-tag.Société { background: #e7faf9; color: #009f88;}
        .blog-tag.Femmes { background: #fde7f2; color: #e44d9e;}
        .blog-tag.Playlist { background: #e8e4ff; color: #764be2;}
        .blog-tag.Zouglou { background: #f2fff0; color: #37b529;}
        .blog-tag.Portrait { background: #fff6e4; color: #e29426;}
        .blog-tag.Studio { background: #e5f7ff; color: #2196f3;}
        .blog-tag.Production { background: #fffbe7; color: #bfa104;}
        .blog-card .blog-readmore {
            color: #25c56e; border:none; background:transparent; font-weight: bold; font-size:.99rem; text-decoration:underline; cursor:pointer; transition:color .13s;
        }
        .blog-card .blog-readmore:hover { color:#ff8c00;}
        .modal-blog-overlay {
            display: none; position:fixed; z-index:99999; top:0; left:0; width:100vw; height:100vh;
            background:rgba(0,0,0,0.64); align-items: center; justify-content: center;
        }
        .modal-blog-box {
            background:#fff; border-radius:15px; max-width:540px; min-width:240px; padding:34px 26px 26px 26px;
            position:relative; color: #181818; max-height: 80vh; overflow-y: auto;
        }
        .modal-blog-close {
            position:absolute; top:15px; right:22px; font-size:2.1rem; color:#ff8c00; cursor:pointer; border:none; background:none;
            font-weight:bold; z-index:1;
        }
        .modal-blog-title { font-size:1.38rem; font-weight:bold; margin-bottom:8px;}
        .modal-blog-meta { color: #888; font-size:.99rem; margin-bottom:11px;}
        @media (max-width:800px) {
            .modal-blog-box { max-width:98vw; padding:20px 7px 12px 7px;}
        }
        footer { background: #222; color: #ccc; padding:20px 0; text-align: center; margin-top:40px;}
        footer a { color: #ff8c00;}
        footer a:hover { text-decoration: underline;}
        .hero-blog-phrase {
          background: #000000;
          color: #fff;
          border: solid 1px #383737;
          border-radius: 13px;
          font-size: 1.09rem;
          text-align: center;
          padding: 17px 14px 9px 14px;
          max-width: 980px;
          margin: 28px auto 25px auto;
          box-shadow: 0 4px 18px #ffe0ad1c;
          font-weight: 500;
        }
        .hero-blog-phrase .hero-blog-citation {
          display: block;
          margin-top: 8px;
          color: #fff;
          font-style: italic;
          font-size: 1.1em;
          letter-spacing: .01em;
        }
        .blog-title-head {
          font-size:2.15rem;
          font-weight:bold;
          color:#ff8c00;
          text-shadow:0 3px 16px #ff8c0044;
          letter-spacing:0.5px;
          margin-bottom:10px;
        }
        .blog-title-head i {
          color:#ff8c00;
          margin-right:11px;
        }
    </style>
</head>
<body>
<?php include 'menu.html'; ?>
<br>
<br>
<br>
<div style="width:100%;text-align:center;margin-top:10px;margin-bottom:0;">
    <span class="blog-title-head"><i class="fas fa-blog"></i>Blog Musique ivoirienne</span>
</div>

<div class="hero-blog-phrase">
  Plongez au cœur de la création, des tendances et des icônes de la musique ivoirienne.
  Découvrez chaque semaine de nouvelles analyses et récits inspirants sur vos genres préférés !
  <span class="hero-blog-citation">“La Côte d’Ivoire, c’est une scène musicale où chaque génération crée son propre tempo.”</span>
</div>
<br>
<br>
<div class="blog-mosaic">
    <?php foreach ($blogArticles as $i => $article): ?>
    <div class="blog-card">
        <div class="blog-top-row">
            <div>
                <div class="blog-meta">
                    Par <strong><?= htmlspecialchars($article['author']) ?></strong> •
                    <time datetime="<?= htmlspecialchars($article['date']) ?>">
                        <?php setlocale(LC_TIME, 'fr_FR.UTF-8'); echo strftime('%d %B %Y', strtotime($article['date'])); ?>
                    </time>
                </div>
                <div class="blog-tags">
                    <?php foreach ($article['tags'] as $tag): ?>
                        <span class="blog-tag <?= preg_replace('/\s+/','',$tag) ?>"><?= htmlspecialchars($tag) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <img class="blog-artist-img" src="<?= htmlspecialchars($artistImage) ?>" alt="Artiste Ivoirien">
        </div>
        <div class="blog-title"><?= htmlspecialchars($article['title']) ?></div>
        <div class="blog-summary"><?= htmlspecialchars($article['summary']) ?></div>
        <button class="blog-readmore" onclick="showBlogModal(<?= $i ?>)">Lire la suite</button>
    </div>
    <?php endforeach; ?>
</div>

<!-- PUBS EN BAS DU BLOG -->
<section id="collab-ads">
    <div class="row gx-4">
        <div class="col-md-3 collab-col">
            <?php foreach ($collabAds as $i=>$ad) if($i<2): ?>
                <div class="card collab-card mb-3">
                    <img src="<?= htmlspecialchars($ad['image']) ?>" alt="<?= htmlspecialchars($ad['titre']) ?>">
                    <div class="collab-card-body">
                        <h5 class="collab-card-title"><?= htmlspecialchars($ad['titre']) ?></h5>
                        <a href="<?= htmlspecialchars($ad['url']) ?>" class="btn btn-warning collab-card-cta" target="_blank">
                            <?= htmlspecialchars($ad['cta']) ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-6"></div>
        <div class="col-md-3 collab-col">
            <?php foreach ($collabAds as $i=>$ad) if($i>=2): ?>
                <div class="card collab-card mb-3">
                    <img src="<?= htmlspecialchars($ad['image']) ?>" alt="<?= htmlspecialchars($ad['titre']) ?>">
                    <div class="collab-card-body">
                        <h5 class="collab-card-title"><?= htmlspecialchars($ad['titre']) ?></h5>
                        <a href="<?= htmlspecialchars($ad['url']) ?>" class="btn btn-warning collab-card-cta" target="_blank">
                            <?= htmlspecialchars($ad['cta']) ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- MODAL POPUP ARTICLE -->
<div id="modalBlog" class="modal-blog-overlay" tabindex="-1">
  <div class="modal-blog-box">
    <button class="modal-blog-close" onclick="closeBlogModal()">×</button>
    <div class="modal-blog-title" id="modalBlogTitle"></div>
    <div class="modal-blog-meta" id="modalBlogMeta"></div>
    <div class="modal-blog-content" id="modalBlogContent"></div>
  </div>
</div>

<?php include 'footer.html'; ?>
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
const articles = <?= json_encode($blogArticles) ?>;
function showBlogModal(idx) {
    const article = articles[idx];
    document.getElementById('modalBlogTitle').textContent = article.title;
    document.getElementById('modalBlogMeta').innerHTML =
        'Par <strong>' + article.author + '</strong> • ' +
        new Date(article.date).toLocaleDateString('fr-FR', { year: 'numeric', month: 'long', day: 'numeric' });
    document.getElementById('modalBlogContent').innerHTML = article.content;
    document.getElementById('modalBlog').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeBlogModal() {
    document.getElementById('modalBlog').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('modalBlog').onclick = function(e){
    if(e.target === this) closeBlogModal();
};
document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') closeBlogModal();
});
</script>
</body>
</html>
