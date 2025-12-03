<?php
session_start();
require_once __DIR__.'/config.php';

// --------- Charger la playlist utilisateur depuis la session ---------
if (!isset($_SESSION['playlist']) || !is_array($_SESSION['playlist'])) {
    $_SESSION['playlist'] = [];
}
$ids = array_filter(array_map('intval', $_SESSION['playlist']));
$playlist = [];
if (!empty($ids)) {
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM musics WHERE id IN ($in) AND status = 'active'");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Pour afficher dans le même ordre que la session :
    usort($rows, function($a, $b) use ($ids) {
        return array_search($a['id'], $ids) - array_search($b['id'], $ids);
    });
    $playlist = $rows;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Ma Playlist</title>
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    body { background: #181818; color: #fff; }
    .playlist-track {
      background: #fff; color: #222;
      margin: 12px 0; border-radius: 16px;
      padding: 12px 20px; display: flex; align-items: center; gap: 16px;
      transition: box-shadow .22s, filter .22s;
      box-shadow: 0 2px 14px #0002;
      position: relative;
      min-height: 70px;
    }
    .playlist-track.playing {
      box-shadow:
        0 0 16px 2px #ffae36cc,
        0 0 36px 8px #25c56e55,
        0 0 0 6px #fffbe855;
      filter: brightness(1.09) contrast(1.06);
      z-index: 5;
    }
    .playlist-track.playing .playlist-cover {
      box-shadow:
        0 0 0 6px #ffb36655,
        0 0 18px 10px #25c56e77;
      filter: brightness(1.13) drop-shadow(0 0 14px #ffae3677);
      animation: playingGlow 1.4s alternate infinite;
    }
    @keyframes playingGlow {
      0%   { box-shadow: 0 0 0 6px #ffb36655, 0 0 18px 10px #25c56e22; }
      100% { box-shadow: 0 0 0 14px #ffae36aa, 0 0 34px 18px #25c56e99;}
    }
    .playlist-cover {
      width: 52px; height: 52px; min-width:52px;
      object-fit:cover; border-radius: 50%;
      background:#eee; border:2.5px solid #ffbe3e;
      transition: box-shadow 0.24s, filter 0.2s;
      box-shadow: 0 0 0 0 #fff0, 0 0 0 0 #25c56e00;
    }
    .playlist-meta {
      display: flex; flex-direction: row; align-items: center; flex: 1 1 0;
      gap: 22px; min-width:0;
    }
    .playlist-title {
      font-weight: bold; font-size: 1.09em; color:#ff8c00; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:160px;
    }
    .playlist-artist {
      font-size: 1.05em; color: #232c2e; font-weight: 600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:120px;
    }
    .playlist-genre {
      font-size: 0.99em; color: #25c56e; background:#e8f6f0; border-radius:8px; padding:2px 13px; font-weight:600; min-width:42px; text-align:center;
    }
    .playlist-actions {
      display: flex; gap: 5px; align-items:center;
    }
    .btn-playlist-play, .btn-playlist-remove {
      border:none; background: #fff; color:#25c56e; border-radius:7px;
      padding:8px 11px; font-size:1.12em; transition: background .17s, color .18s;
    }
    .btn-playlist-play:hover { background:#25c56e; color:#fff;}
    .btn-playlist-remove { color:#ff3b30;}
    .btn-playlist-remove:hover { background:#ff3b30; color:#fff;}
    .player-controls {
      display: flex; gap:12px; justify-content: center; margin: 30px 0 8px 0;
    }
    .player-controls button {
      border: none; background: #292929; color: #fff; border-radius: 8px;
      padding: 9px 18px; font-size: 1.26em; transition: background .12s;
    }
    .player-controls button.active, .player-controls button:active { background: #ff8c00; color: #fff;}
    #audioPlayer { width:100%; margin-top:0px; display:none; }
    #progressBarContainer {
      width:100%; max-width:520px; margin:12px auto 10px auto;
      background:#444; height:7px; border-radius:5px; cursor:pointer;
      box-shadow: 0 2px 12px #0002;
      position:relative;
    }
    #progressBar {
      background:#ff8c00 !important; height:100%; width:0%; border-radius:5px; transition:width 0.15s;
    }
    #progressTime {
      text-align:center; color:#ccc; font-size:.97em; margin-bottom:2px;
      font-variant-numeric: tabular-nums;
    }
    .now-playing { text-align:center; font-size:1.07em; margin-bottom:0px; color: #ff8c00;}
    /* Barre de recherche alignée à droite du titre */
    .playlist-top-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top:50px; margin-bottom:22px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .playlist-top-row h1 {
      font-size:2.3rem;
      white-space:nowrap;
      max-width: 48%;
      margin-bottom: 0;
    }
    .playlist-search-box {
      flex:1 1 240px; min-width:160px; max-width:330px; display: flex; justify-content: flex-end; align-items: center;
    }
    .playlist-search {
      border-radius: 15px; border: 2px solid #ffbe3e;
      font-size: 1.06em; padding: 8px 18px; background: #fff; color: #181818; width: 100%; outline:none;
      min-width: 100px; max-width: 330px;
    }
    @media (max-width: 850px) {
      .playlist-top-row h1 { font-size:1.45rem; max-width:46vw;}
      .playlist-search { max-width:210px; }
    }
    @media (max-width: 600px) {
      .playlist-top-row h1 { font-size: 1.15rem !important; max-width: 100vw;}
      .playlist-search { max-width: 99vw; min-width:80px; }
    }
    @media (max-width: 480px) {
      .playlist-top-row h1 { font-size: 1.05rem !important; max-width: 50vw;}
      .playlist-search { max-width: 120px; }
    }
    @media (max-width: 650px) {
      .playlist-meta { flex-direction: column; align-items: flex-start; gap:2px;}
      .playlist-title, .playlist-artist, .playlist-genre { max-width: unset; }
      .playlist-search-box { max-width:100%; }
      .playlist-search { width: 99%; }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="playlist-top-row">
      <h1>Ma Playlist</h1>
      <div class="playlist-search-box">
        <input type="text" class="playlist-search" id="playlistSearch" placeholder="Rechercher...">
      </div>
    </div>
    <?php if (empty($playlist)): ?>
      <div class="alert alert-info">Votre playlist est vide.</div>
    <?php else: ?>
      <div id="playlist-tracks">
        <?php foreach ($playlist as $idx => $track): ?>
          <div class="playlist-track" data-idx="<?= $idx ?>" data-src="<?= htmlspecialchars($track['file']) ?>">
            <img class="playlist-cover" src="<?= htmlspecialchars($track['cover'] ?: 'uploads/default-cover.jpg') ?>" alt="Cover">
            <div class="playlist-meta">
              <span class="playlist-title"><?= htmlspecialchars($track['title']) ?></span>
              <span class="playlist-artist"><?= htmlspecialchars($track['artist'] ?? $track['artist_name'] ?? '') ?></span>
              <span class="playlist-genre"><?= htmlspecialchars($track['genre']) ?></span>
            </div>
            <div class="playlist-actions">
              <?php if($track['file']): ?>
                <button class="btn-playlist-play" title="Lire"><i class="fas fa-play"></i></button>
              <?php endif; ?>
              <button class="btn-playlist-remove" title="Retirer de la playlist"><i class="fas fa-trash-alt"></i></button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="now-playing" id="nowPlayingInfo"></div>
      <audio id="audioPlayer" style="display:none;"></audio>
      <div id="progressBarContainer" style="display:none;">
        <div id="progressBar"></div>
      </div>
      <div id="progressTime" style="display:none;"></div>
      <div class="player-controls">
        <button id="prevBtn" title="Précédent"><i class="fas fa-backward"></i></button>
        <button id="playPauseBtn" title="Play/Pause"><i class="fas fa-play"></i></button>
        <button id="nextBtn" title="Suivant"><i class="fas fa-forward"></i></button>
        <button id="shuffleBtn" title="Aléatoire"><i class="fas fa-random"></i></button>
        <button id="repeatBtn" title="Boucle"><i class="fas fa-redo"></i></button>
      </div>
    <?php endif; ?>
    <a href="musique.php" class="btn btn-warning mt-4 mb-4" style="border-radius:12px;font-weight:600;">Retour à la musique</a>
  </div>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
  let playlist = [];
  let current = -1;
  let isShuffle = false;
  let isRepeat = false;
  $(function(){
    // Recherche dans la playlist
    $('#playlistSearch').on('input', function() {
      let term = $(this).val().trim().toLowerCase();
      $('#playlist-tracks .playlist-track').each(function() {
        let title  = $(this).find('.playlist-title').text().toLowerCase();
        let artist = $(this).find('.playlist-artist').text().toLowerCase();
        let genre  = $(this).find('.playlist-genre').text().toLowerCase();
        let match = !term || title.includes(term) || artist.includes(term) || genre.includes(term);
        $(this).toggle(match);
      });
    });

    // Récupère la playlist depuis le DOM
    $('#playlist-tracks .playlist-track').each(function(){
      playlist.push({
        src: $(this).data('src'),
        title: $(this).find('.playlist-title').text(),
        artist: $(this).find('.playlist-artist').text(),
        idx: $(this).data('idx')
      });
    });
    let audio = document.getElementById('audioPlayer');
    let $nowPlaying = $('#nowPlayingInfo');
    let $progressBarContainer = $('#progressBarContainer');
    let $progressBar = $('#progressBar');
    let $progressTime = $('#progressTime');

    function setPlayingClass() {
      $('#playlist-tracks .playlist-track').removeClass('playing');
      if(current >= 0) $('#playlist-tracks .playlist-track').eq(current).addClass('playing');
    }

    function scrollToCurrentTrack() {
      if (current >= 0) {
        let $el = $('#playlist-tracks .playlist-track').eq(current);
        if ($el.length) {
          $el[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
    }

    // Fonction pour jouer une piste donnée
    function playTrack(idx) {
      if (playlist[idx] && playlist[idx].src) {
        audio.src = playlist[idx].src;
        audio.play();
        current = idx;
        setPlayingClass();
        showNowPlaying();
        $('#playPauseBtn i').removeClass().addClass('fas fa-pause');
        $progressBarContainer.show();
        $progressTime.show();
        scrollToCurrentTrack();
      }
    }
    function showNowPlaying() {
      if (current >= 0 && playlist[current]) {
        $nowPlaying.html('<b>Lecture :</b> ' + playlist[current].title + ' <span style="color:#25c56e;">' + playlist[current].artist + '</span>');
      } else {
        $nowPlaying.text('');
      }
    }

    // Jouer via le bouton sur chaque track
    $('.btn-playlist-play').click(function(){
      let idx = $(this).closest('.playlist-track').data('idx');
      playTrack(idx);
    });

    // Contrôles player
    $('#playPauseBtn').click(function(){
      if (audio.paused && current >= 0) {
        audio.play();
        $(this).find('i').removeClass().addClass('fas fa-pause');
      } else {
        audio.pause();
        $(this).find('i').removeClass().addClass('fas fa-play');
      }
    });
    $('#nextBtn').click(function(){ nextTrack(); });
    $('#prevBtn').click(function(){ prevTrack(); });
    $('#shuffleBtn').click(function(){
      isShuffle = !isShuffle; $(this).toggleClass('active', isShuffle);
    });
    $('#repeatBtn').click(function(){
      isRepeat = !isRepeat; $(this).toggleClass('active', isRepeat);
    });

    audio.onended = function(){
      if (isRepeat) playTrack(current);
      else nextTrack();
    };

    function nextTrack() {
      if (isShuffle) {
        let idx;
        do { idx = Math.floor(Math.random() * playlist.length); } while(idx === current && playlist.length > 1);
        playTrack(idx);
      } else if (current < playlist.length-1) {
        playTrack(current+1);
      }
    }
    function prevTrack() {
      if (current > 0) playTrack(current-1);
    }

    // Barre de progression orange et unique
    audio.addEventListener('play', function(){
      $progressBarContainer.show(); $progressTime.show();
    });
    audio.addEventListener('timeupdate', function(){
      let percent = (audio.currentTime / (audio.duration || 1)) * 100;
      $progressBar.css('width', percent + '%');
      // Affichage du temps
      let cur = Math.floor(audio.currentTime);
      let min = Math.floor(cur/60), sec = cur%60;
      let dur = Math.floor(audio.duration||0);
      let dmin = Math.floor(dur/60), dsec = dur%60;
      $progressTime.text((min+':'+(sec<10?'0':'')+sec) + ' / ' + (dmin+':'+(dsec<10?'0':'')+dsec));
    });
    $progressBarContainer.click(function(e){
      let x = e.pageX - $(this).offset().left;
      let percent = x / $(this).width();
      audio.currentTime = percent * (audio.duration||0);
    });

    // Retirer de la playlist (AJAX)
    $('.btn-playlist-remove').click(function(){
      let $track = $(this).closest('.playlist-track');
      let idx = $track.data('idx');
      let music_id = idx >= 0 ? <?= json_encode(array_column($playlist, 'id')) ?>[idx] : null;
      if (!music_id) return;
      $.post('playlist.php', {id: music_id, action: 'remove'}, function(res){
        if (res === 'removed') {
          $track.fadeOut(180, function(){ $(this).remove(); location.reload(); });
        }
      });
    });
  });
  </script>
</body>
</html>
