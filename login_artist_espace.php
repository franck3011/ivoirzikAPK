<?php
session_start();
require_once __DIR__.'/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Vérification des champs
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs";
    } else {
        try {
            // Préparation de la requête
            $stmt = $pdo->prepare("SELECT id, password, name FROM artists WHERE email = ?");
            $stmt->execute([$email]);
            $artist = $stmt->fetch();
            
            // Vérification du mot de passe
            if ($artist && password_verify($password, $artist['password'])) {
                // Création de la session
                $_SESSION['artist_id'] = $artist['id'];
                $_SESSION['artist_name'] = $artist['name'];
                
                // Redirection vers l'espace artiste
                header("Location: espace_artiste.php");
                exit;
            } else {
                $error = "Identifiants invalides";
            }
        } catch (PDOException $e) {
            $error = "Erreur de connexion à la base de données";
            error_log("Database error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion artiste | Espace artiste</title>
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
            position: relative;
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
        
        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.7);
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
            background-color: #ffd600;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 140, 0, 0.5);
        }
        
        .btn-link {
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
        
        .social-icons {
            margin-top: 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .social-icons a {
            color: var(--accent);
            font-size: 1.2rem;
            transition: var(--transition);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 140, 0, 0.1);
        }
        
        .social-icons a:hover {
            color: #ff6a00;
            transform: translateY(-3px);
            background: rgba(255, 140, 0, 0.2);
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
        
        .alert-danger {
            background-color: rgba(255, 0, 0, 0.1);
            border: 1px solid rgba(255, 0, 0, 0.3);
            color: #ff6b6b;
            animation: shake 0.5s ease;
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
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        /* Responsive design for 6 screen sizes */
        /* Extra small devices (portrait phones, less than 576px) */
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
            
            .btn-warning {
                padding: 10px;
            }
            
            .social-icons a {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
        }

        /* Small devices (landscape phones, 576px and up) */
        @media (min-width: 576px) and (max-width: 767.98px) {
            .container {
                width: 90%;
            }
            
            .form-container {
                padding: 30px;
            }
        }

        /* Medium devices (tablets, 768px and up) */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .container {
                width: 85%;
            }
            
            .form-container {
                padding: 35px;
            }
        }

        /* Large devices (desktops, 992px and up) */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .container {
                width: 80%;
            }
        }

        /* Extra large devices (large desktops, 1200px and up) */
        @media (min-width: 1200px) and (max-width: 1399.98px) {
            .container {
                width: 70%;
            }
        }

        /* Extra extra large devices (larger desktops, 1400px and up) */
        @media (min-width: 1400px) {
            .container {
                width: 60%;
                max-width: 800px;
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
            <a href="index.php" class="btn btn-warning mb-4 w-100">
                <i class="fas fa-arrow-left me-2"></i> Retour à l'accueil
            </a>

            <h2 class="text-center mb-4"><i class="fas fa-palette me-2"></i>Connexion artiste</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="post">
                <div class="mb-4">
                    <label for="email" class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" id="email" name="email" required class="form-control" placeholder="votre@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="password-container">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" id="password" name="password" required class="form-control" placeholder="••••••••">
                        </div>
                        <span class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-warning" style=" background: #ffd600 !important;color: #000 !important;">
                        <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                    </button>
                </div>
                
                <div class="text-center mt-4">
                    <a href="register_artist.php" class="btn-link">
                        <i class="fas fa-user-plus me-2"></i>Créer un compte
                    </a>
                    <span class="mx-2 text-muted">|</span>
                    <a href="reset_password.php" class="btn-link">
                        <i class="fas fa-key me-2"></i>Mot de passe oublié ?
                    </a>
                    <span class="mx-2 text-muted">|</span>
                    <a href="index.php" class="btn-link">
                        <i class="fas fa-home me-2"></i>Retour a l'acueil
                    </a>


                </div>
            </form>
        </div>
    </div>
    
    <footer>
        <div class="footer-container">
            <p>&copy; 2023 ArtSpace. Tous droits réservés.</p>
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-pinterest"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
            </div>
        </div>
    </footer>
    
    <script>
        // Password toggle functionality
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs');
            }
        });
    </script>
</body>
</html>