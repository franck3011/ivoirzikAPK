<?php
require_once __DIR__.'/admin_auth.php';
require_once __DIR__.'/config.php';

// --- Charger les artistes existants ---
$artists = $pdo->query("SELECT id, name FROM artists ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fonction utilitaire pour retrouver le nom d'un artiste par ID
function artistName($id, $artists) {
    foreach ($artists as $a) {
        if ($a['id'] == $id) return $a['name'];
    }
    return '—';
}

// --- Lire le duel VS actuel ---
$q = $pdo->query("SELECT * FROM vs_duel LIMIT 1");
$vs = $q->fetch(PDO::FETCH_ASSOC);

// Traitement formulaire : update VS artistes + dates
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['artist1'], $_POST['artist2'])) {
    $id1 = intval($_POST['artist1']);
    $id2 = intval($_POST['artist2']);
    $date_start = !empty($_POST['date_start']) ? $_POST['date_start'] : date('Y-m-d\TH:i');
    $date_end = !empty($_POST['date_end']) ? $_POST['date_end'] : null;

    if ($id1 === $id2) {
        $msg = "Vous devez choisir deux artistes différents.";
    } else {
        // Update ou Insert le duel en table
        if ($vs) {
            $stmt = $pdo->prepare("UPDATE vs_duel SET artist1_id=?, artist2_id=?, date_start=?, date_end=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$id1, $id2, $date_start, $date_end, $vs['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO vs_duel (artist1_id, artist2_id, date_start, date_end, updated_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$id1, $id2, $date_start, $date_end]);
        }
        $msg = "Duel mis à jour !";
        // Refresh
        header("Location: admin_vs.php?done=1");
        exit;
    }
}

// Actualiser données duel après maj éventuelle
$q = $pdo->query("SELECT * FROM vs_duel LIMIT 1");
$vs = $q->fetch(PDO::FETCH_ASSOC);

// ---- Votes actuels du duel (si duel existe) ----
$votes1 = $votes2 = 0;
if ($vs) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM votes_vs WHERE left_artist_id = ? AND right_artist_id = ? AND winner_id = ?");
    $stmt->execute([$vs['artist1_id'], $vs['artist2_id'], $vs['artist1_id']]);
    $votes1 = (int)$stmt->fetchColumn();
    $stmt->execute([$vs['artist1_id'], $vs['artist2_id'], $vs['artist2_id']]);
    $votes2 = (int)$stmt->fetchColumn();
}

// Pour remplissage champ date/heure
function htmlDatetime($dt) {
    if (!$dt) return '';
    // On veut: 2024-07-14T23:44
    return str_replace(' ', 'T', substr($dt, 0, 16));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Duel VS</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body { background: #17191c; color: #eee; }
        .container { margin-top: 48px; max-width: 650px;}
        h1 { color: #ff8c00; font-weight: bold; margin-bottom: 36px;}
        .vs-box { background: #232328; border-radius: 14px; padding: 34px 22px 24px 22px; box-shadow: 0 4px 18px #0007;}
        label {color:#ccc;font-weight:500;}
        .votes-box {
            background:#232328;
            padding:16px 0;
            border-radius:12px;
            margin-top:30px;
            text-align:center;
            font-size:1.12em;
        }
        .votes-box span { font-weight:bold; }
        .votes1 { color:#25c56e; }
        .votes2 { color:#ff8c00; }
        .btn-retour { margin-top:32px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Gérer le duel VS de la semaine</h1>
        <?php if (!empty($msg)) echo '<div class="alert alert-danger">'.$msg.'</div>'; ?>
        <?php if (isset($_GET['done'])): ?>
            <div class="alert alert-success">Duel mis à jour avec succès !</div>
        <?php endif; ?>
        <div class="vs-box">
            <form method="post">
                <div class="mb-4">
                    <label for="artist1" class="form-label">Artiste 1 :</label>
                    <select name="artist1" id="artist1" class="form-select" required>
                        <option value="">Sélectionner</option>
                        <?php foreach($artists as $a): ?>
                            <option value="<?= $a['id'] ?>" <?= ($vs && $vs['artist1_id']==$a['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['name']) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="artist2" class="form-label">Artiste 2 :</label>
                    <select name="artist2" id="artist2" class="form-select" required>
                        <option value="">Sélectionner</option>
                        <?php foreach($artists as $a): ?>
                            <option value="<?= $a['id'] ?>" <?= ($vs && $vs['artist2_id']==$a['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['name']) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
                <!-- DEBUT et FIN -->
                <div class="row mb-4">
                    <div class="col">
                        <label for="date_start" class="form-label">Début du vote :</label>
                        <input type="datetime-local" name="date_start" id="date_start"
                               class="form-control"
                               value="<?= $vs ? htmlspecialchars(htmlDatetime($vs['date_start'])) : '' ?>">
                    </div>
                    <div class="col">
                        <label for="date_end" class="form-label">Fin du vote :</label>
                        <input type="datetime-local" name="date_end" id="date_end"
                               class="form-control"
                               value="<?= $vs ? htmlspecialchars(htmlDatetime($vs['date_end'])) : '' ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-warning w-100 fw-bold">Mettre à jour le duel</button>
            </form>
        </div>
        <!-- Votes actuels affichés ici -->
        <?php if ($vs): ?>
            <div class="votes-box">
                <span class="votes1"><?= htmlspecialchars(artistName($vs['artist1_id'], $artists)) ?> : <?= $votes1 ?> vote<?= $votes1>1?'s':'' ?></span>
                &nbsp;|&nbsp;
                <span class="votes2"><?= htmlspecialchars(artistName($vs['artist2_id'], $artists)) ?> : <?= $votes2 ?> vote<?= $votes2>1?'s':'' ?></span>
            </div>
        <?php endif; ?>
        <a href="admin_dashboard.php?admin=vs" class="btn btn-secondary btn-retour">Retour dashboard</a>
    </div>
</body>
</html>
