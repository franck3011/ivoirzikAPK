<?php
session_start();
define('ADMIN_PASS', 'Diawara00@'); // À personnaliser

require_once __DIR__.'/config.php';

// --- Création auto de la table si elle n'existe pas ---
$tableCheck = $pdo->query("SHOW TABLES LIKE 'moment_artistes'")->fetch();
if (!$tableCheck) {
  $pdo->exec("
    CREATE TABLE moment_artistes (
      id INT AUTO_INCREMENT PRIMARY KEY,
      style VARCHAR(60),
      name VARCHAR(100),
      image VARCHAR(255),
      description VARCHAR(300),
      status VARCHAR(120),
      bio TEXT,
      networks TEXT,
      site VARCHAR(120),
      tour TEXT,
      more VARCHAR(120)
    )
  ");
}

// --- Seed si vide ---
$seedMoment = [
  [
    "style" => "Afrobeat",
    "name" => "Burnaboy",
    "image" => "img moment/Himra.jpg",
    "description" => "Star nigériane de l’afrobeat et icône internationale.",
    "status" => "Auteur-compositeur",
    "bio" => "Burnaboy révolutionne l’afrobeat moderne et inspire la jeunesse africaine.",
    "networks" => '{"instagram":"#","youtube":"#","spotify":"#"}',
    "site" => "#",
    "tour" => '["2025-09-01: Abidjan", "2025-10-15: Lagos"]',
    "more" => "#"
  ],
  [
    "style" => "Coupé-décalé",
    "name" => "DJ Arafat",
    "image" => "/mnt/data/1.jpg",
    "description" => "La légende du coupé-décalé, ambianceur inégalé.",
    "status" => "Artiste / Producteur",
    "bio" => "Le Yorobo a marqué le mouvement coupé-décalé par son énergie et ses shows.",
    "networks" => '{"instagram":"#","youtube":"#","spotify":"#"}',
    "site" => "#",
    "tour" => '["2025-08-12: Yop City", "2025-09-10: Cotonou"]',
    "more" => "#"
  ],
  [
    "style" => "Rap ivoirien",
    "name" => "Didi B",
    "image" => "https://source.unsplash.com/400x400/?rapper,rap,ivorycoast",
    "description" => "Le chef de file du rap nouchi nouvelle génération.",
    "status" => "Rappeur / Parolier",
    "bio" => "Didi B bouscule les codes avec son flow, sa plume et son influence sur la jeunesse.",
    "networks" => '{"instagram":"#","youtube":"#","spotify":"#"}',
    "site" => "#",
    "tour" => '["2025-07-15: Abidjan", "2025-10-05: Bouaké"]',
    "more" => "#"
  ],
  [
    "style" => "Zouglou",
    "name" => "Magic System",
    "image" => "https://source.unsplash.com/400x400/?zouglou,concert,africa",
    "description" => "Ambassadeurs mondiaux du zouglou et du bon vivre.",
    "status" => "Groupe musical",
    "bio" => "Des hymnes festifs et positifs qui font danser toute l’Afrique.",
    "networks" => '{"instagram":"#","youtube":"#","spotify":"#"}',
    "site" => "#",
    "tour" => '["2025-11-02: Grand-Bassam"]',
    "more" => "#"
  ],
  [
    "style" => "Reggae",
    "name" => "Alpha Blondy",
    "image" => "img moment/alpha.jpg",
    "description" => "Icône du reggae ivoirien et messager de paix.",
    "status" => "Reggae man",
    "bio" => "Alpha Blondy, voix planétaire du reggae africain.",
    "networks" => '{"instagram":"#","youtube":"#","spotify":"#"}',
    "site" => "#",
    "tour" => '["2025-09-24: Korhogo"]',
    "more" => "#"
  ],
  [
    "style" => "Pop urbaine",
    "name" => "Aya Nakamura",
    "image" => "https://source.unsplash.com/400x400/?aya,nakamura,pop,urban",
    "description" => "La reine du streaming en francophonie.",
    "status" => "Chanteuse",
    "bio" => "Son style unique influence la pop urbaine de Paris à Abidjan.",
    "networks" => '{"instagram":"#","youtube":"#","spotify":"#"}',
    "site" => "#",
    "tour" => '["2025-12-05: Paris"]',
    "more" => "#"
  ]
];
$count = $pdo->query("SELECT COUNT(*) FROM moment_artistes")->fetchColumn();
if ($count == 0) {
  $stmt = $pdo->prepare("INSERT INTO moment_artistes 
    (style, name, image, description, status, bio, networks, site, tour, more)
    VALUES (:style,:name,:image,:description,:status,:bio,:networks,:site,:tour,:more)");
  foreach ($seedMoment as $a) $stmt->execute($a);
}

// --- Connexion admin ---
if (isset($_POST['login'])) {
    if ($_POST['password'] === ADMIN_PASS) {
        $_SESSION['is_admin'] = true;
    } else {
        $error = "Mot de passe incorrect.";
    }
}

// Déconnexion
if (isset($_GET['logout'])) {
    unset($_SESSION['is_admin']);
    header("Location: admin_moment.php");
    exit;
}

// Vérification session admin
if (!isset($_SESSION['is_admin'])):
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Admin - Connexion</title>
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <style>
    body {background: #191919; color: #fff; display:flex; min-height:100vh; align-items:center;}
    .admin-login {background:#fff; color:#111; padding:34px 32px 28px; border-radius:16px; max-width:380px; margin:auto;}
    h2 {color:#ff8c00;}
    .form-control:focus{ border-color:#25c56e; box-shadow:0 0 0 2px #25c56e33;}
    .btn-orange {background:#ff8c00; border:none;}
    .btn-orange:hover {background:#25c56e;}
  </style>
</head>
<body>
  <form class="admin-login" method="post">
    <h2 class="mb-4">Connexion Admin</h2>
    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>
    <div class="mb-3">
      <input type="password" class="form-control" name="password" placeholder="Mot de passe" required autofocus>
    </div>
    <button class="btn btn-orange w-100" name="login" type="submit">Se connecter</button>
  </form>
</body>
</html>
<?php
exit;
endif;

// GESTION CRUD

// Ajouter / Modifier
if (isset($_POST['save_artist'])) {
    $style = trim($_POST['style']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = trim($_POST['status']);
    $bio = trim($_POST['bio']);
    $networks = json_encode([
      'instagram' => $_POST['instagram'] ?? '#',
      'youtube' => $_POST['youtube'] ?? '#',
      'spotify' => $_POST['spotify'] ?? '#'
    ]);
    $site = trim($_POST['site']);
    $tour = json_encode(array_filter(array_map('trim', explode("\n", $_POST['tour']))));
    $more = trim($_POST['more']);
    $image = $_POST['existing_img'] ?? '';
    // Upload image si besoin
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png','jpg','jpeg','webp'])) {
            $imgName = 'moment_'.time().'_'.rand(1000,9999).'.'.$ext;
            $uploadDir = __DIR__ . '/img_moment/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir.$imgName)) {
                $image = 'img_moment/'.$imgName;
            }
        }
    }

    if ($_POST['id'] !== '') { // Edition
        $stmt = $pdo->prepare("UPDATE moment_artistes SET style=?, name=?, image=?, description=?, status=?, bio=?, networks=?, site=?, tour=?, more=? WHERE id=?");
        $stmt->execute([$style,$name,$image,$description,$status,$bio,$networks,$site,$tour,$more, (int)$_POST['id']]);
    } else { // Ajout
        $stmt = $pdo->prepare("INSERT INTO moment_artistes (style, name, image, description, status, bio, networks, site, tour, more)
        VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$style,$name,$image,$description,$status,$bio,$networks,$site,$tour,$more]);
    }
    header('Location: admin_moment.php');
    exit;
}

// SUPPRESSION
if (isset($_POST['delete']) && $_POST['id'] !== '') {
    $pdo->prepare("DELETE FROM moment_artistes WHERE id=?")->execute([(int)$_POST['id']]);
    header('Location: admin_moment.php');
    exit;
}

// EDIT
$edit = false;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $art = $pdo->query("SELECT * FROM moment_artistes WHERE id=$id")->fetch(PDO::FETCH_ASSOC);
    if ($art) {
      $edit = true;
      $form = $art;
      $form['networks'] = json_decode($art['networks'],true);
      $form['tour'] = is_array(json_decode($art['tour'],true)) ? implode("\n",json_decode($art['tour'],true)) : '';
    }
}
if (!$edit) {
    $form = [
      'id'=>'','style'=>'','name'=>'','description'=>'','status'=>'','bio'=>'',
      'networks'=>['instagram'=>'','youtube'=>'','spotify'=>''],
      'site'=>'','tour'=>'','more'=>'','image'=>''
    ];
}
$artistes = $pdo->query("SELECT * FROM moment_artistes ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Admin Artistes du Moment</title>
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="ajax/all.min.css">
  <style>
    body {background: #161616; color:#f5f5f5;}
    .admin-header {background: linear-gradient(90deg,#ff8c00,#25c56e); color:#fff; border-radius:10px; padding:22px 32px; margin:30px 0 32px;}
    h2 {font-weight:bold;}
    .admin-form {background: #fff; color: #21232c; border-radius: 15px; padding: 30px 28px 16px 28px; box-shadow:0 5px 24px #0002;}
    label {font-weight:500;}
    .form-control, textarea {background:#f6f7fa;}
    .form-control:focus, textarea:focus {border-color:#25c56e; box-shadow:0 0 0 2px #25c56e33;}
    .btn-orange {background:#ff8c00; border:none;}
    .btn-orange:hover {background:#25c56e;}
    .table-admin {background:#fff; color:#222;}
    .table-admin th, .table-admin td {vertical-align:middle;}
    .img-thumb {width:58px; height:58px; object-fit:cover; border-radius:12px; background:#eee;}
    .badge-tag {background:#25c56e; color:#fff; border-radius:10px; padding:2px 9px; font-size:.92em; margin-right:5px;}
    .action-btn {border:none; background:none; font-size:1.15em; margin-right: 8px;}
    .action-btn.edit {color:#ff8c00;}
    .action-btn.delete {color:#dc3545;}
    .logout-link {float:right; color:#fff; font-weight:bold;}
    .logout-link:hover{color:#212;}
    @media (max-width:900px){.admin-form,.admin-header{padding:12px 2vw;}}
  </style>
</head>
<body>
  <div class="container">
    <div class="admin-header mt-4 mb-3">
      <h2>
        <i class="fas fa-tools me-2"></i>Gestion Artistes du Moment
        <a class="logout-link" href="?logout=1" title="Déconnexion"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
      </h2>
    </div>

    <form class="admin-form mb-4" method="post" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?=htmlspecialchars($form['id'])?>">
      <div class="row mb-3">
        <div class="col-md-4">
          <label>Nom de l'artiste</label>
          <input class="form-control" name="name" required value="<?=htmlspecialchars($form['name'])?>">
        </div>
        <div class="col-md-4">
          <label>Style musical</label>
          <input class="form-control" name="style" required value="<?=htmlspecialchars($form['style'])?>">
        </div>
        <div class="col-md-4">
          <label>Statut</label>
          <input class="form-control" name="status" value="<?=htmlspecialchars($form['status'])?>">
        </div>
      </div>
      <div class="mb-3">
        <label>Description courte</label>
        <input class="form-control" name="description" maxlength="140" value="<?=htmlspecialchars($form['description'])?>">
      </div>
      <div class="mb-3">
        <label>Biographie (courte)</label>
        <textarea class="form-control" name="bio" rows="4"><?=htmlspecialchars($form['bio'])?></textarea>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label>Image artiste (PNG/JPG/Webp)</label>
          <input class="form-control" type="file" name="image" accept=".png,.jpg,.jpeg,.webp">
          <?php if ($form['image']): ?>
            <div class="mt-2">
              <img src="<?=htmlspecialchars($form['image'])?>" class="img-thumb me-2" alt="Image artiste">
              <input type="hidden" name="existing_img" value="<?=htmlspecialchars($form['image'])?>">
            </div>
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label>Réseaux sociaux & Streaming (liens)</label>
          <div class="row">
            <div class="col">
              <input class="form-control" name="instagram" placeholder="Instagram" value="<?=htmlspecialchars($form['networks']['instagram'])?>">
            </div>
            <div class="col">
              <input class="form-control" name="youtube" placeholder="Youtube" value="<?=htmlspecialchars($form['networks']['youtube'])?>">
            </div>
            <div class="col">
              <input class="form-control" name="spotify" placeholder="Spotify" value="<?=htmlspecialchars($form['networks']['spotify'])?>">
            </div>
          </div>
        </div>
      </div>
      <div class="mb-3">
        <label>Site officiel / Merch</label>
        <input class="form-control" name="site" value="<?=htmlspecialchars($form['site'])?>">
      </div>
      <div class="mb-3">
        <label>Tournée / Shows (1 par ligne)</label>
        <textarea class="form-control" name="tour" rows="2"><?=htmlspecialchars($form['tour'])?></textarea>
      </div>
      <div class="mb-3">
        <label>Lien profil complet (plus d’infos)</label>
        <input class="form-control" name="more" value="<?=htmlspecialchars($form['more'])?>">
      </div>
      <button class="btn btn-orange mt-2 px-4" name="save_artist" type="submit"><?= $edit ? 'Modifier' : 'Ajouter' ?></button>
    </form>

    <h4 class="mb-3">Tous les artistes du moment</h4>
    <div class="table-responsive">
      <table class="table table-admin table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Image</th>
            <th>Nom</th>
            <th>Style</th>
            <th>Description</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($artistes as $i=>$b): ?>
          <tr>
            <td><?=($i+1)?></td>
            <td><?php if(!empty($b['image'])):?><img class="img-thumb" src="<?=htmlspecialchars($b['image'])?>"><?php endif;?></td>
            <td><?=htmlspecialchars($b['name'])?></td>
            <td><?=htmlspecialchars($b['style'])?></td>
            <td><?=htmlspecialchars($b['description'])?></td>
            <td>
              <a class="action-btn edit" href="?edit=<?=$b['id']?>" title="Modifier"><i class="fas fa-pen"></i> Modifier</a>
              <form method="post" style="display:inline">
                <input type="hidden" name="id" value="<?=$b['id']?>">
                <button class="action-btn delete" name="delete" type="submit" onclick="return confirm('Supprimer cet artiste ?')"><i class="fas fa-trash"></i> Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach;?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
