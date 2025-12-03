<?php
session_start();
require_once __DIR__.'/config.php';

// Initialisation de la playlist dans la session si elle n'existe pas
if (!isset($_SESSION['playlist']) || !is_array($_SESSION['playlist'])) {
    $_SESSION['playlist'] = [];
}

// Pour AJAX : ajout, suppression, récupération
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $action = $_POST['action'];

    if ($action === 'add' && $id > 0) {
        if (!in_array($id, $_SESSION['playlist'])) {
            $_SESSION['playlist'][] = $id;
        }
        echo 'added';
        exit;
    }

    if ($action === 'remove' && $id > 0) {
        $_SESSION['playlist'] = array_values(array_diff($_SESSION['playlist'], [$id]));
        echo 'removed';
        exit;
    }

    if ($action === 'get') {
        // Renvoie la playlist comme tableau d'IDs (pour update icons JS)
        echo json_encode($_SESSION['playlist']);
        exit;
    }

    echo 'error';
    exit;
}

// Pour affichage PHP côté page
function getPlaylistMusics($pdo) {
    if (!isset($_SESSION['playlist']) || !is_array($_SESSION['playlist']) || count($_SESSION['playlist']) === 0) return [];
    $ids = array_filter(array_map('intval', $_SESSION['playlist']));
    if (empty($ids)) return [];
    // Prépare une requête sécurisée
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM musics WHERE id IN ($in) AND status = 'active'");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Tri dans le même ordre que la session
    usort($rows, function($a, $b) use ($ids) {
        return array_search($a['id'], $ids) - array_search($b['id'], $ids);
    });
    return $rows;
}
?>
