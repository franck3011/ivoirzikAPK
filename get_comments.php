<?php
require_once __DIR__.'/config.php';

// Sécurité basique
if (!isset($_GET['music_id'])) exit;

$music_id = intval($_GET['music_id']);

// Reprend la fonction d’arbre des commentaires
function getCommentsTree($pdo, $music_id) {
    $all = [];
    $rows = $pdo->prepare("SELECT * FROM comments WHERE music_id=? ORDER BY created_at ASC");
    $rows->execute([$music_id]);
    foreach($rows as $c) {
        if (empty($c['parent_id'])) {
            $all[$c['id']] = $c + ['replies'=>[]];
        } else {
            if(isset($all[$c['parent_id']]))
                $all[$c['parent_id']]['replies'][] = $c;
        }
    }
    return $all;
}

$commentsTree = getCommentsTree($pdo, $music_id);

$html = '';
foreach($commentsTree as $cid => $c) {
    $html .= '<div class="music-comment" id="comment-'.$c['id'].'">'
        .'<b>'.htmlspecialchars($c['author']).':</b> '
        .'<span>'.htmlspecialchars($c['comment']).'</span>'
        .'<em>'.date('d/m H:i', strtotime($c['created_at'])).'</em>'
        .'<button class="reply-btn" data-id="'.$c['id'].'" data-music="'.$music_id.'">Répondre</button>'
        .'</div>';
    if (!empty($c['replies'])) {
        $html .= '<div class="music-replies">';
        foreach($c['replies'] as $rep) {
            $html .= '<div class="music-comment" id="comment-'.$rep['id'].'">'
                .'<b>'.htmlspecialchars($rep['author']).':</b> '
                .'<span>'.htmlspecialchars($rep['comment']).'</span>'
                .'<em>'.date('d/m H:i', strtotime($rep['created_at'])).'</em>'
                .'<button class="reply-btn" data-id="'.$c['id'].'" data-music="'.$music_id.'">Répondre</button>'
                .'</div>';
        }
        $html .= '</div>';
    }
    // Formulaire de réponse (à garder masqué)
    $html .= '<form method="post" class="add-reply-form" id="reply-form-'.$c['id'].'" data-parent="'.$c['id'].'" data-music="'.$music_id.'" style="display:none;">
        <input type="hidden" name="music_id" value="'.$music_id.'">
        <input type="hidden" name="parent_id" value="'.$c['id'].'">
        <input type="text" name="author" placeholder="Votre nom..." required>
        <input type="text" name="comment" placeholder="Votre réponse..." required>
        <button type="submit">Envoyer</button>
      </form>';
}
echo $html;
