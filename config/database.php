<?php
$host = "localhost";
$port = "5432";
$dbname = "gestion_taches";
$user = "postgres";
$password = "postgres";

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion à PostgreSQL : " . htmlspecialchars($e->getMessage()));
}
?>