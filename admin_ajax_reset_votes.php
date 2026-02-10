<?php
require_once __DIR__.'/config.php';

// Traitement AJAX de reset (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_reset']) && $_POST['do_reset'] === 'yes') {
    $pdo->exec("UPDATE artists SET vote_count = 0");
    $pdo->exec("UPDATE musics SET play_count = 0, likes = 0");
    echo '<div class="alert alert-success">Tous les votes et compteurs ont été remis à zéro !</div>';
    exit;
}
?>

<div class="reset-box text-center">
    <h1 style="color:#ff8c00; font-weight:bold;">Remise à zéro des votes</h1>
    <form id="reset-votes-form" method="post" autocomplete="off">
        <p style="font-size:1.15em;margin-bottom:22px;">
            Cette action remettra à zéro <b>tous les votes artistes et musiques</b>.<br>
            <span style="color:#ff8c00;">Êtes-vous sûr de vouloir continuer ?</span>
        </p>
        <input type="hidden" name="do_reset" value="yes">
        <button type="submit" class="btn btn-danger" style="padding:0.6em 2.5em;font-weight:bold;">
            Oui, remettre à zéro
        </button>
    </form>
</div>

<script>
document.getElementById('reset-votes-form').onsubmit = function(e){
    e.preventDefault();
    if(confirm('Confirmer la remise à zéro ?')) {
        let form = this;
        let data = new FormData(form);
        fetch('admin_ajax_reset_votes.php', {
            method: 'POST',
            body: data
        }).then(r => r.text()).then(html => {
            form.parentNode.innerHTML = html;
        });
    }
};
</script>
