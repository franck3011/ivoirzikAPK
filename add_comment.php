<?php
// NE JAMAIS METTRE D’ESPACE OU DE LIGNE AVANT CE TAG PHP !
ini_set('display_errors', 0); // Cache les erreurs en production
require_once __DIR__.'/config.php';

if (ob_get_length()) ob_end_clean(); // Efface tout output précédent
header('Content-Type: application/json; charset=utf-8');

// Check POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['music_id'], $_POST['author'], $_POST['comment'])) {
    $music_id = intval($_POST['music_id']);
    $author = trim($_POST['author']);
    $comment = trim($_POST['comment']);
    $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? intval($_POST['parent_id']) : null;

    if ($music_id > 0 && $author && $comment) {
        $stmt = $pdo->prepare("INSERT INTO comments (music_id, author, comment, parent_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$music_id, $author, $comment, $parent_id]);
        $c_id = $pdo->lastInsertId();
        $res = $pdo->prepare("SELECT * FROM comments WHERE id=?");
        $res->execute([$c_id]);
        $c = $res->fetch(PDO::FETCH_ASSOC);

        $html = '<div class="music-comment" id="comment-'.$c['id'].'"><b>'.htmlspecialchars($c['author']).':</b> '
              .htmlspecialchars($c['comment'])
              .'<em>'.date('d/m H:i', strtotime($c['created_at'])).'</em>'
              .'<button class="reply-btn" data-id="'.$c['id'].'" data-music="'.$music_id.'">Répondre</button></div>';

        echo json_encode([
            'html'=>$html,
            'parent_id'=>$parent_id,
            'music_id'=>$music_id,
            'comment_id'=>$c['id']
        ]);
        exit;
    }
}
echo json_encode(['error'=>"Erreur d'ajout"]);
exit;
