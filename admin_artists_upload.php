<?php
require_once __DIR__.'/admin_auth.php';
require_once __DIR__.'/config.php';

$artists = $pdo->query("SELECT * FROM artists ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Gestion des artistes</title></head>
<body>
<h1>Liste des artistes</h1>
<table border="1">
<tr>
    <th>ID</th>
    <th>Nom</th>
    <th>Email</th>
    <th>Status</th>
</tr>
<?php foreach($artists as $a): ?>
<tr>
    <td><?= $a['id'] ?></td>
    <td><?= htmlspecialchars($a['name']) ?></td>
    <td><?= htmlspecialchars($a['email']) ?></td>
    <td><?= $a['status'] ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>
