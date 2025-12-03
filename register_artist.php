<?php
require_once __DIR__.'/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $bio   = trim($_POST['bio'] ?? '');

    // Gestion cover
    $cover = '';
    if (!empty($_FILES['cover']['name'])) {
        $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
        $coverDir = __DIR__ . '/uploads/covers/';
        if (!is_dir($coverDir)) mkdir($coverDir, 0777, true);
        $cover = "uploads/covers/" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES['cover']['tmp_name'], __DIR__ . '/' . $cover);
    }

    // Validation simple
    if (!$name || !$email || !$pass) {
        $error = "Tous les champs obligatoires.";
    } else {
        // Vérifie si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM artists WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email déjà utilisé.";
        } else {
            // Hash du mot de passe
            $hash = password_hash($pass, PASSWORD_BCRYPT);

            // Upload de la photo (facultatif)
            $photo = '';
            if (!empty($_FILES['photo']['name'])) {
                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $photoDir = __DIR__ . '/uploads/artists/';
                if (!is_dir($photoDir)) mkdir($photoDir, 0777, true);
                $photo = "uploads/artists/".uniqid().".".$ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/' . $photo);
            }

            // Insertion
            $stmt = $pdo->prepare("INSERT INTO artists (name, email, password, bio, img_url, cover_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $bio, $photo, $cover]);
            header("Location: login_artist_espace.php?register=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription artiste | ArtSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #181b1f;
            color: #fff;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .register-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-form {
            background: #232528;
            padding: 38px 26px;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.5);
            width: 80%;
            max-width: 520px;
            margin: 0 auto;
            border: 1px solid rgba(255, 190, 62, 0.2);
        }
        
        .register-form label {
            color: #25c56e;
            font-weight: 500;
        }
        
        .register-form .btn-warning {
            background: linear-gradient(93deg, #ffd600 0%, #ffc107 100%);
            border: none;
            color: #222;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .register-form .btn-warning:hover {
            background: linear-gradient(93deg, #ffc107 10%, #ffd600 90%);
            color: #222;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 214, 0, 0.3);
        }
        
        .register-form .btn-link {
            color: #ffd600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .register-form .btn-link:hover {
            color: #25c56e;
            text-decoration: underline;
        }
        
        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            padding: 12px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #ffd600;
            box-shadow: 0 0 0 0.25rem rgba(255, 214, 0, 0.25);
            color: #fff;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            padding: 9px 24px;
            background: #232323;
            color: #ffd581;
            border: 2px solid #ffbe3e;
            border-radius: 18px;
            font-weight: 600;
            margin-bottom: 22px;
            text-decoration: none;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: rgba(255, 190, 62, 0.1);
            color: #ffd581;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }
        
        .back-btn i {
            margin-right: 8px;
        }
        
        h2 {
            font-weight: 700;
            margin-bottom: 30px;
            color: #fff;
            text-align: center;
        }
        
        .alert {
            border-radius: 8px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        /* Responsive design pour 6 tailles d'écran */
        /* Extra small devices (portrait phones, less than 576px) */
        @media (max-width: 575.98px) {
            .register-form {
                width: 95%;
                padding: 30px 20px;
            }
            
            h2 {
                font-size: 1.5rem;
                margin-bottom: 20px;
            }
            
            .form-control {
                padding: 10px 12px;
            }
            
            .btn-warning {
                padding: 10px;
            }
        }

        /* Small devices (landscape phones, 576px to 767.98px) */
        @media (min-width: 576px) and (max-width: 767.98px) {
            .register-form {
                padding: 35px 25px;
            }
            
            h2 {
                font-size: 1.6rem;
            }
        }

        /* Medium devices (tablets, 768px to 991.98px) */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .register-form {
                padding: 40px 30px;
            }
            
            h2 {
                font-size: 1.7rem;
            }
        }

        /* Large devices (desktops, 992px to 1199.98px) */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .register-form {
                padding: 45px 35px;
            }
            
            h2 {
                font-size: 1.8rem;
            }
        }

        /* Extra large devices (large desktops, 1200px to 1399.98px) */
        @media (min-width: 1200px) and (max-width: 1399.98px) {
            .register-form {
                padding: 50px 40px;
            }
            
            h2 {
                font-size: 1.9rem;
            }
        }

        /* Extra extra large devices (larger desktops, 1400px and up) */
        @media (min-width: 1400px) {
            .register-form {
                padding: 50px 40px;
            }
            
            h2 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
<div class="register-wrapper">
    <form method="post" enctype="multipart/form-data" class="register-form">
        <a href="index.php" class="back-btn">
            <i class="fas fa-home"></i> Retour à l'accueil
        </a>
        
        <h2>Créer un compte artiste</h2>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="form-group">
            <label>Nom d'artiste *</label>
            <input type="text" name="name" required class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" required class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label>Mot de passe *</label>
            <input type="password" name="password" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Photo de profil (facultatif)</label>
            <input type="file" name="photo" accept="image/*" class="form-control">
        </div>
        
        <div class="form-group">
            <label>Photo de couverture (facultatif)</label>
            <input type="file" name="cover" accept="image/*" class="form-control">
        </div>
        
        <div class="form-group">
            <label>Bio (facultatif)</label>
            <textarea name="bio" class="form-control" rows="4"><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-warning w-100 py-3">
            <i class="fas fa-user-plus me-2"></i>S’inscrire
        </button>
        
        <div class="text-center mt-4">
            <a href="login_artist_espace.php" class="btn-link">Déjà un compte ?</a>
        </div>
    </form>
</div>

<?php include 'footer_artiste.html'; ?>

<script>
    // Animation au chargement de la page
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.register-form');
        form.style.opacity = '0';
        form.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            form.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            form.style.opacity = '1';
            form.style.transform = 'translateY(0)';
        }, 100);
    });
</script>
</body>
</html>