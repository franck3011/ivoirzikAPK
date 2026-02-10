<?php
require_once __DIR__.'/config.php';
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $pdo->prepare("DELETE FROM musics WHERE id = ?")->execute([$id]);
}
header('Location: admin_dashboard.php?admin=admin_musics_pending');
exit;
