<?php
session_start();
session_destroy();
header('Location: login_artist_espace.php');
exit;
?>
