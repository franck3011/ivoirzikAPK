<?php

require_once __DIR__.'/config.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Article - Ivoire Zik</title>
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">

  <!-- Font Awesome pour les icônes -->
  <link rel="stylesheet" type="text/css" href="ajax/all.min.css">

  <style>
    /* Reset / styles de base */
    body,
    html {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background: #f4f4f4;
      /* Même padding-top que pour actualité, pour compenser navbar fixe (~28px ou ajusté) */
      padding-top: 28px;
    }

    /* Navbar gradient fixe en haut, identique à ta page Actualité */
    .navbar-custom {
      background: linear-gradient(90deg, #ff8c00, #25c56e);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1030;
    }
    .navbar-custom .navbar-brand {
      font-weight: bold;
      color: #fff;
    }
    .navbar-custom .nav-link {
      color: #fff;
    }
    .navbar-custom .nav-link.active {
      font-weight: bold;
      text-decoration: underline;
    }
    /* Inversion de l’icône toggler pour la rendre blanche */
    .navbar-toggler-icon {
      filter: invert(1);
    }

    /* Header de l’article, même look que page Actualité */
    .page-header {
      height: 30vh; /* Comme pour Actualité */
      background: linear-gradient(90deg, #ff8c00, #25c56e);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      margin: 0;
    }
    .page-header h1 {
      margin-top: 55px; /* Comme tu avais dans Actualité */
      margin-bottom: 0;
      font-size: 2rem;
    }

    main {
      padding-bottom: 40px;
    }

    /* Conteneur spécifique pour l’article */
    .article-container {
      max-width: 1100px;
      margin: 20px auto;
      padding: 0 15px;
    }
    /* Style pour l’image de l’article */
    .article-image {
      width: 100%;
      height: auto;
      border-radius: 8px;
      object-fit: cover;
      margin-bottom: 15px;
    }
    /* Date */
    .article-date {
      font-size: 0.9rem;
      color: #666;
      margin-bottom: 15px;
    }
    /* Contenu */
    .article-content {
      font-size: 1rem;
      line-height: 1.6;
    }
    /* Bouton retour */
    .btn-back {
      margin-top: 20px;
    }

    /* Footer léger, comme sur Actualité */
    footer {
      background: #222;
      color: #ccc;
      padding: 20px 0;
      text-align: center;
      margin-top: 40px;
    }
    footer a {
      color: #ff8c00;
      text-decoration: none;
    }
    footer a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <!-- Navbar fixe identique à Actualité -->
    <?php include '_menu.html'; ?>


  <!-- Header de la page article -->
  <header class="page-header">
    <h1 id="articleTitle"><i class="fas fa-newspaper me-2"></i> Titre de l’article</h1>
  </header>

  <main>
    <div class="article-container">
      <div class="row">
        <!-- Colonne image à gauche -->
        <div class="col-md-4">
          <img id="articleImage" src="" alt="Image article" class="article-image">
        </div>
        <!-- Colonne texte à droite -->
        <div class="col-md-8">
          <div class="article-date" id="articleDate">Date formatée</div>
          <div class="article-content" id="articleContent">
            Contenu complet ici...
          </div>
          <a href="actualite.html" class="btn btn-secondary btn-back">
            <i class="fas fa-arrow-left me-1"></i> Retour aux actualités
          </a>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer léger identique -->
  <?php include '_footer.html'; ?>


  <!-- Bootstrap JS -->
  <script src="js/script.js"></script>
  <script>
    // Même liste que dans actualité, avec fullContent si disponible
    const newsArticles = [
      {
        id: 1,
        title: "Ivoire Zik lance une nouvelle fonctionnalité de sondage en temps réel",
        date: "2025-06-15",
        image: "1.jpg", // remplace par URL ou chemin réel
        summary: "Découvrez notre dernière mise à jour …",
        fullContent: "<p>Nous sommes heureux de présenter la nouvelle fonctionnalité en temps réel : dès qu’un vote est soumis, les résultats sont mis à jour immédiatement sur l’interface. Cela offre plus de transparence et d’engagement. Voici les détails techniques…</p><p>Vous pouvez personnaliser le widget, etc.</p>",
        link: "article.html?id=1"
      },
      {
        id: 2,
        title: "Interview exclusive : Burna Boy parle de ses projets à venir",
        date: "2025-06-10",
        image: "1.jpg",
        summary: "Un entretien en profondeur …",
        fullContent: "<p>Dans cette interview, Burna Boy évoque son prochain album …</p>",
        link: "article.html?id=2"
      },
      {
        id: 3,
        title: "Top 5 des tendances musicales en Côte d'Ivoire cet été",
        date: "2025-06-05",
        image: "1.jpg",
        summary: "Analyse des morceaux les plus écoutés …",
        fullContent: "<p>1. Artiste A avec le hit X…<br>2. Artiste B en ascension…</p>",
        link: "article.html?id=3"
      },
      {
        id: 4,
        title: "Comment participer à nos sondages et gagner des récompenses",
        date: "2025-05-28",
        image: "1.jpg",
        summary: "Guide pas à pas …",
        fullContent: "<p>Pour maximiser vos chances de gagner, commencez par…</p>",
        link: "article.html?id=4"
      },
      {
        id: 5,
        title: "Zoom sur l’application PWA : installez Ivoire Zik sur votre mobile",
        date: "2025-05-20",
        image: "1.jpg",
        summary: "Découvrez comment installer …",
        fullContent: "<p>La PWA permet d’accéder rapidement à Ivoire Zik, installer sur l’écran d’accueil …</p>",
        link: "article.html?id=5"
      }
      // … ajoute d’autres articles si besoin
    ];

    // Formate la date en français
    function formatDate(dateStr) {
      const mois = [
        "janvier","février","mars","avril","mai","juin",
        "juillet","août","septembre","octobre","novembre","décembre"
      ];
      const d = new Date(dateStr);
      if (isNaN(d)) return dateStr;
      const day = d.getDate();
      const monthName = mois[d.getMonth()];
      const year = d.getFullYear();
      return `${day} ${monthName} ${year}`;
    }

    document.addEventListener('DOMContentLoaded', () => {
      // Récupérer id depuis URL, ex ?id=3
      const params = new URLSearchParams(window.location.search);
      const idParam = params.get('id');
      const idNum = idParam ? parseInt(idParam, 10) : null;

      // Sélection de l'article
      const article = newsArticles.find(a => a.id === idNum);
      const titleEl = document.getElementById('articleTitle');
      const imgEl = document.getElementById('articleImage');
      const dateEl = document.getElementById('articleDate');
      const contentEl = document.getElementById('articleContent');

      if (!article) {
        // Si aucun article trouvé
        titleEl.textContent = "Article non trouvé";
        imgEl.style.display = 'none';
        dateEl.textContent = "";
        contentEl.innerHTML = "<p>Désolé, l’article demandé n’existe pas.</p>";
        return;
      }

      // Affichage
      titleEl.textContent = article.title;
      imgEl.src = article.image;
      imgEl.alt = article.title;
      dateEl.textContent = formatDate(article.date);
      if (article.fullContent) {
        contentEl.innerHTML = article.fullContent;
      } else {
        contentEl.innerHTML = `<p>${article.summary}</p><p><em>Contenu complet non disponible.</em></p>`;
      }
    });
  </script>
</body>
</html>
