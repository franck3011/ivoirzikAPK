<?php
require_once __DIR__ . '/config.php';


// Récupérer la date de fin du vote à partir de la table 'competition_config'
$query_vote_end = $pdo->prepare("
    SELECT end_time 
    FROM competition_config 
    WHERE start_time <= NOW() 
    AND end_time >= NOW() 
    LIMIT 1
");
$query_vote_end->execute();
$voteEndTime = $query_vote_end->fetchColumn();

// Si aucune date n'est trouvée pour le vote, définir une valeur par défaut
if (!$voteEndTime) {
    $voteEndTime = date('Y-m-d\TH:i', time() + 2 * 86400);  // Valeur par défaut dans 48 heures
}

// Récupérer la date de fin du duel à partir de la table 'duel_vs'
$query_duel_end = $pdo->prepare("
    SELECT date_end 
    FROM vs_duel 
    ORDER BY updated_at DESC 
    LIMIT 1
");
$query_duel_end->execute();
$vsEndTime = $query_duel_end->fetchColumn();

// Si aucune date n'est trouvée pour le duel, définir une valeur par défaut
if (!$vsEndTime) {
    $vsEndTime = date('Y-m-d\TH:i', time() + 24 * 86400);  // Valeur par défaut
}


// 2. Top artiste du mois (plus streamé/liké sur les 30 derniers jours)
$topArtist = $pdo->query("
  SELECT
    m.artist_id,
    a.name AS artist_name,
    a.bio,
    a.img_url,
    COALESCE(SUM(CASE WHEN ma.action = 'play' THEN 1 ELSE 0 END),0) AS total_plays,
    COALESCE(SUM(CASE WHEN ma.action = 'like' THEN 1 ELSE 0 END),0) AS total_likes,
    (COALESCE(SUM(CASE WHEN ma.action = 'play' THEN 1 ELSE 0 END),0)
     + COALESCE(SUM(CASE WHEN ma.action = 'like' THEN 1 ELSE 0 END),0)) AS total_score
  FROM musics m
  JOIN artists a ON m.artist_id = a.id
  LEFT JOIN music_actions ma ON m.id = ma.music_id AND ma.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
  WHERE m.status = 'active'
  GROUP BY m.artist_id
  ORDER BY total_score DESC
  LIMIT 3
")->fetch(PDO::FETCH_ASSOC);

// 3. Top 3 titres du top artiste du mois (par actions réelles sur 30j)
$top3 = [];
if ($topArtist) {
    $sql3 = "
      SELECT
        m.id,
        m.title,
        m.cover,
        m.file,
        m.created_at,
        COALESCE(SUM(CASE WHEN ma.action = 'play' THEN 1 ELSE 0 END),0) AS play_count,
        COALESCE(SUM(CASE WHEN ma.action = 'like' THEN 1 ELSE 0 END),0) AS likes,
        COALESCE(SUM(CASE WHEN ma.action = 'download' THEN 1 ELSE 0 END),0) AS download_count,
        (COALESCE(SUM(CASE WHEN ma.action = 'play' THEN 1 ELSE 0 END),0)
         + COALESCE(SUM(CASE WHEN ma.action = 'like' THEN 1 ELSE 0 END),0)) AS score
      FROM musics m
      LEFT JOIN music_actions ma ON m.id = ma.music_id AND ma.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
      WHERE m.artist_id = ?
        AND m.status = 'active'
      GROUP BY m.id
      ORDER BY score DESC, play_count DESC, likes DESC
      LIMIT 3
    ";
    $top3stmt = $pdo->prepare($sql3);
    $top3stmt->execute([$topArtist['artist_id']]);
    $top3 = $top3stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 4. Top musiques de la semaine (toutes musiques, actions réelles sur 7j)
$topWeek = $pdo->query("
  SELECT
    m.id,
    m.title,
    m.cover,
    m.file,
    m.created_at,
    a.name AS artist_name,
    COALESCE(SUM(CASE WHEN ma.action = 'play' THEN 1 ELSE 0 END),0) AS play_count,
    COALESCE(SUM(CASE WHEN ma.action = 'like' THEN 1 ELSE 0 END),0) AS likes,
    COALESCE(SUM(CASE WHEN ma.action = 'download' THEN 1 ELSE 0 END),0) AS download_count,
    (COALESCE(SUM(CASE WHEN ma.action = 'play' THEN 1 ELSE 0 END),0)
     + COALESCE(SUM(CASE WHEN ma.action = 'like' THEN 1 ELSE 0 END),0)) AS score
  FROM musics m
  JOIN artists a ON m.artist_id = a.id
  LEFT JOIN music_actions ma ON m.id = ma.music_id AND ma.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
  WHERE m.status = 'active'
  GROUP BY m.id
  ORDER BY score DESC, play_count DESC, likes DESC
  LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

// ----------- LOGIQUE AFFICHAGE PÉRIODE -----------

$now = new DateTime();
// Affiche la semaine seulement le lundi (N=1)
$canShowWeek = ((int)$now->format('N') == 1);
// Affiche le mois seulement le 1er jour du mois
$canShowMonth = ((int)$now->format('j') == 1);

function formatNumberShort($n) {
    if ($n >= 1000000000) return round($n/1000000000,1).'B';
    if ($n >= 1000000)   return round($n/1000000,1).'M';
    if ($n >= 1000)      return round($n/1000,1).'K';
    return $n;
}

// Récupérer les événements à venir
$events = $pdo->query("
    SELECT * FROM events 
    ORDER BY id DESC 
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Ivoire Zik</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="bootstrap/css/bootstrap.min.css">
  <link rel="icon" href="logo2.png" type="image/png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"/>

<style>
    body {
      padding-left: 10px !important;
      padding-right: 10px !important;
      box-sizing: border-box !important;
      background: #19191d;
      color: #fff;
    }
    @media (min-width: 600px) {
      body { padding-left: 0 !important; padding-right: 0 !important; }
    }
    html, body { overflow-x: hidden !important; }
    body {
      margin: 0; padding: 0;
      background: #111217 !important;
      color: #fff;
      font-family: 'Segoe UI', Arial, sans-serif;
    }

    .header-bar {
      display: flex; justify-content: space-between; align-items: center;
      padding: 1.3rem 2.3rem 0.8rem 2.3rem; width: 100%;
    }
    .header-logo { display: flex; align-items: center; padding: 0; }
    .header-logo img {
      max-width: 110px; width: 46vw; min-width:200px;
      height: auto; display: block; filter: drop-shadow(0 3px 24px #000a);
    }
    .top-access-btn {
      background: #f99b16; color: #fff; font-weight: 700; font-size: 1.09rem;
      border: none; border-radius: 38px; padding: 0.78em 2em;
      box-shadow: 0 2px 12px #0003, 0 1px 7px #f99b1680;
      cursor: pointer; transition: background 0.15s, transform 0.12s, box-shadow 0.13s;
      text-decoration: none !important; letter-spacing: 1.2px; opacity: 0.93; display: inline-block; margin-left: 1.2rem;
    }
    .top-access-btn:hover { background: #ffaf4e; color: #222; transform: scale(1.06) translateY(-3px); opacity: 1; }
    @media (max-width: 600px) {
      .header-bar { padding: 0.7rem 0.8rem 0.3rem 0.7rem; }
      .header-logo img { max-width: 130px; width: 38vw; min-width: 60px; }
      .top-access-btn { font-size: 0.97rem; padding: 0.66em 1.3em; margin-left: 0.7rem; }
    }
    .top-section { text-align: center; margin-bottom: 2.2rem; margin-top: 1.6rem; }
    .top-section h1 {
      font-size: 4.9rem; font-weight: 900; letter-spacing: 1.5px;
      margin-bottom: .25rem; color: #f99b16; text-shadow: 0 2px 14px #0007; margin-top: 0.7rem;
    }
    @media (max-width: 600px) { .top-section h1 { font-size: 2.1rem; margin-top: 0.6rem; } }
    .subtitle { color: #e6e6e6; font-size: 1.16rem; margin-bottom: 0.2rem; font-weight: 500; }
    .main-two-cols-container { max-width: 1200px; width: 80vw; min-width: 250px; margin: 0 auto 2.6rem auto; }
    @media (max-width: 991px) { .main-two-cols-container { width: 96vw; max-width: 99vw; } }
    .main-two-cols {
      display: flex; gap: 2.2rem; justify-content: center; align-items: stretch; flex-wrap: wrap;
    }
    .left-bloc, .right-bloc {
      background: #181a1e; border-radius: 15px; box-shadow: 0 8px 22px #0005;
      flex: 1 1 340px; max-width: 420px; min-width: 285px; margin-bottom: 1.5rem;
      padding: 2.3rem 1.3rem 2rem 1.3rem; display: flex; flex-direction: column;
      align-items: center; border: 1px solid #232325; min-height: 350px;
      transition: transform 0.20s cubic-bezier(.36,2,.43,.88), box-shadow 0.18s;
    }
    .left-bloc:hover, .right-bloc:hover {
      transform: translateY(-10px) scale(1.035); box-shadow: 0 16px 44px #000a, 0 2px 12px #f99b1666; z-index: 2;
    }
    .left-bloc h2, .right-bloc h2 {
      color: #f99b16; font-size: 1.45rem; font-weight: bold;
      margin-bottom: 0.6rem; letter-spacing: 1px; text-shadow: 0 1px 12px #1114; text-align: center;
    }
    .left-bloc p, .right-bloc p { color: #ddd; font-size: 1.05rem; margin-bottom: 1.15rem; text-align: center; }
    .box-countdown {
      color: #fff; background: #21232c; font-size: 1.11rem; font-weight: bold;
      border-radius: 7px; padding: 0.7em 1.3em; margin-bottom: 1.09rem; letter-spacing: 1px;
      box-shadow: 0 2px 10px #0003; min-width: 180px; text-align: center; border: 1.3px solid #232325; display: inline-block;
    }
    .btn-main-action {
      background: #ff8c00; color: #fff; border-radius: 9px; font-weight: 600;
      padding: 0.75rem 2.0rem; font-size: 1.09rem; box-shadow: 0 2px 12px #0003;
      border: none; margin-top: 0.4rem; margin-bottom: 0.5rem; transition: background .14s; display: inline-block;
    }
    .btn-main-action:hover { background: #ffa92a; color: #fff; text-decoration: none; }
    @media (max-width: 900px) {
      .main-two-cols { flex-direction: column; gap: 1.1rem; }
      .left-bloc, .right-bloc { max-width: 95vw; min-width: 0; }
    }
    .events-section { padding: 2.2rem 0 2.5rem 0; }
    .events-section h2 {
      color: #f99b16; font-size: 2rem; font-weight: 700;
      letter-spacing: 1px; margin-bottom: 2.2rem;
      text-shadow: 0 2px 18px #1115; text-align: center;
    }
    .events-responsive-container { max-width: 1200px; width: 80vw; min-width: 250px; margin: 0 auto; }
    @media (max-width: 991px) { .events-responsive-container { width: 96vw; max-width: 99vw; } }
    .event-card {
      background: #1e1e22; border-radius: 15px; box-shadow: 0 8px 24px #0007;
      padding: 1.7rem 1rem 1.4rem 1rem; display: flex; flex-direction: column; align-items: center;
      border: 1px solid #232325; transition: transform .18s, box-shadow .17s;
      width: 100%; margin-bottom: 0;
    }
    .event-card:hover {
      transform: translateY(-4px) scale(1.02); box-shadow: 0 12px 32px #000a; border-color: #f99b16;
    }
    .event-img { max-width: 100%; width: 100%; border-radius: 10px; box-shadow: 0 6px 18px #0008; margin-bottom: 1.05rem; background: #333; object-fit: cover; min-height: 145px; aspect-ratio: 16/9; }
    .event-card h3 { font-size: 1.18rem; font-weight: 700; color: #fff; margin-bottom: .29rem; text-align: center; }
    .event-location { font-size: 1.07rem; color: #f99b16; margin-bottom: .23rem; font-weight: 600; text-align: center; }
    .event-date { background: #ff8c00; color: #fff; padding: .16em .82em; border-radius: 6px; font-weight: 700; font-size: .99rem; margin-bottom: .4rem; display: inline-block; }
    .event-place { font-size: .98rem; color: #ccc; margin-bottom: .5rem; text-align: center; }
    .event-btn-info {
      background: #fff; color: #111; font-weight: 600;
      border-radius: 7px; padding: .46em 1.15em; border: none;
      font-size: .99rem; margin-top: .6rem; transition: background .16s;
    }
    .event-btn-info:hover { background: #f99b16; color: #fff;}
    @media (max-width: 900px) { .events-section .row { gap: 1.2rem;}
    }
    @media (max-width: 575px) {
      .event-card { padding: 1.2rem 0.6rem; }
      .event-img { min-height: 95px; }
    }
    a { text-decoration: none !important; }
    footer {
      background: #171819; color: #ccc; text-align: center; font-size: .96rem;
      padding: 1.5rem 0 .5rem 0; border-top: 1px solid #252525; margin-top: 3rem;
    }

/* --------- TOP SEMAINE SLIDER --------- */
.top-week-section {
  max-width: 780px;    /* réduit la largeur max */
  margin: 34px auto 44px auto;
  background: linear-gradient(90deg, #181b22 75%, #1e242f 100%);
  border-radius: 20px;
  /*box-shadow: 0 4px 36px #0006, 0 2px 20px #ff8c0012;*/
  padding: 22px 20px 18px 20px; /* moins d’espace intérieur */
  display: flex;
  flex-direction: column;
  align-items: center;
}
.top-week-title {
  font-size: 1.45em;
  color: #ff8c00;
  font-weight: 800;
  margin-bottom: 18px;
  letter-spacing: 1.2px;
  text-align: center;
}
.top-week-list {
  display: flex;
  gap: 18px;
  justify-content: center;  /* bien centré */
  width: 100%;
  flex-wrap: wrap;
}

.top-week-card {
  background: #212328;
  border-radius: 16px;
  box-shadow: 0 2px 14px #0003;
  padding: 18px 15px 13px 15px;
  min-width: 210px;
  max-width: 230px;
  flex: 1 1 210px;
  display: flex;
  align-items: center;
  gap: 13px;
  transition: box-shadow 0.19s, transform 0.13s;
  position: relative;
}
.top-week-card:hover {
  box-shadow: 0 8px 32px #ff8c0040, 0 4px 24px #1e242f77;
  transform: scale(1.045);
}
.top-week-cover {
  width: 54px; height: 54px; border-radius: 50%;
  object-fit: cover; border: 2.2px solid #ffbe3e;
  box-shadow: 0 2px 10px #ff8c0033;
  margin-right: 10px;
}
.top-week-meta {
  min-width: 0; flex: 1 1 0;
}
.top-week-title-music {
  font-weight: bold; color: #ff8c00; font-size: 1.09em;
  margin-bottom: 2px; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;
}
.top-week-artist {
  color: #25c56e; font-size: 1.01em; font-weight: 600;
  margin-bottom: 0px; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;
}
.top-week-stats {
  font-size: 0.93em; color: #bbb; margin-top: 4px;
  display: flex; align-items: center; gap: 11px;
}
.top-week-stats i { margin-right: 2px; color: #ff8c00; }

@media (max-width: 850px) {
  .top-week-section { max-width: 99vw; }
  .top-week-list { flex-wrap: wrap; gap: 12px;}
  .top-week-card { min-width: 150px; max-width: 49vw; }
}
@media (max-width: 600px) {
  .top-week-section {
    padding: 10px 2vw 10px 2vw;
    max-width: 97vw;
    margin-left: auto;
    margin-right: auto;
  }
  .top-week-title {
    font-size: 1.69em !important;
    text-align: center;
  }
  .top-week-list {
    flex-direction: column;
    align-items: center;
    gap: 14px;
  }
  .top-week-card {
    width: 70vw !important;
    min-width: 70vw !important;
    max-width: 75vw !important;
    margin-left: auto !important;
    margin-right: auto !important;
    margin-bottom: 16px !important;
    padding: 8px 9px 8px 11px !important;
    background: #18191d !important;
    border-radius: 17px !important;
    box-shadow: 0 2px 10px #0007 !important;
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 16px !important;
  }
  .top-week-cover {
    width: 70px !important;
    height:70px !important;
    border-radius: 50%;
    object-fit: cover;
    border: 2.5px solid #ffbe3e;
  }
  .top-week-meta {
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    align-items: flex-start !important;
    min-height: 50px !important;
  }
  .top-week-title-music {
    font-size: 1.14em !important;
    margin-bottom: 2px;
    font-weight: bold;
    color: #ff8c00;
  }
  .top-week-artist {
    font-size: 1.09em !important;
    margin-bottom: 2px;
    font-weight: 600;
    color: #25c56e;
  }
  .top-week-stats {
    font-size: 1em !important;
    color: #bbb;
    margin-top: 3px;
    gap: 9px;
  }
  .top-week-stats i {
    margin-right: 2px;
    color: #ff8c00;
  }

    .top-week-title-music,
  .top-week-artist {
    white-space: normal !important;    /* autorise le retour à la ligne */
    word-break: break-word !important; /* coupe les mots trop longs */
    overflow-wrap: break-word !important; /* compatibilité */
    max-width: 100% !important;        /* pour bien utiliser l’espace */
    display: block;
}


 /* --------- TOP SEMAINE SLIDER --------- */
.top-week-section {
  max-width: 600px; /* Réduit la largeur sur desktop */
  margin: 30px auto 40px auto !important;
  background: linear-gradient(90deg, #181b22 75%, #1e242f 100%);
  border-radius: 20px;
  /*box-shadow: 0 4px 36px #0006, 0 2px 20px #ff8c0012;*/
  padding: 24px 16px 18px 16px; /* moins d’espace vertical */
  display: flex;
  flex-direction: column;
  align-items: center;
}

.top-week-title {
  font-size: 1.3em;
  color: #ff8c00;
  font-weight: 800;
  margin-bottom: 20px;
  letter-spacing: 1.2px;
  text-align: center;
}

.top-week-list {
  display: flex;
  gap: 12px;
  justify-content: center;
  width: 100%;
  flex-wrap: wrap;
}

.top-week-card {
  background: #212328;
  border-radius: 16px;
  box-shadow: 0 2px 14px #0003;
  padding: 16px 10px 10px 10px;
  min-width: 170px;
  max-width: 190px;
  flex: 1 1 170px;
  display: flex;
  align-items: center;
  gap: 10px;
  transition: box-shadow 0.19s, transform 0.13s;
  position: relative;
  margin-bottom: 10px;
}
.top-week-cover {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #ffbe3e;
  box-shadow: 0 2px 10px #ff8c0033;
}
.top-week-meta {
  min-width: 0; flex: 1 1 0;
}
.top-week-title-music {
  font-weight: bold; color: #ff8c00; font-size: 1em;
  margin-bottom: 1px; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;
}
.top-week-artist {
  color: #25c56e; font-size: .98em; font-weight: 600;
  margin-bottom: 0px; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;
}
.top-week-stats {
  font-size: 0.91em; color: #bbb; margin-top: 2px;
  display: flex; align-items: center; gap: 8px;
}
.top-week-stats i { margin-right: 2px; color: #ff8c00; }

@media (max-width: 850px) {
  .top-week-section { max-width: 99vw; }
  .top-week-list { gap: 8px; }
  .top-week-card { min-width: 135px; max-width: 50vw; }
}
@media (max-width: 600px) {
  .top-week-section {
    padding: 10px 2vw 10px 2vw;
    max-width: 97vw;
    margin-left: auto;
    margin-right: auto;
  }
  .top-week-title { font-size: 1.09em; }
  .top-week-list { flex-direction: column; align-items: center; }
  .top-week-card { padding: 7px 4px 7px 8px; min-width: 96vw; max-width: 98vw; margin-bottom: 10px;}
  .top-week-cover { width: 34px; height: 34px; }
}


/* ---- Amélioration ARTISTE DU MOIS ---- */
.artiste-mois-section,
.artiste-mois-section * {
  color: #fff !important;
  text-shadow: 0 2px 9px #000b, 0 0px 3px #000a;
}
.artiste-mois-infos {
  background: rgba(24,27,34, 0.87);
  border-radius: 15px;
  padding: 20px 18px 13px 18px;
  box-shadow: 0 6px 36px #0007;
}
@media (max-width:900px){
  .artiste-mois-infos { padding: 13px 4vw 8px 4vw; }
}
.artiste-mois-titre a {
  background: #181b22;
  color: #ff8c00 !important;
  /*box-shadow: 0 2px 10px #000a;*/
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  padding: 5px 12px 5px 4px;
  margin-top: 7px;
}
.artiste-mois-titre a span {
  color: #ff8c00 !important;
  font-weight: bold;
  text-shadow: 0 2px 9px #000d;
}
.artiste-mois-bio, .artiste-mois-nom {
  color: #fff !important;
  text-shadow: 0 2px 6px #000b, 0 0px 2px #000a;
}
.artiste-mois-infos h3 {
  color: #fff !important;
  font-weight: bold;
  text-shadow: 0 2px 12px #000d;
}

.artiste-mois-section {
  position: relative;
  margin: 36px auto 46px auto;
  max-width: 860px;
  border-radius: 22px;
  box-shadow: 0 6px 38px #0004, 0 2px 20px #ff8c0015;
  overflow: hidden;
}
.artiste-mois-bg {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  filter: blur(13px) brightness(0.38);
  z-index: 1;
}
.artiste-mois-inner {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: center;
  gap: 36px;
  width: 100%;
  padding: 32px 38px;
}
.artiste-mois-photo {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  object-fit: cover;
  border: 4px solid #fff;
  background: #e6e6e6;
  margin-bottom: 0;
  box-shadow: 0 0 0 6px #ff8c0036, 0 0 22px #1e232a99;
}
.artiste-mois-infos {
  background: rgba(22,22,33, 0.95);
  border-radius: 15px;
  padding: 24px 26px 14px 26px;
  box-shadow: 0 6px 36px #0007;
  flex: 1 1 0;
  min-width: 0;
}
.artiste-mois-label {
  color: #ffbe3e;
  font-weight: bold;
  letter-spacing: 1.2px;
  font-size: 1.13em;
  margin-bottom: 6px;
}
.artiste-mois-nom {
  font-size: 1.39em;
  color: #fff;
  font-weight: bold;
  margin-bottom: 3px;
  text-shadow: 0 2px 9px #000a;
}
.artiste-mois-bio {
  color: #e0e0e0;
  font-size: 1.09em;
  margin-bottom: 14px;
}
.artiste-mois-titres { margin-top: 10px; }
.artiste-mois-titre-li {
  display: flex;
  align-items: center;
  gap: 13px;
  background: #232328;
  border-radius: 8px;
  box-shadow: 0 2px 8px #181a1e44;
  padding: 8px 14px;
  margin-bottom: 9px;
}
.artiste-mois-titre-cover {
  width: 36px;
  height: 36px;
  border-radius: 7px;
  object-fit: cover;
  background: #e8e8e8;
}
.artiste-mois-titre-txt {
  font-weight: bold;
  color: #ff8c00;
  font-size: 1.08em;
  flex: 1 1 0;
  white-space: normal;
  word-break: break-word;
}
.artiste-mois-play-btn {
  background: #25c56e;
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 4px 10px;
  font-size: 1em;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.14s;
  margin-left: 5px;
  box-shadow: 0 1px 5px #25c56e25;
}
.artiste-mois-play-btn:hover, .artiste-mois-play-btn:focus {
  background: #179e54;
}
@media (max-width:900px){
  .artiste-mois-inner { gap:15px; padding:13px 2vw;}
  .artiste-mois-photo { width:78px;height:78px;}
  .artiste-mois-infos { padding: 11px 7vw 9px 7vw; }
}
@media (max-width:600px){
  .artiste-mois-inner { flex-direction:column; gap:10px; padding:10px 2vw;}
  .artiste-mois-photo { width:64px;height:64px;}
  .artiste-mois-infos { padding: 8px 3vw 7px 3vw; }
  .artiste-mois-titre-li { padding: 7px 7px; }
}

</style>
</head>
<body>
  <!-- BARRE LOGO + BOUTON ACCEDER EN HAUT -->
  <div class="header-bar">
    <div class="header-logo">
      <a href="vote.php"><img src="logo1.png" alt="logo"></a>
    </div>
    <a href="vote.php" class="top-access-btn" title="Accéder au vote">
      Accéder au site
    </a>
  </div>

  <!-- TITRE, SOUS-TITRE -->
  <section class="top-section">
    <a href="musique.php"><h1>Ivoire Zik</h1></a>
    <div class="subtitle">
      Plateforme interactive de vote pour vos artistes préférés en Côte d'Ivoire
    </div>
  </section>

  <!-- ----------- TOP ARTISTES SEMAINE / MOIS ----------- -->
<?php if (($canShowWeek && !empty($topWeek)) || ($canShowMonth && !empty($top3))): ?>
  <section class="top-week-section">
    <div class="top-week-title"><i class="fas fa-medal"></i> Top titres de la semaine<?= $canShowMonth ? ' & du mois' : '' ?></div>
    <div class="top-week-list">
      <?php if ($canShowWeek && !empty($topWeek)): ?>
        <?php foreach ($topWeek as $track): ?>
        <div class="top-week-card">
          <img class="top-week-cover" src="<?= htmlspecialchars($track['cover'] ?? 'uploads/default-cover.jpg') ?>" alt="img">
          <div class="top-week-meta">
            <div class="top-week-title-music"><?= htmlspecialchars($track['title'] ?? '') ?></div>
            <div class="top-week-artist"><?= htmlspecialchars($track['artist_name'] ?? '') ?></div>
            <div class="top-week-stats">
              <span title="Écoutes"><i class="fas fa-headphones"></i><?= formatNumberShort($track['play_count'] ?? 0) ?></span>
              <span title="Likes"><i class="fas fa-heart"></i><?= formatNumberShort($track['likes'] ?? 0) ?></span>
              <span title="Téléchargements"><i class="fas fa-download"></i><?= formatNumberShort($track['download_count'] ?? 0) ?></span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if ($canShowMonth && !empty($top3)): ?>
        <?php foreach ($top3 as $t): ?>
        <div class="top-week-card">
          <img class="top-week-cover" src="<?= htmlspecialchars($t['cover'] ?? 'uploads/default-cover.jpg') ?>" alt="img">
          <div class="top-week-meta">
            <div class="top-week-title-music"><?= htmlspecialchars($t['title'] ?? '') ?></div>
            <div class="top-week-artist"><?= htmlspecialchars($topArtist['artist_name'] ?? '') ?></div>
            <div class="top-week-stats">
              <span title="Écoutes"><i class="fas fa-headphones"></i><?= formatNumberShort($t['play_count'] ?? 0) ?></span>
              <span title="Likes"><i class="fas fa-heart"></i><?= formatNumberShort($t['likes'] ?? 0) ?></span>
              <span title="Téléchargements"><i class="fas fa-download"></i><?= formatNumberShort($t['download_count'] ?? 0) ?></span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

   <!-- DEUX BLOCS : VOTE (GAUCHE) + DUEL (DROITE) dans un conteneur à 80% -->
  <div class="main-two-cols-container">
    <div class="main-two-cols">
      <!-- Bloc gauche : Vote Artiste Préféré -->
      <section class="left-bloc">
        <h2>Vote pour ton artiste préféré</h2>
        <p>
          Qui remportera le titre cette semaine ?<br>
          Donne ta voix à ton artiste favori .
        </p>
        <div class="box-countdown" id="countdownVote">Chargement…</div>
        <a href="vote.php" class="btn-main-action">Accéder au vote</a>
      </section>
      <!-- Bloc droite : Duel VS -->
      <section class="right-bloc">
        <h2>Le Duel VS</h2>
        <p>
          Deux artistes s’affrontent chaque semaine dans un duel exclusif.
        </p>
        <div class="box-countdown" id="countdownDuel">Chargement…</div>
        <a href="vs.php" class="btn-main-action">Accéder au duel VS</a>
      </section>
    </div>
  </div>

<!-- SECTION GRILLE ÉVÉNEMENTS À VENIR -->
<?php if (!empty($events)): ?>
<section class="events-section">
    <h2>Événements à venir</h2>
    <div class="events-responsive-container">
        <div class="row justify-content-center g-4">
            <?php foreach ($events as $event): ?>
            <div class="col-12 col-sm-6 col-lg-4 d-flex align-items-stretch">
                <div class="event-card w-100">
                    <img src="<?= htmlspecialchars($event['image']) ?>" 
                         alt="Affiche <?= htmlspecialchars($event['title']) ?>" 
                         class="event-img">
                    <h3><?= htmlspecialchars($event['title']) ?></h3>
                    <div class="event-location"><?= htmlspecialchars($event['location']) ?></div>
                    <div class="event-date"><?= htmlspecialchars($event['date_event']) ?></div>
                    <div class="event-place">📍 <?= htmlspecialchars($event['place']) ?></div>
                    <a href="<?= !empty($event['info_link']) ? htmlspecialchars($event['info_link']) : '#' ?>" 
                       class="event-btn-info" target="_blank">
                       <?= !empty($event['info_link']) ? 'Plus d’infos' : 'Découvrir' ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include'footer.html'; ?>

<!-- COMPTE À REBOURS JS -->
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
  const voteEndDateStr  = "<?= htmlspecialchars($voteEndTime) ?>";
  const duelEndDateStr  = "<?= htmlspecialchars($vsEndTime) ?>";

  function countdown(el, dateStr, label) {
    function update() {
      const endDate = new Date(dateStr.replace(" ", "T"));
      const now = new Date();
      let diff = Math.floor((endDate - now) / 1000);
      if (diff <= 0) {
        el.textContent = (label || "Fin du vote dans") + " 0j 00:00:00";
        return;
      }
      const j = Math.floor(diff/86400);
      const h = Math.floor((diff%86400)/3600);
      const m = Math.floor((diff%3600)/60);
      const s = Math.floor(diff%60);
      el.textContent =
        (label || "Fin du vote dans") + " " +
        j + "j " +
        (h<10?"0":"") + h + ":" +
        (m<10?"0":"") + m + ":" +
        (s<10?"0":"") + s;
      setTimeout(update, 1000);
    }
    update();
  }
  countdown(document.getElementById("countdownVote"), voteEndDateStr, "Fin du vote dans");
  countdown(document.getElementById("countdownDuel"), duelEndDateStr, "Fin du duel dans");
</script>
</body>
</html>
