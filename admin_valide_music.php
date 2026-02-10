<?php
require_once __DIR__.'/config.php';
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("UPDATE musics SET status = 'active' WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    header('Location: admin_musics_pending.php?msg=valide');
    exit;
}
header('Location: admin_musics_pending.php?err=idmanquant');
exit;
?>
