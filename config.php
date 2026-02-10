<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');               
define('DB_NAME', 'ivoirezik');      

// Use the constants for the database connection
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
$user = DB_USER;
$password = DB_PASS;

try {
    $pdo = new PDO($dsn, $user, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "";
} catch (PDOException $e) {
    echo "Erreur de connexion à la BDD : " . $e->getMessage();
}
?>
