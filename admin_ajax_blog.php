<?php
// admin_ajax_blog.php
// Version pour blog_data.json, à adapter si base MySQL

$blogFile = __DIR__.'/blog_data.json';
$articles = [];

if (file_exists($blogFile)) {
    $articles = json_decode(file_get_contents($blogFile), true);
    if (!is_array($articles)) $articles = [];
}

usort($articles, function($a, $b) {
    return strtotime($b['created_at'] ?? '') <=> strtotime($a['created_at'] ?? '');
});
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Articles du Blog</h2>
    <a href="admin_blog.php" class="btn btn-warning btn-sm">Ajouter un article</a>
</div>

<table class="table table-dark table-striped table-bordered align-middle">
    <thead>
        <tr>
            <th>#</th>
            <th>Titre</th>
            <th>Auteur</th>
            <th>Date</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($articles)): ?>
        <tr>
            <td colspan="6" class="text-center text-muted">Aucun article.</td>
        </tr>
    <?php else: foreach ($articles as $i => $a): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($a['title'] ?? '') ?></td>
            <td><?= htmlspecialchars($a['author'] ?? '-') ?></td>
            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($a['created_at'] ?? ''))) ?></td>
            <td>
                <?php if (($a['status'] ?? 'active') == 'active'): ?>
                    <span class="badge bg-success">Publié</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Brouillon</span>
                <?php endif; ?>
            </td>
            <td>
                <button class="btn btn-sm btn-outline-info"
                    onclick="editBlog('<?= isset($a['id']) ? htmlspecialchars($a['id']) : $i ?>')">
                    Modifier
                </button>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>

<script>
function editBlog(id) {
    if (!id) {
        alert("ID d'article introuvable.");
        return;
    }
    // Ajoute ici ta logique AJAX ou redirection classique :
    window.location.href = "admin_blog.php?id=" + encodeURIComponent(id);
}
</script>
