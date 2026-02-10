<?php

require_once __DIR__.'/config.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact - Ivoire Zik</title>
   <!-- Bootstrap CSS -->
  <link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">    
  <!-- Font Awesome -->
  <link rel="stylesheet" type="text/css" href="ajax/all.min.css">
  
  <style>
    /* Reset / styles de base */
    body, html {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background: #000000 !important;
      /* Même padding-top que tes pages pour navbar fixe */
      padding-top: 28px;
      color: #ffffff !important;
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
    /* Header “Contact” sous la navbar */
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
    /* Conteneur du formulaire */
    .contact-container {
      max-width: 700px;
      margin: 0 auto;
      padding: 0 15px;
    }
    .form-control, .btn {
      border-radius: 4px;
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

  <!-- Header “Contact” -->
  <header class="page-header">
    <h1><i class="fas fa-envelope me-2"></i>Contact</h1>
  </header>

    <br>
    <br>
    <br>

  <main>
    <div class="contact-container">
      <p class="mb-4">Vous avez des questions, des suggestions ou besoin d’assistance ? Envoyez-nous un message via le formulaire ci-dessous, ou contactez-nous directement par email.</p>
      <!-- Formulaire de contact -->
      <form id="contactForm" novalidate>
        <div class="mb-3">
          <label for="name" class="form-label">Nom complet</label>
          <input type="text" class="form-control" id="name" placeholder="Votre nom complet" required>
          <div class="invalid-feedback">Veuillez entrer votre nom.</div>
        </div>
        <div class="mb-3">
          <label for="email" class="form-label">Adresse email</label>
          <input type="email" class="form-control" id="email" placeholder="Votre email" required>
          <div class="invalid-feedback">Veuillez entrer une adresse email valide.</div>
        </div>
        <div class="mb-3">
          <label for="subject" class="form-label">Sujet</label>
          <input type="text" class="form-control" id="subject" placeholder="Sujet du message" required>
          <div class="invalid-feedback">Veuillez indiquer le sujet.</div>
        </div>
        <div class="mb-3">
          <label for="message" class="form-label">Message</label>
          <textarea class="form-control" id="message" rows="5" placeholder="Votre message" required></textarea>
          <div class="invalid-feedback">Veuillez écrire votre message.</div>
        </div>
        <button type="submit" class="btn btn-primary">Envoyer</button>
      </form>
      <hr class="my-5">
      <h5>Contact direct :</h5>
      <p><i class="fas fa-envelope me-2"></i>Email : <a href="mailto:contact@votetonartiste.com">contact@votetonartiste.com</a></p>
      <p><i class="fas fa-phone me-2"></i>Téléphone : +225 01 01 01 01 01 / +225 01 01 01 01 01 / +225 01 01 01 01 01 </p>
      <p><i class="fas fa-map-marker-alt me-2"></i>Adresse : Abidjan, Côte d'Ivoire</p>
    </div>
  </main>

  <!-- Footer léger -->
  <?php include 'footer.html'; ?>


  <!-- Bootstrap JS -->
  <script src="js/script.js"></script>
  <script>
    // Validation simple du formulaire côté client
    (function() {
      'use strict';
      const form = document.getElementById('contactForm');
      form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        } else {
          event.preventDefault();
          // Ici, tu peux implémenter l'envoi réel (via fetch vers API, ou mailto, etc.)
          // Pour l'exemple, on affiche une alerte et on réinitialise le formulaire
          alert('Merci ! Votre message a été envoyé.');
          form.reset();
        }
        form.classList.add('was-validated');
      }, false);
    })();
  </script>
</body>
</html>
