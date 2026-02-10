
<?php

require_once __DIR__.'/config.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>À propos - Ivoire Zik</title>
  <!-- Bootstrap CSS -->
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome pour icônes -->
  <link href="ajax/all.min.css" rel="stylesheet">
  <style>
    /* Reset / styles de base */
    body, html {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background: #000000 !important;
      padding-top: 28px;
    }
    /* Navbar gradient fixe en haut */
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
    .navbar-toggler-icon {
      filter: invert(1);
    }
    /* Header “À propos” sous la navbar */
    .page-header {
      /*height: 30vh;*/
      /*background: linear-gradient(90deg, #ff8c00, #25c56e);*/
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      margin: 0;
    }
    .page-header h1 {
      margin-top: 55px;
      margin-bottom: 0;
      font-size: 2rem;
    }
    main {
      padding-bottom: 40px;
    }
    /* Conteneur de la section À propos */
    .about-container {
      max-width: 900px;
      margin: 0 auto;
      padding: 0 15px;
    }
    .about-section {
      margin-bottom: 40px;
    }
    .team-card {
      border: none;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      transition: transform 0.2s, box-shadow 0.2s;
      background: #fff;
      text-align: center;
      padding: 20px;
    }
    .team-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 6px 16px rgba(0,0,0,0.15);
    }
    .team-card img {
      width: 120px;
      height: 120px;
      object-fit: cover;
      border-radius: 50%;
      margin-bottom: 15px;
    }
    .team-card h5 {
      margin-bottom: 5px;
    }
    .team-card p {
      margin-bottom: 10px;
      color: #555;
    }
    .btn-social {
      color: #333;
      margin: 0 5px;
      font-size: 1.2rem;
    }
    .btn-social:hover {
      color: #ff8c00;
    }
    /* Footer léger */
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
  <!-- Navbar commun, fixe en haut -->
  <?php include 'menu.html'; ?>

  <!-- Header “À propos” -->
  <header class="page-header">
    <h1><i class="fas fa-info-circle me-2"></i>À propos</h1>
  </header>
  <br>
  <br>
  <br>
  <main>
    <div class="about-container">
      <!-- Section Vision/Mission -->
      <section class="about-section">
        <h2 style="color: #FFF;">Notre Mission</h2>
        <p style="color: #FFF;">
          Ivoire Zik vise à rapprocher les fans de leurs artistes préférés en offrant une plateforme interactive de vote, sondages et découvertes musicales. Nous souhaitons promouvoir les talents émergents en Côte d'Ivoire et au-delà, tout en garantissant transparence et engagement social.
        </p>
      </section>
      <!-- Section Histoire / Contexte -->
      <section class="about-section">
        <h2 style="color: #FFF;">Qui sommes-nous ?</h2>
        <p style="color: #FFF;">
          Fondée en 2025 par des passionnés de musique et de technologies web, Ivoire Zik est née du désir de donner une voix aux fans et d’aider les artistes à obtenir des retours en temps réel. Nous croyons en une communauté active et solidaire où chaque vote compte.
        </p>
      </section>
      <!-- Section Équipe -->
      <section class="about-section">
        <h2 style="color: #FFF;">Notre Équipe</h2>
        <div class="row">
          <!-- Exemple de membre ; duplique pour chaque membre -->
          <div class="col-md-4 mb-4">
            <div class="team-card">
              <img src="uploads/1.jpg" alt="Photo Membre Équipe">
              <h5 style="color:#ff8c00">Nom Membre 1</h5>
              <p>Fondateur / Développeur</p>
              <div>
                <a href="#" class="btn-social"><i class="fab fa-linkedin"></i></a>
                <a href="#" class="btn-social"><i class="fab fa-github"></i></a>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4">
            <div class="team-card">
              <img src="uploads/2.jpg" alt="Photo Membre Équipe">
              <h5 style="color:#ff8c00">Nom Membre 2</h5>
              <p>Designer UI/UX</p>
              <div>
                <a href="#" class="btn-social"><i class="fab fa-dribbble"></i></a>
                <a href="#" class="btn-social"><i class="fab fa-behance"></i></a>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4">
            <div class="team-card">
              <img src="uploads/3.jpg" alt="Photo Membre Équipe">
              <h5 style="color:#ff8c00">Nom Membre 3</h5>
              <p>Responsable Marketing</p>
              <div>
                <a href="#" class="btn-social"><i class="fab fa-twitter"></i></a>
                <a href="#" class="btn-social"><i class="fab fa-instagram"></i></a>
              </div>
            </div>
          </div>
          <!-- Ajoute d'autres membres si besoin -->
        </div>
      </section>
      <!-- Section Valeurs ou Partenaires -->
      <section class="about-section">
        <h2 style="color: #FFF;">Nos Valeurs</h2>
        <ul style="color: #FFF;">
          <li>Transparence et équité dans les votes</li>
          <li>Soutien aux artistes locaux et émergents</li>
          <li>Innovation et expérience utilisateur</li>
          <li>Communauté et engagement</li>
        </ul>
      </section>
      <!-- Section Contact rapide -->
      <section class="about-section">
        <h2 style="color: #FFF;">Contact Rapide</h2>
        <p><span style="color: #FFF;">Pour toute question ou partenariat, écrivez-nous à </span><a href="mailto:contact@votetonartiste.com">contact@votetonartiste.com</a>.</p>
      </section>
    </div>
  </main>

  <!-- Footer léger -->
  <?php include 'footer.html'; ?>


  <!-- Bootstrap JS -->
  <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
