<?php
require_once __DIR__.'/config.php';
$currentGenre = isset($_GET['genre']) ? $_GET['genre'] : 'Tous';
$genres = $pdo->query("SELECT DISTINCT genre FROM musics ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);
if ($currentGenre === 'Tous') {
    $musics = $pdo->query("
        SELECT m.*, a.name as artist_name
        FROM musics m
        JOIN artists a ON m.artist_id = a.id
        WHERE m.status = 'active'
        ORDER BY m.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("
        SELECT m.*, a.name as artist_name
        FROM musics m
        JOIN artists a ON m.artist_id = a.id
        WHERE m.genre = ? AND m.status = 'active'
        ORDER BY m.id DESC
    ");
    $stmt->execute([$currentGenre]);
    $musics = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$commentsCount = [];
$q = $pdo->query("SELECT music_id, COUNT(*) as nb FROM comments WHERE parent_id IS NULL GROUP BY music_id");
foreach($q as $r) $commentsCount[$r['music_id']] = $r['nb'];
function getCommentsTree($pdo, $music_id) {
    $parents = [];
    $stmt = $pdo->prepare("SELECT * FROM comments WHERE music_id=? AND parent_id IS NULL ORDER BY created_at DESC");
    $stmt->execute([$music_id]);
    foreach($stmt as $p) $parents[$p['id']] = $p + ['replies'=>[]];
    if(!$parents) return [];
    $repliesStmt = $pdo->prepare("SELECT * FROM comments WHERE music_id=? AND parent_id IS NOT NULL ORDER BY created_at DESC");
    $repliesStmt->execute([$music_id]);
    foreach($repliesStmt as $rep) {
        if(isset($parents[$rep['parent_id']])) {
            $parents[$rep['parent_id']]['replies'][] = $rep;
        }
    }
    return $parents;
}
function formatNumberShort($n) {
    if ($n >= 1000000000) return round($n/1000000000,1).'B';
    if ($n >= 1000000)   return round($n/1000000,1).'M';
    if ($n >= 1000)      return round($n/1000,1).'K';
    return $n;
}
function getAvatarSvg($name='') {
    $isGirl = false;
    if($name){
        $lastChar = strtolower($name[strlen($name)-1]);
        $isGirl = in_array($lastChar, ['a','e','i','y']);
    } else {
        $isGirl = (rand(0,1) === 1);
    }
    if($isGirl) {
        return '<span class="avatar-icon" style="background:#ffb1ce;"><svg width="32" height="32" viewBox="0 0 32 32"><circle cx="16" cy="14" r="10" fill="#fff"/><ellipse cx="16" cy="24.5" rx="8" ry="3.3" fill="#fff"/><circle cx="16" cy="14" r="9" stroke="#d53a6a" stroke-width="2" fill="none"/><ellipse cx="16" cy="24.5" rx="7" ry="2.6" stroke="#d53a6a" stroke-width="2" fill="none"/><ellipse cx="12.5" cy="11" rx="1.6" ry="2" fill="#d53a6a"/><ellipse cx="19.5" cy="11" rx="1.6" ry="2" fill="#d53a6a"/></svg></span>';
    } else {
        return '<span class="avatar-icon" style="background:#b3e3fd;"><svg width="32" height="32" viewBox="0 0 32 32"><circle cx="16" cy="14" r="10" fill="#fff"/><ellipse cx="16" cy="24.5" rx="8" ry="3.3" fill="#fff"/><circle cx="16" cy="14" r="9" stroke="#3993c6" stroke-width="2" fill="none"/><ellipse cx="16" cy="24.5" rx="7" ry="2.6" stroke="#3993c6" stroke-width="2" fill="none"/><ellipse cx="12.5" cy="11" rx="1.6" ry="2" fill="#3993c6"/><ellipse cx="19.5" cy="11" rx="1.6" ry="2" fill="#3993c6"/></svg></span>';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Téléchargement Musique – Ivoire Zik</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="ajax/all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
:root {
  --color-main: #ff8c00;
  --color-green: #25c56e;
  --color-download: #25c56e;
  --bg-dark: #181818;
  --card-bg: #fff;
  --shadow: 0 2px 16px #0003;
  --icon-size: 26px;
}
body {
  background: #000 !important;
  color: #fff;
  font-family: 'Segoe UI', Arial, sans-serif;
  margin: 0;
  min-height: 100vh;
}
.container {
  max-width: 940px;
  margin: 0 auto;
  padding: 8px 8px 80px 8px;
}
h1.text-center {
  color: white;
  font-size: 2.3rem;
  font-weight: bold;
  margin-bottom: 28px;
}
.music-search-box {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-bottom: 16px;
}
.music-search {
  border-radius: 14px;
  border: 2px solid #ffbe3e;
  font-size: 1.12em;
  padding: 9px 22px;
  background: #fff;
  color: #181818;
  width: 100%;
  max-width: 380px;
  outline: none;
  min-width: 100px;
}
.music-toolbar {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 16px;
  flex-wrap: wrap;
}
.genre-btn-style {
  background: #fff;
  color: #ff8c00;
  border-radius: 15px;
  padding: 8px 22px;
  font-size: 1.08em;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 7px;
  border: none;
  box-shadow: 0 2px 16px #0001;
  cursor: pointer;
  margin-right: 10px;
  margin-bottom: 6px;
}
.genre-btn-style i {
  font-size: 1.11em;
}
.genre-btn-style select {
  background: transparent;
  border: none;
  outline: none;
  font-size: inherit;
  color: #ff8c00;
  font-weight: 600;
  margin: 0 4px;
  padding: 2px 4px;
  min-width: 90px;
}
.music-list {
  margin-top: 22px;
}
.music-card {
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 2px 14px #0002;
  margin-bottom: 18px;
  padding: 10px 18px 10px 18px;
  color: #181818;
  position: relative;
  transition: box-shadow .21s, filter .18s;
  min-height: 64px;
}
.music-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 2px;
}
.music-header-titleartist {
  font-weight: 600;
  color: #ff8c00;
  font-size: 1.10em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 66vw;
}
.music-genre {
  background: #e8f6f0;
  color: #25c56e;
  font-weight: bold;
  border-radius: 9px;
  padding: 3px 14px;
  font-size: .98em;
}
.music-bottom-row {
  display: flex;
  align-items: center;
  gap: 9px;
}
.custom-player {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  flex: 1;
  gap: 2px;
  width: 100%;
  min-height: 48px;
}
.player-mobile-top {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  min-height: 42px;
}
.music-cover-wrap {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid #ffbe3e;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #fff7e5;
  cursor: pointer;
  margin-right: 9px;
  margin-left: 2px;
  box-shadow: 0 1px 9px #ffae3620;
  outline: none;
  transition: border-color .15s, box-shadow .14s;
}
.music-cover {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}
.bar-wrap {
  flex: 1;
  height: 7px;
  background: #f5e7d0;
  border-radius: 7px;
  margin-right: 7px;
  margin-left: 0;
  overflow: hidden;
  cursor: pointer;
  min-width: 40px;
  position: relative;
}
.bar-progress {
  height: 100%;
  background: #ff8c00;
  border-radius: 7px;
  width: 0%;
  transition: width 0.18s;
}
.player-time {
  font-family: 'Segoe UI', Arial, sans-serif;
  color: #ff8c00;
  font-size: .92em;
  font-weight: bold;
  min-width: 44px;
  text-align: right;
}
.music-actions-inline {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-left: 6px;
  margin-bottom: 0;
  justify-content: flex-end;
  width: auto;
  position: relative;
  z-index: 1;
  background: none !important;
  border-radius: 14px;
  padding: 3px 4px;
  min-height: 36px;
  min-width: 110px;
  box-shadow: none !important;
  border: none !important;
  /* important: transition for the mobile position */
  transition: all .25s;
}

/* --- Actions SOUS la barre sur mobile/tablette --- */
@media (max-width: 700px) {
  .custom-player-row,
  .player-mobile-top {
    flex-direction: column !important;
    align-items: stretch;
    gap: 6px;
  }
  .player-mobile-top {
    flex-wrap: wrap;
    /* On ne met que cover + bar + time ici */
  }
  /* Déplacer .music-actions-inline sous la barre sur mobile */
  .music-actions-inline {
    margin-left: 0;
    margin-top: 8px;
    margin-bottom: 0;
    flex-direction: row;
    align-items: center;
    width: 100%;
    min-width: 0;
    padding: 2px 2px;
    order: 5;
    justify-content: flex-start;
  }
  /* Sur mobile, on place les actions APRES la barre */
  .custom-player-row .music-actions-inline,
  .player-mobile-top .music-actions-inline {
    width: 100%;
    margin: 8px 0 0 0;
    justify-content: flex-start;
    align-items: center;
    order: 99;
  }
}

/* --- Actions à droite de la barre sur desktop --- */
@media (min-width: 701px) {
  .custom-player-row, .player-mobile-top {
    flex-direction: row;
    align-items: center;
    gap: 8px;
  }
  .music-actions-inline {
    margin-left: 0;
    margin-bottom: 0;
    flex-direction: row;
    align-items: center;
    position: static;
    min-width: 110px;
    order: unset;
    justify-content: flex-end;
  }
}

.action-btn {
  display: flex;
  flex-direction: row;
  align-items: center;
  background: none !important;
  border: none !important;
  outline: none;
  cursor: pointer;
  margin: 0 2px;
  border-radius: 11px;
  transition: background 0.13s, color 0.13s, box-shadow 0.11s;
  padding: 0 8px 0 8px;
  height: 32px;
  min-width: 32px;
  box-shadow: none !important;
  position: relative;
}
.action-btn i {
  font-size: 1.09em;
  margin-right: 3px;
  vertical-align: middle;
  background: none !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  transition: color .14s, background .14s;
}
.action-btn.like-btn i { color: #ff8c00 !important;}
.action-btn.like-btn.liked { background: #ff8c00 !important; border-radius: 11px !important; box-shadow: none !important;}
.action-btn.like-btn.liked i { color: #fff !important;}
.action-btn.playlist-btn i { color: #25c56e !important;}
.action-btn.playlist-btn.added { background: #25c56e !important; border-radius: 11px !important; box-shadow: none !important;}
.action-btn.playlist-btn.added i { color: #fff !important;}
.action-btn.comment-btn i { color: #8a62e2 !important;}
.action-btn.download-btn i { color: #25c56e !important;}
.action-btn.playlist-btn .action-number { display: none !important;}
.playcount-badge {
  display: flex;
  align-items: center;
  background: none !important;
  margin-left: 4px;
  margin-right: 0;
  min-height: 22px;
  min-width: 30px;
  height: 25px;
  box-shadow: none !important;
  border: none !important;
}
.playcount-badge i {
  margin-right: 3px;
  color: #ff8c00;
  font-size: 1em;
}
.playcount-number {
  font-family: 'Segoe UI', Arial, sans-serif;
  color: #adadad;
  font-weight: bold;
  font-size: .92em;
  line-height: 1;
  padding-left: 1px;
}
.action-number {
  background: none !important;
  color: #adadad;
  font-size: .95em;
  font-weight: bold;
  margin-right: 2px;
  margin-left: 2px;
  user-select: text;
  pointer-events: none;
}
.music-card.playing, .music-card:focus-within, .music-card:hover {
  box-shadow:
    0 0 12px 1.5px #191e36cc,
    0 0 26px 4px #2b354a33;
  filter: brightness(0.99) contrast(1.06);
  z-index: 5;
  background: #23242d !important;
  color: white !important;
}
.music-card.playing .music-cover-wrap {
  box-shadow:
    0 0 0 3px #191e3688,
    0 0 8px 6px #2b354a55;
  filter: brightness(1.08) drop-shadow(0 0 6px #191e3655);
  animation: playingGlow 1.1s alternate infinite;
}
@keyframes playingGlow {
  0%   { box-shadow: 0 0 0 3px #191e3688, 0 0 8px 6px #2b354a22; }
  100% { box-shadow: 0 0 0 7px #191e36dd, 0 0 18px 12px #2b354a88;}
}
/* Commentaires (inchangé) ... */
.music-comments-block {
  background: #23232a;
  border-radius: 13px;
  margin: 18px 0 0 0;
  padding: 13px 18px 10px 18px;
  color: #fff;
  box-shadow: 0 2px 14px #0001;
  display: none;
}
.music-comments-block.active {
  display: block;
}

.music-comments-block {
  background: #23232a;
  border-radius: 13px;
  margin: 18px 0 0 0;
  padding: 13px 18px 10px 18px;
  color: #fff;
  box-shadow: 0 2px 14px #0001;
  display: none;
}
.music-comments-block.active {
  display: block;
}
.music-comments-input {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}
.music-comments-input .avatar-icon {
  width: 38px;
  height: 38px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
}
.music-comments-input input[type="text"] {
  background: #fff;
  border: none;
  border-radius: 8px;
  padding: 7px 13px;
  font-size: 1em;
  color: #181818;
  width: 140px;
  margin-right: 6px;
}
.music-comments-input .btn-comment-send {
  background: #ff8c00;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 7px 18px;
  font-size: .98em;
  font-weight: bold;
  transition: background .13s;
  cursor: pointer;
}
.music-comments-thread {
  margin-top: 2px;
}
.music-comment {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 10px;
}
.music-comment-content {
  background: #191921;
  border-radius: 10px;
  padding: 9px 14px;
  flex: 1;
}
.music-comment-header {
  font-weight: 600;
  color: #ff8c00;
  font-size: .97em;
}
.music-comment-date {
  font-size: .9em;
  color: #aaa;
  margin-left: 7px;
}
.music-comment-actions.reply-btn {
  color: #25c56e;
  cursor: pointer;
  margin-left: 6px;
  font-size: .95em;
}
.music-comments-toggle {
  background: none;
  border: none;
  color: #8a62e2;
  font-size: .93em;
  cursor: pointer;
  margin: 6px 0 0 0;
  display: block;
}
.music-replies {
  margin-left: 22px;
  margin-top: 5px;
}
@media (max-width: 700px) {
  .music-card { padding: 7px 5px 6px 5px; }
  .music-header-titleartist { max-width: 96vw; }
  .music-comments-block { padding: 7px 6px 8px 6px; }
  .music-comments-input input[type="text"] { width: 70px; }
}
.show-more-btn {
  display: block;
  margin: 28px auto 0 auto;
  padding: 11px 38px;
  background: #ff8c00;
  color: #fff;
  border: none;
  border-radius: 13px;
  font-size: 1.1em;
  font-weight: bold;
  cursor: pointer;
  box-shadow: 0 2px 18px #ffae3648;
  transition: background .17s;
}
.show-more-btn:hover {
  background: #ffb23e;
  color: #181818;
}
::-webkit-scrollbar {
  width: 11px;
  background: #1e1e1e;
}
::-webkit-scrollbar-thumb {
  background: #ff8c00;
  border-radius: 7px;
}

/* Accessibilité : sur hover ou focus des chiffres, couleur blanche si dark */
.action-number:focus,
.action-number:hover,
.playcount-number:focus,
.playcount-number:hover {
  color: #fff !important;
}
@media (max-width: 700px) {
  /* Assure la disposition horizontale cover | barre | timer sur mobile */
  .player-mobile-top {
    flex-direction: row !important;
    align-items: center !important;
    justify-content: flex-start !important;
    gap: 10px !important;
    width: 100%;
  }
  .music-cover-wrap {
    flex-shrink: 0;
    margin-right: 10px;
  }
  .bar-wrap {
    flex: 1 1 0%;
    min-width: 65px;
    max-width: 100%;
    margin: 0 7px 0 0;
    display: block;
  }
  .player-time {
    min-width: 42px;
    margin-left: 2px;
    text-align: right;
    font-size: 1em;
    white-space: nowrap;
  }
  /* Les icônes sous la barre, déjà ok */
  .music-actions-inline {
    width: 100%;
    margin-top: 9px;
    margin-bottom: 0;
    justify-content: flex-start;
    flex-wrap: wrap;
  }
}

  </style>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
  <?php include 'menu.html'; ?>
  <br><br>
  <div class="container">
    <h1 class="text-center mt-4 mb-3" style="color: white;"><i class="fas fa-music"></i> Téléchargement de Musique</h1>
    <div class="music-search-box mb-4">
      <input type="text" class="music-search" id="advancedSearch"
             placeholder="Rechercher par titre, artiste, genre, actualité…">
    </div>
    <div class="music-toolbar">
      <form method="get" style="margin-bottom:0;">
        <div class="genre-btn-style">
            <i class="fas fa-music"></i>
            <select name="genre" id="genre" onchange="this.form.submit()">
                <option value="Tous" <?= $currentGenre === 'Tous' ? 'selected' : '' ?>>Tous les genres</option>
                <?php foreach ($genres as $g): ?>
                  <?php if ($g): ?>
                  <option value="<?= htmlspecialchars($g) ?>" <?= $currentGenre === $g ? 'selected' : '' ?>>
                    <?= htmlspecialchars($g) ?>
                  </option>
                  <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <i class="fas fa-chevron-down"></i>
        </div>
      </form>
      <a href="playlist_affichage.php" class="genre-btn-style" style="text-decoration:none;">
          <i class="fas fa-headphones"></i>
          Ma Playlist
      </a>
    </div>
    <div class="music-list" id="musicList">
      <?php if (empty($musics)): ?>
        <div class="alert alert-warning mt-4">Aucune musique disponible pour ce genre.</div>
      <?php else: ?>
        <?php foreach ($musics as $i => $m):
          $musicUrl = 'https://ivoirezik.com/musique.php?id=' . (isset($m['id']) ? $m['id'] : '');
          $commentsTree = getCommentsTree($pdo, isset($m['id']) ? $m['id'] : 0);
        ?>
        <div class="music-card"
             id="music-<?= isset($m['id']) ? $m['id'] : '' ?>"
             data-title="<?= isset($m['title']) ? htmlspecialchars(mb_strtolower($m['title'])) : '' ?>"
             data-artist="<?= isset($m['artist_name']) ? htmlspecialchars(mb_strtolower($m['artist_name'])) : '' ?>"
             data-genre="<?= isset($m['genre']) ? htmlspecialchars(mb_strtolower($m['genre'])) : '' ?>"
             style="<?= $i >= 20 ? 'display:none' : '' ?>">
          <div class="music-header-row">
            <span class="music-header-titleartist"><?= isset($m['artist_name']) ? htmlspecialchars($m['artist_name']) : '' ?> : <?= isset($m['title']) ? htmlspecialchars($m['title']) : '' ?></span>
            <span class="music-genre"><?= isset($m['genre']) ? htmlspecialchars($m['genre']) : '' ?></span>
          </div>
          <div class="music-bottom-row">
            <?php if (isset($m['file']) && $m['file']): ?>
              <div class="custom-player">
                <div class="custom-player-row player-mobile-top">
                  <div class="music-cover-wrap" tabindex="0" data-index="<?= $i ?>" data-src="<?= htmlspecialchars($m['file']) ?>">
                    <img class="music-cover"
                      src="<?= isset($m['cover']) && $m['cover'] ? htmlspecialchars($m['cover']) : 'uploads/default-cover.jpg' ?>"
                      alt="Cover">
                  </div>
                  <div class="bar-wrap">
                    <div class="bar-progress" style="width:0%"></div>
                  </div>
                  <span class="player-time">0:00<?= (isset($m['duration']) && $m['duration']) ? " / " . htmlspecialchars($m['duration']) : '' ?></span>
                  <!-- ACTIONS INLINE -->
                  <div class="music-actions-inline">
                    <button class="action-btn like-btn<?= (isset($m['liked']) && $m['liked']) ? ' liked' : '' ?>" data-id="<?= isset($m['id']) ? $m['id'] : '' ?>" title="Like">
                      <i class="fas fa-heart"></i>
                      <span class="action-number"><?= isset($m['likes']) ? $m['likes'] : 0 ?></span>
                    </button>
                    <button class="action-btn playlist-btn<?= (isset($m['in_playlist']) && $m['in_playlist']) ? ' added' : '' ?>" data-id="<?= isset($m['id']) ? $m['id'] : '' ?>" title="Ajouter à playlist">
                      <i class="fas fa-plus-square"></i>
                    </button>
                    <button class="action-btn comment-btn" data-id="<?= isset($m['id']) ? $m['id'] : '' ?>" title="Commentaires">
                      <i class="fas fa-comment"></i>
                      <span class="action-number"><?= isset($commentsCount[$m['id']]) ? $commentsCount[$m['id']] : 0 ?></span>
                    </button>
                    <span class="playcount-badge" data-id="<?= isset($m['id']) ? $m['id'] : '' ?>">
                      <i class="fa-solid fa-headphones-simple"></i>
                      <span class="playcount-number"><?= isset($m['play_count']) ? formatNumberShort($m['play_count']) : 0 ?></span>
                    </span>
                    <button class="action-btn download-btn" data-id="<?= isset($m['id']) ? $m['id'] : '' ?>" title="Télécharger">
                      <i class="fas fa-download"></i>
                      <span class="action-number"><?= isset($m['downloads']) ? $m['downloads'] : 0 ?></span>
                    </button>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
          <!-- Commentaires -->
          <div class="music-comments-block" id="comments-<?= isset($m['id']) ? $m['id'] : '' ?>">
            <div class="music-comments-input">
              <?= getAvatarSvg() ?>
              <input type="text" class="comment-author" placeholder="Votre nom..." maxlength="22" required>
              <input type="text" class="comment-text" placeholder="Votre commentaire..." maxlength="160" required>
              <button class="btn-comment-send" data-music="<?= isset($m['id']) ? $m['id'] : '' ?>">Envoyer</button>
            </div>
            <div class="music-comment-thread">
              <?php foreach ($commentsTree as $cid => $c): ?>
              <div class="music-comment" id="comment-<?= isset($c['id']) ? $c['id'] : '' ?>">
                <?= getAvatarSvg($c['author']) ?>
                <div class="music-comment-content">
                  <div>
                    <span class="music-comment-header"><?= htmlspecialchars($c['author']) ?></span>
                    <span class="music-comment-date"><?= isset($c['created_at']) ? date('d/m H:i', strtotime($c['created_at'])) : '' ?></span>
                  </div>
                  <div><?= htmlspecialchars($c['comment']) ?></div>
                  <span class="music-comment-actions reply-btn" data-id="<?= isset($c['id']) ? $c['id'] : '' ?>" data-music="<?= isset($m['id']) ? $m['id'] : '' ?>">Répondre</span>
                  <?php if (!empty($c['replies'])): ?>
                  <button class="music-comments-toggle" data-toggle="replies-<?= $c['id'] ?>">
                    Voir <?= count($c['replies']) ?> réponse<?= count($c['replies']) > 1 ? 's' : '' ?>
                  </button>
                  <div class="music-replies" id="replies-<?= $c['id'] ?>" style="display:none;">
                    <?php foreach($c['replies'] as $rep): ?>
                      <div class="music-comment" id="comment-<?= isset($rep['id']) ? $rep['id'] : '' ?>">
                        <?= getAvatarSvg($rep['author']) ?>
                        <div class="music-comment-content">
                          <div>
                            <span class="music-comment-header"><?= htmlspecialchars($rep['author']) ?></span>
                            <span class="music-comment-date"><?= isset($rep['created_at']) ? date('d/m H:i', strtotime($rep['created_at'])) : '' ?></span>
                          </div>
                          <div><?= htmlspecialchars($rep['comment']) ?></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (count($musics) > 20): ?>
          <button id="showMoreBtn" class="show-more-btn">Afficher plus de musiques…</button>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php include 'footer.html'; ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="ajax/all.min.js"></script>
<script>
  $('#advancedSearch').on('input', function() {
    let term = $(this).val().trim().toLowerCase();
    $('.music-card').each(function() {
      let title  = $(this).find('.music-header-titleartist').text().toLowerCase();
      let genre  = $(this).find('.music-genre').text().toLowerCase();
      let match = !term || title.includes(term) || genre.includes(term);
      $(this).toggle(match);
    });
  });

  // --- PLAYLIST : AJOUT/RETRAIT CORRIGÉ ---
  function updatePlaylistIcons(playlist) {
    $('.playlist-btn').each(function(){
      let btn = $(this);
      let id = btn.data('id');
      if (playlist.includes(String(id)) || playlist.includes(Number(id))) {
        btn.addClass('added');
      } else {
        btn.removeClass('added');
      }
    });
  }
  // Récupération playlist à l'arrivée
  $.post('playlist.php', {action: 'get'}, function(data){
    try {
      var playlist = JSON.parse(data);
      updatePlaylistIcons(playlist);
    } catch(e){
      // Erreur de parsing JSON, playlist non retournée par le PHP
    }
  });
  // Correction AJOUT/RETRAIT playlist
  $(document).on('click', '.playlist-btn', function(e){
    let btn = $(this);
    let id = btn.data('id');
    let action = btn.hasClass('added') ? 'remove' : 'add';
    btn.addClass('active-feedback');
    setTimeout(()=>btn.removeClass('active-feedback'), 250);
    $.post('playlist.php', {id: id, action: action}, function(res){
      if (res === 'added' || res === 'ok' || res === '1' || res === 1) btn.addClass('added');
      else if (res === 'removed' || res === '0' || res === 0) btn.removeClass('added');
    });
    e.preventDefault();
  });

  // --- LIKE : Inchangé ---
  $(document).on('click', '.like-btn', function(e){
    var btn = $(this);
    var id = btn.data('id');
    btn.addClass('active-feedback');
    setTimeout(()=>btn.removeClass('active-feedback'), 250);
    $.post('like.php', {id: id, type: 'musique'}, function(res){
      if (!isNaN(parseInt(res))) {
        btn.find('.action-number').text(res);
        btn.addClass('liked');
      }
    });
    e.preventDefault();
  });

  // --- DOWNLOAD CORRIGÉ : Incrémente en live ---
  $(document).on('click', '.download-btn', function(e){
    var btn = $(this);
    var id = btn.data('id');
    var file = btn.closest('.custom-player').data('src');
    btn.addClass('active-feedback');
    setTimeout(()=>btn.removeClass('active-feedback'), 250);
    $.post('download.php', {id: id, type: 'musique'}, function(res){
      if (!isNaN(parseInt(res))) {
        btn.find('.action-number').text(res);
      } else {
        let val = parseInt(btn.find('.action-number').text()) || 0;
        btn.find('.action-number').text(val+1);
      }
      var a = document.createElement('a');
      a.href = file;
      a.download = '';
      document.body.appendChild(a);
      a.click();
      setTimeout(function(){ document.body.removeChild(a); }, 700);
    });
    e.preventDefault();
  });

  // --- Commentaires & réponses (inchangé) ---
  $(document).on('click', '.comment-btn', function() {
    let id = $(this).data('id');
    $('.music-comments-block').not('#comments-'+id).removeClass('active');
    $('#comments-'+id).toggleClass('active');
    $('.comment-btn').not(this).removeClass('active');
    $(this).toggleClass('active');
  });
  $(document).on('click', '.music-comments-toggle', function(){
    let toggleId = $(this).data('toggle');
    $('#'+toggleId).slideToggle(160);
  });

  $(document).on('click', '.btn-comment-send', function(){
    let btn = $(this);
    let musicId = btn.data('music');
    let block = btn.closest('.music-comments-block');
    let author = block.find('.comment-author').val().trim();
    let text = block.find('.comment-text').val().trim();
    if (!author || !text) { alert("Tous les champs sont requis."); return; }
    btn.prop('disabled', true);
    $.post('add_comment.php', {music_id: musicId, author: author, comment: text}, function(res){
      window.location.reload();
    }).always(function(){ btn.prop('disabled', false); });
  });

  // --- Player (inchangé) ---
  document.addEventListener('DOMContentLoaded', function () {
    let covers = document.querySelectorAll('.music-cover-wrap');
    let audios = [];
    let playCountTimeout = null;
    covers.forEach(function(coverWrap, i) {
      let file = coverWrap.getAttribute('data-src');
      let audio = new Audio(file);
      audio.preload = 'none';
      audios.push(audio);
      let bar = coverWrap.closest('.custom-player').querySelector('.bar-progress');
      let timeText = coverWrap.closest('.custom-player').querySelector('.player-time');
      function playPause() {
        audios.forEach((a, j) => {
          if(a !== audio) {
            a.pause(); a.currentTime = 0;
            covers[j].closest('.music-card').classList.remove('playing');
            let barOther = covers[j].closest('.custom-player').querySelector('.bar-progress');
            if (barOther) barOther.style.width = '0%';
          }
        });
        if(audio.paused){
          audio.play();
          coverWrap.closest('.music-card').classList.add('playing');
          var musicId = coverWrap.closest('.music-card').id.replace('music-','');
          if (playCountTimeout) clearTimeout(playCountTimeout);
          playCountTimeout = setTimeout(function() {
            $('.playcount-badge[data-id="'+musicId+'"] .playcount-number').text('...');
            $.post('play_count.php', { id: musicId }, function(res){
              $('.playcount-badge[data-id="'+musicId+'"] .playcount-number').text(res);
            });
          }, 30000);
        } else {
          audio.pause();
          coverWrap.closest('.music-card').classList.remove('playing');
          if (playCountTimeout) clearTimeout(playCountTimeout);
        }
      }
      coverWrap.addEventListener('click', playPause);
      coverWrap.addEventListener('keypress', function(e) {
        if(e.key === " " || e.key === "Enter") playPause();
      });
      audio.addEventListener('timeupdate', function() {
        let percent = (audio.currentTime / (audio.duration || 1)) * 100;
        if (bar) bar.style.width = percent + "%";
        let min = Math.floor(audio.currentTime/60), sec = Math.floor(audio.currentTime%60);
        let dmin = Math.floor((audio.duration||0)/60), dsec = Math.floor((audio.duration||0)%60);
        let timeStr = min+':'+(sec<10?'0':'')+sec;
        if(timeText && timeText.textContent.includes('/')) {
          timeStr += ' / ' + (dmin+':'+(dsec<10?'0':'')+dsec);
        }
        if(timeText) timeText.textContent = timeStr;
      });
      audio.addEventListener('ended', function(){
        coverWrap.closest('.music-card').classList.remove('playing');
        if (bar) bar.style.width = '0%';
      });
      let barWrap = coverWrap.closest('.custom-player').querySelector('.bar-wrap');
      if(barWrap) {
        barWrap.onclick = function(e){
          let rect = barWrap.getBoundingClientRect();
          let x = (e.clientX - rect.left) / barWrap.offsetWidth;
          audio.currentTime = x * (audio.duration||0);
        };
      }
    });
  });
</script>
</body>
</html>
