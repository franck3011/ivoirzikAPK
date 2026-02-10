<?php
session_start();
session_unset();
session_destroy();
header('Location: admin_login.php'); // Ou autre page de login admin
exit;
