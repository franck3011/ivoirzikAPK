<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation du mot de passe | ArtSpace</title>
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
            background-image: radial-gradient(circle at 25% 50%, rgba(40, 43, 47, 0.8) 0%, rgba(24, 27, 31, 1) 80%);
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
            background-color:  #ffd600;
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
            font-weight: 500;
            color: #25c56e;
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
            background-color: #fff;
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
        
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 8px;
            background: #333;
            overflow: hidden;
            position: relative;
        }
        
        .password-strength-meter {
            height: 100%;
            width: 0%;
            transition: width 0.5s ease;
        }
        
        .password-rules {
            margin-top: 10px;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        
        .password-rules ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .password-rules li {
            margin-bottom: 5px;
        }
        
        .rule-valid {
            color: #4CAF50;
        }
        
        .rule-invalid {
            color: #f44336;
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
        
        .check-icon {
            color: #4CAF50;
            margin-right: 8px;
            display: none;
        }
        
        .check-icon.visible {
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="logo-container">
        <div class="logo"><span>ESPACE ARTISTE </span></div>
    </div>
    
    <div class="container">
        <div class="form-container">
            <h2 class="text-center mb-4"><i class="fas fa-key me-2"></i>Réinitialiser votre mot de passe</h2>
            
            <div class="alert alert-info text-center mb-4" style="color: #25c56e;">
                <i class="fas fa-user-circle me-2"></i>Deffinissez votre <strong> nouveau mot de passe
            </div></strong>
            
            <form id="passwordResetForm">
                <div class="mb-4">
                    <label for="newPassword" class="form-label">Nouveau mot de passe</label>
                    <div class="password-container">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" id="newPassword" name="newPassword" required class="form-control" placeholder="••••••••">
                        </div>
                        <span class="password-toggle" id="togglePassword1">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    
                    <div class="password-strength mt-2">
                        <div class="password-strength-meter" id="passwordStrength"></div>
                    </div>
                    
                    <div class="password-rules">
                        <ul>
                            <li id="rule-length">
                                <span class="check-icon" id="icon-length">✓</span>
                                Au moins 8 caractères
                            </li>
                            <li id="rule-uppercase">
                                <span class="check-icon" id="icon-uppercase">✓</span>
                                Au moins une majuscule
                            </li>
                            <li id="rule-number">
                                <span class="check-icon" id="icon-number">✓</span>
                                Au moins un chiffre
                            </li>
                            <li id="rule-special">
                                <span class="check-icon" id="icon-special">✓</span>
                                Au moins un caractère spécial (@$!%*?&)
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="confirmPassword" class="form-label">Confirmer le nouveau mot de passe</label>
                    <div class="password-container">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" id="confirmPassword" name="confirmPassword" required class="form-control" placeholder="••••••••">
                        </div>
                        <span class="password-toggle" id="togglePassword2">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <div class="invalid-feedback" id="passwordMatchError">
                        Les mots de passe ne correspondent pas
                    </div>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-warning" style=" background: #ffd600 !important;color: #000 !important;">
                        <i class="fas fa-save me-2"></i>Réinitialiser le mot de passe
                    </button>
                </div>
            </form>
            
            <div id="successMessage" class="d-none">
                <div class="alert alert-success text-center">
                    <i class="fas fa-check-circle fa-2x mb-3"></i>
                    <h4>Mot de passe réinitialisé avec succès!</h4>
                    <p>Votre mot de passe a été mis à jour avec succès.</p>
                    <p class="text-muted">Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.</p>
                </div>
                
                <div class="d-grid">
                    <a href="login_artist_espace.php" class="btn btn-warning">
                        <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="footer-container">
            <p>&copy; 2023 ArtSpace. Tous droits réservés.</p>
            <p class="text-muted" style="color:#aaa5a5 !important">Sécurité et confidentialité garanties</p>
        </div>
    </footer>
    
    <script>
        // Fonction pour vérifier la force du mot de passe
        function checkPasswordStrength(password) {
            let strength = 0;
            
            // Vérifier la longueur
            if (password.length >= 8) {
                document.getElementById('rule-length').classList.add('rule-valid');
                document.getElementById('icon-length').classList.add('visible');
                strength += 25;
            } else {
                document.getElementById('rule-length').classList.remove('rule-valid');
                document.getElementById('icon-length').classList.remove('visible');
            }
            
            // Vérifier les majuscules
            if (/[A-Z]/.test(password)) {
                document.getElementById('rule-uppercase').classList.add('rule-valid');
                document.getElementById('icon-uppercase').classList.add('visible');
                strength += 25;
            } else {
                document.getElementById('rule-uppercase').classList.remove('rule-valid');
                document.getElementById('icon-uppercase').classList.remove('visible');
            }
            
            // Vérifier les chiffres
            if (/[0-9]/.test(password)) {
                document.getElementById('rule-number').classList.add('rule-valid');
                document.getElementById('icon-number').classList.add('visible');
                strength += 25;
            } else {
                document.getElementById('rule-number').classList.remove('rule-valid');
                document.getElementById('icon-number').classList.remove('visible');
            }
            
            // Vérifier les caractères spéciaux
            if (/[@$!%*?&]/.test(password)) {
                document.getElementById('rule-special').classList.add('rule-valid');
                document.getElementById('icon-special').classList.add('visible');
                strength += 25;
            } else {
                document.getElementById('rule-special').classList.remove('rule-valid');
                document.getElementById('icon-special').classList.remove('visible');
            }
            
            // Mettre à jour la barre de force
            document.getElementById('passwordStrength').style.width = strength + '%';
            
            // Changer la couleur en fonction de la force
            if (strength < 50) {
                document.getElementById('passwordStrength').style.background = '#f44336';
            } else if (strength < 75) {
                document.getElementById('passwordStrength').style.background = '#ff9800';
            } else {
                document.getElementById('passwordStrength').style.background = '#4CAF50';
            }
            
            return strength;
        }
        
        // Toggle password visibility
        function setupPasswordToggle(inputId, toggleId) {
            const toggle = document.getElementById(toggleId);
            const passwordInput = document.getElementById(inputId);
            
            toggle.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                this.querySelector('i').classList.toggle('fa-eye');
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
        }
        
        // Initialiser les toggles de mot de passe
        setupPasswordToggle('newPassword', 'togglePassword1');
        setupPasswordToggle('confirmPassword', 'togglePassword2');
        
        // Vérifier la correspondance des mots de passe
        function checkPasswordMatch() {
            const password = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const errorElement = document.getElementById('passwordMatchError');
            
            if (password && confirmPassword && password !== confirmPassword) {
                errorElement.style.display = 'block';
                return false;
            } else {
                errorElement.style.display = 'none';
                return true;
            }
        }
        
        // Écouter les changements sur les champs de mot de passe
        document.getElementById('newPassword').addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });
        
        document.getElementById('confirmPassword').addEventListener('input', checkPasswordMatch);
        
        // Gérer la soumission du formulaire
        document.getElementById('passwordResetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const password = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const strength = checkPasswordStrength(password);
            
            // Validation finale
            if (strength < 75) {
                alert("Votre mot de passe n'est pas assez fort. Veuillez respecter toutes les règles.");
                return;
            }
            
            if (!checkPasswordMatch()) {
                return;
            }
            
            // Simuler la mise à jour dans la base de données
            const submitBtn = document.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>En cours...';
            submitBtn.disabled = true;
            
            // Simuler un délai de traitement
            setTimeout(() => {
                // Afficher le message de succès
                document.getElementById('passwordResetForm').classList.add('d-none');
                document.getElementById('successMessage').classList.remove('d-none');
                
                // Animation de transition
                const formContainer = document.querySelector('.form-container');
                formContainer.style.animation = 'none';
                setTimeout(() => {
                    formContainer.style.animation = 'fadeInUp 0.8s ease';
                }, 10);
            }, 1500);
        });
        
        // Initialiser la vérification de la force du mot de passe
        checkPasswordStrength('');
    </script>
</body>
</html>