<?php
// PAS de session ni de mot de passe ni de ADMIN_PASS
// PAS de require admin_auth
$uploadDir = __DIR__ . '/img_actualite/';
$uploadUrl = 'img_actualite/';
require_once __DIR__.'/config.php';

// Migration unique si blog_data.json n’existe pas encore
$blogFile = __DIR__.'/blog_data.json';
if (!file_exists($blogFile)) {
  $defaultArticles = [
    // ... COPIE TES BLOCS ICI ...
  ];
  file_put_contents($blogFile, json_encode($defaultArticles,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
}

// --- GESTION DES BLOCS ---
$blogArticles = file_exists($blogFile) ? json_decode(file_get_contents($blogFile), true) : [];
if (!is_array($blogArticles)) $blogArticles = [];

// ACTION : Ajout / Modification bloc
if (isset($_POST['save_block'])) {
    $title = trim($_POST['title']);
    $summary = trim($_POST['summary']);
    $content = trim($_POST['content']);
    $tags = array_map('trim', explode(',', $_POST['tags']));
    $author = trim($_POST['author']);
    $date = $_POST['date'] ?: date('Y-m-d');
    $img = $_POST['existing_img'] ?? '';
    // Upload image si besoin
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png','jpg','jpeg','webp'])) {
            $imgName = 'actu_'.time().'_'.rand(1000,9999).'.'.$ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir.$imgName)) {
                $img = $uploadUrl.$imgName;
            }
        }
    }
    $block = [
        'title'=>$title, 'summary'=>$summary, 'content'=>$content, 'tags'=>$tags,
        'author'=>$author, 'date'=>$date, 'img'=>$img
    ];
    if ($_POST['index'] !== '') { // Modification
        $blogArticles[(int)$_POST['index']] = $block;
    } else { // Ajout nouveau
        array_unshift($blogArticles, $block);
    }
    file_put_contents($blogFile, json_encode($blogArticles,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
    header('Location: admin_blog.php');
    exit;
}

// ACTION : Suppression d’un bloc
if (isset($_POST['delete']) && $_POST['index'] !== '') {
    array_splice($blogArticles, (int)$_POST['index'], 1);
    file_put_contents($blogFile, json_encode($blogArticles,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
    header('Location: admin_blog.php');
    exit;
}

// ACTION : Préparation édition si demandé
$edit = false;
if (isset($_GET['edit'])) {
    $idx = (int)$_GET['edit'];
    if (isset($blogArticles[$idx])) {
        $edit = true;
        $form = $blogArticles[$idx];
        $form['index'] = $idx;
    }
}
if (!$edit) {
    $form = ['title'=>'','summary'=>'','content'=>'','tags'=>'','author'=>'','date'=>'','img'=>'','index'=>''];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Admin Actualité – Gestion Blog</title>
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="ajax/all.min.css">
  <style>
    body {background: #181818; color:#f5f5f5;}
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
    .img-thumb {width:62px; height:62px; object-fit:cover; border-radius: 49% 58% 61% 54% / 63% 41% 68% 51%; background:#eee;}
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
    <!-- SECTION : Header admin -->
    <div class="admin-header mt-4 mb-3">
      <h2>
       </i>Gestion Blog Actualité
      </h2>
    </div>

    <!-- BOUTON Ajouter -->
    <div class="mb-3" style="text-align:right">
      <a href="admin_dashboard.php" class="btn btn-success" style="background:#25c56e; border:none;">
        Retour
      </a>

      <a href="admin_blog.php" class="btn btn-success" style="background:#25c56e; border:none;">
        + Ajouter un nouvel article
      </a>
    </div>

    <!-- SECTION : Formulaire ajout/modification bloc -->
    <form class="admin-form mb-4" method="post" enctype="multipart/form-data">
      <input type="hidden" name="index" value="<?=htmlspecialchars($form['index'])?>">
      <div class="row mb-3">
        <div class="col-md-7">
          <label>Titre</label>
          <input class="form-control" name="title" required value="<?=htmlspecialchars($form['title'])?>">
        </div>
        <div class="col-md-3">
          <label>Auteur</label>
          <input class="form-control" name="author" required value="<?=htmlspecialchars($form['author'])?>">
        </div>
        <div class="col-md-2">
          <label>Date</label>
          <input class="form-control" type="date" name="date" value="<?=htmlspecialchars($form['date'])?>">
        </div>
      </div>
      <div class="mb-3">
        <label>Résumé (court, visible sur la page blog)</label>
        <input class="form-control" name="summary" maxlength="140" value="<?=htmlspecialchars($form['summary'])?>">
      </div>
      <div class="mb-3">
        <label>Contenu complet (HTML autorisé)</label>
        <textarea class="form-control" name="content" rows="6"><?=htmlspecialchars($form['content'])?></textarea>
      </div>
      <div class="mb-3">
        <label>Tags (séparés par virgule)</label>
        <input class="form-control" name="tags" value="<?=is_array($form['tags']) ? implode(',', $form['tags']) : htmlspecialchars($form['tags'])?>">
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label>Photo artiste / Bloc (PNG/JPG/Webp)</label>
          <input class="form-control" type="file" name="image" accept=".png,.jpg,.jpeg,.webp">
          <?php if ($form['img']): ?>
            <div class="mt-2">
              <img src="<?=htmlspecialchars($form['img'])?>" class="img-thumb me-2" alt="Bloc image">
              <input type="hidden" name="existing_img" value="<?=htmlspecialchars($form['img'])?>">
            </div>
          <?php endif; ?>
        </div>
      </div>
      <button class="btn btn-orange mt-2 px-4" name="save_block" type="submit"><?= $edit ? 'Modifier' : 'Ajouter' ?></button>
    </form>

    <!-- SECTION : Tableau affichage des blocs actuels (édition / suppression) -->
    <h4 class="mb-3">Tous les blocs d’actualité</h4>
    <div class="table-responsive">
      <table class="table table-admin table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Image</th>
            <th>Titre</th>
            <th>Auteur</th>
            <th>Date</th>
            <th>Tags</th>
            <th>Résumé</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($blogArticles as $i=>$b): ?>
          <tr>
            <td><?=($i+1)?></td>
            <td><?php if(!empty($b['img'])):?><img class="img-thumb" src="<?=htmlspecialchars($b['img'])?>"><?php endif;?></td>
            <td><?=htmlspecialchars($b['title'])?></td>
            <td><?=htmlspecialchars($b['author'])?></td>
            <td><?=htmlspecialchars($b['date'])?></td>
            <td>
              <?php foreach($b['tags'] as $tag): ?>
                <span class="badge-tag"><?=htmlspecialchars($tag)?></span>
              <?php endforeach;?>
            </td>
            <td><?=htmlspecialchars($b['summary'])?></td>
            <td>
              <!-- ACTION : Modifier -->
              <a class="action-btn edit" href="?edit=<?=$i?>" title="Modifier"><i class="fas fa-pen"></i> Modifier</a>
              <!-- ACTION : Supprimer -->
              <form method="post" style="display:inline">
                <input type="hidden" name="index" value="<?=$i?>">
                <button class="action-btn delete" name="delete" type="submit" onclick="return confirm('Supprimer ce bloc ?')">
                  <i class="fas fa-trash"></i> Supprimer
                </button>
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
