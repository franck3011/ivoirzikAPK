<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation du mot de passe | Espace artiste</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-bg: #000000;
            --card-bg: #111111;
            --accent: #ff8c00;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --transition: all 0.3s ease;
        }
        
        body {
            background-color: var(--primary-bg);
            color: var(--text-light);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 0;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .logo-container {
            text-align: center;
            margin: 30px 0;
            animation: fadeInDown 1s ease;
        }
        
        .logo {
            color: var(--accent);
            font-size: 2.5rem;
            font-weight: 700;
            letter-spacing: 2px;
        }
        
        .logo span {
            color: var(--text-light);
        }
        
        .container {
            width: 80%;
            max-width: 100%;
            margin: auto;
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px 0;
        }
        
        .form-container {
            background-color: var(--card-bg);
            padding: 40px;
            border-radius: 15px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transform: translateY(0);
            transition: var(--transition);
            animation: fadeInUp 0.8s ease 0.3s both;
        }
        
        .btn-warning {
            background-color: #232323;
            border: 2px solid #ffbe3e;
            border-radius: 10px;
            color: #ffd581;
            font-weight: 600;
            padding: 12px;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(255, 140, 0, 0.3);
        }
        
        .btn-warning:hover {
            background-color: #ff6a00;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 140, 0, 0.5);
        }
        
        .btn-link {
            color: var(--accent);
            transition: var(--transition);
            text-decoration: none;
        }
        
        .btn-link:hover {
            color: #ff6a00;
            text-decoration: underline;
        }
        
        .form-control {
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-light);
            padding: 12px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.08);
            border-color: var(--accent);
            box-shadow: 0 0 0 0.25rem rgba(255, 140, 0, 0.25);
            color: var(--text-light);
        }
        
        .form-label {
			color: #25c56e;
			font-weight: 500;
        }
        
        footer {
            background-color: #000;
            color: var(--accent);
            padding: 20px 0;
            text-align: center;
            width: 100%;
            border-top: 1px solid rgba(255, 140, 0, 0.2);
            margin-top: auto;
        }
        
        .footer-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-muted);
        }
        
        .password-container {
            position: relative;
        }
        
        .alert {
            background-color: rgba(255, 140, 0, 0.15);
            border: 1px solid rgba(255, 140, 0, 0.3);
            color: var(--accent);
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 1;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 2px solid var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            color: var(--accent);
        }
        
        .step.active .step-number {
            background: var(--accent);
            color: #000;
        }
        
        .step-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .step.active .step-label {
            color: var(--text-light);
            font-weight: 500;
        }
        
        .step-indicator::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10%;
            width: 80%;
            height: 2px;
            background: var(--accent);
            z-index: 0;
        }
        
        /* Responsive design */
        @media (max-width: 575.98px) {
            .container {
                width: 95%;
                padding: 10px;
            }
            
            .form-container {
                padding: 25px;
            }
            
            .logo {
                font-size: 1.8rem;
            }
            
            .step-label {
                font-size: 0.8rem;
            }
        }

        @media (min-width: 576px) and (max-width: 767.98px) {
            .container {
                width: 90%;
            }
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            .container {
                width: 85%;
            }
        }
    </style>
</head>
<body>
    <div class="logo-container">
        <div class="logo"><span>ESPACE ARTISTE</span></div>
    </div>
    
    <div class="container">
        <div class="form-container">
            <a href="login_artist_espace.php" class="btn btn-warning mb-4 w-100">
                <i class="fas fa-arrow-left me-2"></i> Retour à la connexion
            </a>

            <h2 class="text-center mb-4"><i class="fas fa-key me-2"></i>Réinitialiser votre mot de passe</h2>
            
            <div class="step-indicator">
                <div class="step active">
                    <div class="step-number">1</div>
                    <div class="step-label">Vérification</div>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-label">Réinitialisation</div>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-label">Confirmation</div>
                </div>
            </div>
            
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle me-2"></i>Un lien de réinitialisation vous sera envoyé par email
            </div>
            
            <form id="passwordResetForm">
                <div class="mb-4">
                    <label for="email" class="form-label">Adresse email associée à votre compte</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" id="email" name="email" required class="form-control" placeholder="votre@email.com">
                    </div>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-warning" style=" background: #ffd600 !important;color: #000 !important;">
                        <i class="fas fa-paper-plane me-2"></i>Envoyer le lien de réinitialisation
                    </button>
                </div>
                
                <div class="text-center mt-4">
                    <p class="text-muted" style="color: #9b9999 !important;">Vous n'avez pas reçu l'email? 
<!--                         <a href="#" class="btn-link" id="resendLink">
                            <i class="fas fa-redo me-2"></i>Renvoyer
                        </a> -->
                    </p>
                </div>
            </form>
            
            <div id="successMessage" class="d-none">
                <div class="alert alert-success text-center">
                    <i class="fas fa-check-circle fa-2x mb-3"></i>
                    <h4>Email envoyé avec succès!</h4>
                    <p>Un lien de réinitialisation a été envoyé à votre adresse email.</p>
                    <p class="text-muted" style="color:#fff !important;">Veuillez vérifier votre boîte de réception.</p>
                </div>
                
<!--                 <div class="text-center mt-4">
                    <a href="login_artist_espace.php" class="btn btn-warning">
                        <i class="fas fa-sign-in-alt me-2"></i>Retour à la connexion
                    </a>
                </div> -->
            </div>
        </div>
    </div>
    
    <footer>
        <div class="footer-container">
            <p>&copy; 2023 ArtSpace. Tous droits réservés.</p>
            <p class="text-muted" style="color: #9b9999 !important;">Sécurité et confidentialité garanties</p>
        </div>
    </footer>
    
    <script>
        document.getElementById('passwordResetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Simuler l'envoi de l'email
            const email = document.getElementById('email').value;
            
            if(email) {
                // Afficher le message de succès
                document.getElementById('passwordResetForm').classList.add('d-none');
                document.getElementById('successMessage').classList.remove('d-none');
                
                // Animation de transition
                const formContainer = document.querySelector('.form-container');
                formContainer.style.animation = 'none';
                setTimeout(() => {
                    formContainer.style.animation = 'fadeInUp 0.8s ease';
                }, 10);
            }
        });
        
        document.getElementById('resendLink').addEventListener('click', function(e) {
            e.preventDefault();
            
            // Simuler le renvoi de l'email
            const email = document.getElementById('email').value;
            
            if(email) {
                // Afficher un message temporaire
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Nouveau lien envoyé à votre adresse email';
                
                const form = document.getElementById('passwordResetForm');
                form.parentNode.insertBefore(alert, form.nextSibling);
                
                // Supprimer le message après 3 secondes
                setTimeout(() => {
                    alert.remove();
                }, 3000);
            }
        });
    </script>
</body>
</html>